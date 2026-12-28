<?php
require_once __DIR__.'/../services/industry.php';
baslikAyarla();$p=baglan();$action=$_GET['islem']??'directory';$method=$_SERVER['REQUEST_METHOD'];
// Public directory contains approved company profile information only.
if($action==='directory'){
    ubMethod('GET');$q='%'.(ubText($_GET,'q',150,false)??'').'%';$page=sayfaAl();$offset=($page-1)*25;
    $rows=mRows($p,"SELECT c.id,c.name,c.industry,c.description,c.website,c.contact_email,x.logo_url FROM companies c JOIN company_profiles x ON x.company_id=c.id WHERE c.partnership_status='approved' AND (c.name LIKE ? OR c.industry LIKE ?) ORDER BY c.name,c.id LIMIT 26 OFFSET ".$offset,[$q,$q]);
    basariYanit(['items'=>array_slice($rows,0,25),'page'=>$page,'has_more'=>count($rows)>25]);
}
$u=kullaniciDogrula();$uid=(int)$u['id'];if($method!=='GET')mWriteLimit($p,$uid);
switch($action){
case 'my':
    ubMethod('GET');
    $companies=mRows($p,'SELECT c.id,c.name,c.industry,c.partnership_status,x.owner_user_id FROM company_users m JOIN companies c ON c.id=m.company_id JOIN company_profiles x ON x.company_id=c.id WHERE m.user_id=? ORDER BY c.name',[$uid]);
    $invites=mRows($p,"SELECT r.company_id,c.name,c.industry,c.partnership_status,r.status FROM company_rep_invites r JOIN companies c ON c.id=r.company_id WHERE r.user_id=? AND r.status='pending' ORDER BY c.name",[$uid]);
    $affiliations=mRows($p,'SELECT d.company_id,c.name,c.industry,c.partnership_status,cm.status,d.consent,d.offered_capacity,d.evidence_description,d.review_note,d.revision FROM company_mentor_details d JOIN company_mentors cm ON cm.company_id=d.company_id AND cm.mentor_user_id=d.mentor_user_id JOIN companies c ON c.id=d.company_id WHERE d.mentor_user_id=? ORDER BY c.name',[$uid]);
    basariYanit(['companies'=>$companies,'representative_invites'=>$invites,'mentor_affiliations'=>$affiliations]);
case 'register':
    ubMethod('POST');if($u['rol']==='admin')mFail('forbidden','Company applicants must use a separate non-admin account.',403);
    $d=istekVerisiAl();$profile=iProfileInput($d);$evidence=iEvidence($d);
    $cid=mTx($p,function()use($p,$uid,$profile,$evidence){
        mRow($p,'SELECT id FROM kullanicilar WHERE id=? FOR UPDATE',[$uid]);
        if(mRow($p,'SELECT c.id FROM companies c JOIN company_profiles x ON x.company_id=c.id WHERE x.owner_user_id=? AND c.name=?',[$uid,$profile[0]]))mFail('duplicate_company','You already registered a company with this name.');
        mRun($p,'INSERT INTO companies(name,industry,description,website,contact_email) VALUES(?,?,?,?,?)',array_slice($profile,0,5));$cid=(int)$p->lastInsertId();
        mRun($p,'INSERT INTO company_profiles(company_id,owner_user_id,logo_url) VALUES(?,?,?)',[$cid,$uid,$profile[5]]);
        mRun($p,'INSERT INTO company_users(company_id,user_id) VALUES(?,?)',[$cid,$uid]);
        mRun($p,'INSERT INTO company_partnerships(company_id,submitted_by,evidence_description,evidence_url) VALUES(?,?,?,?)',[$cid,$uid,...$evidence]);
        iAudit($p,$cid,$uid,'partnership_submitted');return $cid;
    });basariYanit(['id'=>$cid],'Company partnership submitted.',201);
case 'company':
    if($method==='GET'){
        $cid=ubId($_GET['id']??null);$c=iAccess($p,$cid,$uid);$owner=(int)$c['owner_user_id']===$uid;
        $history=mRows($p,'SELECT id,status,created_at,reviewed_at,review_note FROM company_partnerships WHERE company_id=? ORDER BY id DESC LIMIT 30',[$cid]);
        $members=mRows($p,'SELECT k.id,k.ad_soyad AS name FROM company_users m JOIN kullanicilar k ON k.id=m.user_id WHERE m.company_id=? ORDER BY k.ad_soyad',[$cid]);
        $invites=$owner?mRows($p,"SELECT r.user_id,k.ad_soyad AS name,r.status FROM company_rep_invites r JOIN kullanicilar k ON k.id=r.user_id WHERE r.company_id=? ORDER BY r.updated_at DESC",[$cid]):[];
        $mentors=mRows($p,'SELECT d.mentor_user_id,k.ad_soyad AS name,m.professional_title,m.expertise,m.availability,m.verification_status,cm.status,d.consent,d.offered_capacity,d.review_note,d.revision FROM company_mentor_details d JOIN company_mentors cm ON cm.company_id=d.company_id AND cm.mentor_user_id=d.mentor_user_id JOIN mentor_profiles m ON m.user_id=d.mentor_user_id JOIN kullanicilar k ON k.id=m.user_id WHERE d.company_id=? ORDER BY k.ad_soyad',[$cid]);
        foreach($mentors as &$m){$m['reserved_capacity']=iReserved($p,$cid,(int)$m['mentor_user_id']);$m['remaining_capacity']=iRemaining((int)$m['offered_capacity'],$m['reserved_capacity']);}unset($m);
        // No student, application, question, answer or member-of-cohort records are queried here.
        basariYanit(['company'=>$c,'is_owner'=>$owner,'partnership_history'=>$history,'representatives'=>$members,'invitations'=>$invites,'mentors'=>$mentors]);
    }
    ubMethod('PUT');$d=istekVerisiAl();$cid=ubId($d['company_id']??null);$profile=iProfileInput($d);$evidence=iEvidence($d);
    mTx($p,function()use($p,$uid,$cid,$profile,$evidence){
        $c=iAccess($p,$cid,$uid,false,true,true);
        if(!in_array($c['partnership_status'],['approved','rejected'],true))mFail('invalid_transition','Only approved or rejected profiles may be resubmitted.');
        mRun($p,"UPDATE companies SET name=?,industry=?,description=?,website=?,contact_email=?,partnership_status='pending' WHERE id=?",[...array_slice($profile,0,5),$cid]);
        mRun($p,'UPDATE company_profiles SET logo_url=? WHERE company_id=?',[$profile[5],$cid]);
        mRun($p,'INSERT INTO company_partnerships(company_id,submitted_by,evidence_description,evidence_url) VALUES(?,?,?,?)',[$cid,$uid,...$evidence]);
        iSyncMembers($p,$cid,$uid);iAudit($p,$cid,$uid,'partnership_resubmitted');iNotifyMembers($p,$cid,'industry_partnership_pending');
    });basariYanit(null,'Updated profile submitted for review.');
case 'invite_representative':
    ubMethod('POST');$d=istekVerisiAl();$cid=ubId($d['company_id']??null);$email=strtolower(ubText($d,'email',150));
    if(!filter_var($email,FILTER_VALIDATE_EMAIL))mFail('invalid_email','Valid account email required.',400);
    mTx($p,function()use($p,$uid,$cid,$email){
        iAccess($p,$cid,$uid,true,true,true);
        $r=mRow($p,"SELECT id FROM kullanicilar WHERE email=? AND rol<>'admin'",[$email]);
        if(!$r)mFail('not_found','Invite an existing non-admin account.',404);$target=(int)$r['id'];
        if(mRow($p,'SELECT user_id FROM company_users WHERE company_id=? AND user_id=?',[$cid,$target]))mFail('already_member','Account is already a company member.');
        $old=mRow($p,'SELECT status FROM company_rep_invites WHERE company_id=? AND user_id=? FOR UPDATE',[$cid,$target]);
        if($old&&$old['status']==='pending')mFail('duplicate_invite','Invitation already pending.');
        mRun($p,"INSERT INTO company_rep_invites(company_id,user_id,invited_by) VALUES(?,?,?) ON DUPLICATE KEY UPDATE invited_by=VALUES(invited_by),status='pending'",[$cid,$target,$uid]);
        iAudit($p,$cid,$uid,'representative_invited',$target);ubNotify($p,$target,'industry_representative_invited',['company_id'=>$cid]);
    });basariYanit(null,'Representative invitation sent.',201);
case 'representative_response':
    ubMethod('PUT');$d=istekVerisiAl();$cid=ubId($d['company_id']??null);$decision=mEnum($d['decision']??null,['accepted','declined']);
    mTx($p,function()use($p,$uid,$cid,$decision){
        $c=iCompany($p,$cid,true);$r=mRow($p,'SELECT status FROM company_rep_invites WHERE company_id=? AND user_id=? FOR UPDATE',[$cid,$uid]);
        if(!$r||$r['status']!=='pending')mFail('not_found','Pending invitation not found.',404);
        if($decision==='accepted'&&$c['partnership_status']!=='approved')mFail('partnership_inactive','Company partnership must be approved.',403);
        mRun($p,'UPDATE company_rep_invites SET status=? WHERE company_id=? AND user_id=?',[$decision,$cid,$uid]);
        if($decision==='accepted'){mRun($p,'INSERT INTO company_users(company_id,user_id) VALUES(?,?)',[$cid,$uid]);iSyncRole($p,$uid,$uid);}
        iAudit($p,$cid,$uid,'representative_'.$decision,$uid);ubNotify($p,(int)$c['owner_user_id'],'industry_representative_'.$decision,['company_id'=>$cid]);
    });basariYanit(null,'Invitation response saved.');
case 'remove_representative':
    ubMethod('PUT');$d=istekVerisiAl();$cid=ubId($d['company_id']??null);$target=ubId($d['user_id']??null);
    mTx($p,function()use($p,$uid,$cid,$target,$u){
        $c=$u['rol']==='admin'?iCompany($p,$cid,true):iAccess($p,$cid,$uid,false,true,true);
        if((int)$c['owner_user_id']===$target)mFail('owner_protected','Company ownership cannot be removed through this action.');
        $r=mRow($p,'SELECT status FROM company_rep_invites WHERE company_id=? AND user_id=? FOR UPDATE',[$cid,$target]);
        if(!$r||!in_array($r['status'],['pending','accepted'],true))mFail('not_found','Active representative invitation or membership not found.',404);
        mRun($p,"UPDATE company_rep_invites SET status='revoked' WHERE company_id=? AND user_id=?",[$cid,$target]);
        mRun($p,'DELETE FROM company_users WHERE company_id=? AND user_id=?',[$cid,$target]);iSyncRole($p,$target,$uid);
        iAudit($p,$cid,$uid,'representative_revoked',$target);ubNotify($p,$target,'industry_representative_revoked',['company_id'=>$cid]);
    });basariYanit(null,'Representative access removed.');
case 'mentor_search':
    ubMethod('GET');$cid=ubId($_GET['company_id']??null);iAccess($p,$cid,$uid,true);
    $q='%'.(ubText($_GET,'q',150,false)??'').'%';$page=sayfaAl();$offset=($page-1)*25;
    $rows=mRows($p,"SELECT m.user_id,k.ad_soyad AS name,m.professional_title,m.expertise,m.industry,m.availability FROM mentor_profiles m JOIN user_roles r ON r.user_id=m.user_id AND r.role='professional_mentor' JOIN kullanicilar k ON k.id=m.user_id WHERE m.professional=1 AND m.verification_status='approved' AND (k.ad_soyad LIKE ? OR m.expertise LIKE ? OR m.industry LIKE ?) ORDER BY k.ad_soyad,m.user_id LIMIT 26 OFFSET ".$offset,[$q,$q,$q]);
    basariYanit(['items'=>array_slice($rows,0,25),'page'=>$page,'has_more'=>count($rows)>25]);
case 'nominate':
    ubMethod('POST');$d=istekVerisiAl();$cid=ubId($d['company_id']??null);$mid=ubId($d['mentor_id']??null);$cap=iCapacity($d['offered_capacity']??null);$evidence=iEvidence($d);
    mTx($p,function()use($p,$uid,$cid,$mid,$cap,$evidence){
        iAccess($p,$cid,$uid,true,false,true);iProfessional($p,$mid,true);
        $old=mRow($p,'SELECT status FROM company_mentors WHERE company_id=? AND mentor_user_id=? FOR UPDATE',[$cid,$mid]);
        if($old&&$old['status']!=='rejected')mFail('duplicate_affiliation','This affiliation is already pending or approved.');
        if($cap<iReserved($p,$cid,$mid))mFail('sponsorship_capacity','Offer cannot be below reserved capacity.');
        mRun($p,"INSERT INTO company_mentors(company_id,mentor_user_id) VALUES(?,?) ON DUPLICATE KEY UPDATE status='pending'",[$cid,$mid]);
        mRun($p,"INSERT INTO company_mentor_details(company_id,mentor_user_id,invited_by,offered_capacity,evidence_description,evidence_url) VALUES(?,?,?,?,?,?)
          ON DUPLICATE KEY UPDATE invited_by=VALUES(invited_by),offered_capacity=VALUES(offered_capacity),evidence_description=VALUES(evidence_description),evidence_url=VALUES(evidence_url),consent='pending',revision=revision+1,reviewed_by=NULL,reviewed_at=NULL,review_note=NULL",[$cid,$mid,$uid,$cap,...$evidence]);
        iAudit($p,$cid,$uid,'mentor_nominated',$mid);ubNotify($p,$mid,'industry_mentor_invited',['company_id'=>$cid]);
    });basariYanit(null,'Mentor invitation sent.',201);
case 'mentor_response':
    ubMethod('PUT');$d=istekVerisiAl();$cid=ubId($d['company_id']??null);$revision=ubId($d['revision']??null);$decision=mEnum($d['decision']??null,['accepted','declined','withdrawn']);
    mTx($p,function()use($p,$uid,$cid,$revision,$decision){
        $c=iCompany($p,$cid,true);$a=iAffiliation($p,$cid,$uid,true);
        if((int)$a['revision']!==$revision)mFail('stale_review','Invitation changed; refresh.');
        if($decision==='withdrawn'){
            if(!in_array($a['status'],['pending','approved'],true)||$a['consent']!=='accepted')mFail('invalid_transition','No accepted affiliation to withdraw.');
        }elseif($a['status']!=='pending'||$a['consent']!=='pending')mFail('invalid_transition','No pending invitation.');
        if($decision==='accepted'){
            if($c['partnership_status']!=='approved')mFail('partnership_inactive','Company partnership must be approved.',403);iProfessional($p,$uid,true);
        }else mRun($p,"UPDATE company_mentors SET status='rejected' WHERE company_id=? AND mentor_user_id=?",[$cid,$uid]);
        mRun($p,'UPDATE company_mentor_details SET consent=?,revision=revision+1 WHERE company_id=? AND mentor_user_id=?',[$decision,$cid,$uid]);
        iAudit($p,$cid,$uid,'mentor_'.$decision,$uid);iNotifyMembers($p,$cid,'industry_mentor_'.$decision);
    });basariYanit(null,'Mentor affiliation response saved.');
case 'capacity':
    ubMethod('PUT');$d=istekVerisiAl();$cid=ubId($d['company_id']??null);$mid=ubId($d['mentor_id']??null);$cap=iCapacity($d['offered_capacity']??null);$rev=ubId($d['revision']??null);
    mTx($p,function()use($p,$uid,$cid,$mid,$cap,$rev){
        iAccess($p,$cid,$uid,true,false,true);$a=iAffiliation($p,$cid,$mid,true);iProfessional($p,$mid,true);
        if($a['status']!=='approved'||$a['consent']!=='accepted'||(int)$a['revision']!==$rev)mFail('stale_review','Only the current approved affiliation capacity can be edited.');
        if($cap<iReserved($p,$cid,$mid))mFail('sponsorship_capacity','Capacity cannot be reduced below existing reservations.');
        if($cap>(int)$a['offered_capacity']){
            // A higher commitment requires fresh mentor consent and independent approval.
            mRun($p,"UPDATE company_mentors SET status='pending' WHERE company_id=? AND mentor_user_id=?",[$cid,$mid]);
            mRun($p,"UPDATE company_mentor_details SET offered_capacity=?,consent='pending',revision=revision+1,reviewed_by=NULL,reviewed_at=NULL,review_note=NULL WHERE company_id=? AND mentor_user_id=?",[$cap,$cid,$mid]);
            ubNotify($p,$mid,'industry_capacity_increase_requested',['company_id'=>$cid]);
        }else mRun($p,'UPDATE company_mentor_details SET offered_capacity=?,revision=revision+1 WHERE company_id=? AND mentor_user_id=?',[$cap,$cid,$mid]);
        iAudit($p,$cid,$uid,'capacity_updated',$mid);
    });basariYanit(null,'Capacity saved; increases require renewed consent and review.');
case 'remove_mentor':
    ubMethod('PUT');$d=istekVerisiAl();$cid=ubId($d['company_id']??null);$mid=ubId($d['mentor_id']??null);
    mTx($p,function()use($p,$uid,$cid,$mid,$u){
        if($u['rol']==='admin')iCompany($p,$cid,true);else iAccess($p,$cid,$uid,false,false,true);
        $a=iAffiliation($p,$cid,$mid,true);if($a['status']==='rejected')mFail('invalid_transition','Affiliation is already inactive.');
        mRun($p,"UPDATE company_mentors SET status='rejected' WHERE company_id=? AND mentor_user_id=?",[$cid,$mid]);
        mRun($p,"UPDATE company_mentor_details SET consent='withdrawn',revision=revision+1 WHERE company_id=? AND mentor_user_id=?",[$cid,$mid]);
        iAudit($p,$cid,$uid,'mentor_affiliation_removed',$mid);ubNotify($p,$mid,'industry_mentor_removed',['company_id'=>$cid]);
    });basariYanit(null,'Affiliation removed; existing student relationships are retained.');
default:mFail('not_found','Unknown industry action.',404);
}
