<?php
require_once __DIR__.'/../services/industry.php';
baslikAyarla();$u=adminKontrol();$p=baglan();$uid=(int)$u['id'];$action=$_GET['islem']??'overview';$method=$_SERVER['REQUEST_METHOD'];
if($method!=='GET')mWriteLimit($p,$uid);
switch($action){
case 'overview':
    ubMethod('GET');
    $companies=mRows($p,'SELECT c.id,c.name,c.industry,c.partnership_status,k.ad_soyad AS owner_name FROM companies c JOIN company_profiles x ON x.company_id=c.id JOIN kullanicilar k ON k.id=x.owner_user_id ORDER BY c.id DESC');
    $requests=mRows($p,"SELECT v.id,v.company_id,v.evidence_description,v.evidence_url,v.created_at,c.name,c.industry,c.description,c.website,c.contact_email,x.logo_url,k.ad_soyad AS owner_name FROM company_partnerships v JOIN companies c ON c.id=v.company_id JOIN company_profiles x ON x.company_id=c.id JOIN kullanicilar k ON k.id=x.owner_user_id WHERE v.status='pending' AND c.partnership_status='pending' ORDER BY v.id LIMIT 100");
    $affiliations=mRows($p,"SELECT d.company_id,d.mentor_user_id,d.offered_capacity,d.evidence_description,d.evidence_url,d.revision,c.name AS company_name,k.ad_soyad AS mentor_name,m.professional_title,m.employer,m.industry,m.expertise FROM company_mentor_details d JOIN company_mentors cm ON cm.company_id=d.company_id AND cm.mentor_user_id=d.mentor_user_id JOIN companies c ON c.id=d.company_id JOIN mentor_profiles m ON m.user_id=d.mentor_user_id JOIN kullanicilar k ON k.id=m.user_id WHERE cm.status='pending' AND d.consent='accepted' AND c.partnership_status='approved' ORDER BY d.updated_at LIMIT 100");
    $sponsors=iSponsorOptions($p);
    basariYanit(['companies'=>$companies,'partnership_requests'=>$requests,'affiliation_requests'=>$affiliations,'sponsors'=>$sponsors]);
case 'company':
    ubMethod('GET');$cid=ubId($_GET['id']??null);$c=iCompany($p,$cid);
    $members=mRows($p,'SELECT k.id,k.ad_soyad AS name FROM company_users cu JOIN kullanicilar k ON k.id=cu.user_id WHERE cu.company_id=? ORDER BY k.ad_soyad',[$cid]);
    $mentors=mRows($p,'SELECT d.mentor_user_id,k.ad_soyad AS name,cm.status,d.consent,d.offered_capacity,d.revision FROM company_mentor_details d JOIN company_mentors cm ON cm.company_id=d.company_id AND cm.mentor_user_id=d.mentor_user_id JOIN kullanicilar k ON k.id=d.mentor_user_id WHERE d.company_id=? ORDER BY k.ad_soyad',[$cid]);
    $history=mRows($p,'SELECT id,status,evidence_description,evidence_url,review_note,created_at,reviewed_at FROM company_partnerships WHERE company_id=? ORDER BY id DESC LIMIT 50',[$cid]);
    $audit=mRows($p,'SELECT e.event_type,e.created_at,k.ad_soyad AS actor_name FROM company_audit_events e JOIN kullanicilar k ON k.id=e.actor_id WHERE e.company_id=? ORDER BY e.id DESC LIMIT 100',[$cid]);
    basariYanit(['company'=>$c,'representatives'=>$members,'mentors'=>$mentors,'history'=>$history,'audit'=>$audit]);
case 'review_partnership':
    ubMethod('PUT');$d=istekVerisiAl();$rid=ubId($d['id']??null);$decision=mEnum($d['status']??null,['approved','rejected']);$note=ubText($d,'review_note',1000,false);
    if($decision==='approved'&&!ubBool($d['checked_evidence']??false))mFail('evidence_required','Confirm independent evidence review.',400);
    $r=mRow($p,'SELECT company_id FROM company_partnerships WHERE id=?',[$rid]);if(!$r)mFail('not_found','Partnership request not found.',404);
    $cid=(int)$r['company_id'];
    mTx($p,function()use($p,$uid,$rid,$cid,$decision,$note){
        $c=iCompany($p,$cid,true);if((int)$c['owner_user_id']===$uid)mFail('forbidden','Self-approval is not permitted.',403);
        $r=mRow($p,'SELECT status FROM company_partnerships WHERE id=? FOR UPDATE',[$rid]);
        if($c['partnership_status']!=='pending'||$r['status']!=='pending')mFail('stale_review','Partnership request changed.');
        mRun($p,'UPDATE company_partnerships SET status=?,reviewed_by=?,reviewed_at=UTC_TIMESTAMP(),review_note=? WHERE id=?',[$decision,$uid,$note,$rid]);
        mRun($p,'UPDATE companies SET partnership_status=? WHERE id=?',[$decision,$cid]);iSyncMembers($p,$cid,$uid);
        iAudit($p,$cid,$uid,'partnership_'.$decision);iNotifyMembers($p,$cid,'industry_partnership_'.$decision);
    });basariYanit(null,'Partnership decision saved.');
case 'partnership_status':
    ubMethod('PUT');$d=istekVerisiAl();$cid=ubId($d['company_id']??null);$event=mEnum($d['event']??null,['suspend','reopen']);$note=ubText($d,'review_note',1000,false);
    mTx($p,function()use($p,$uid,$cid,$event,$note){
        $c=iCompany($p,$cid,true);$old=$c['partnership_status'];
        if($event==='suspend'&&$old==='approved'){
            mRun($p,"UPDATE companies SET partnership_status='suspended' WHERE id=?",[$cid]);
            mRun($p,"INSERT INTO company_partnerships(company_id,submitted_by,evidence_description,status,reviewed_by,reviewed_at,review_note) VALUES(?,?,'Administrative suspension','suspended',?,UTC_TIMESTAMP(),?)",[$cid,$uid,$uid,$note]);
            iAudit($p,$cid,$uid,'partnership_suspended');iNotifyMembers($p,$cid,'industry_partnership_suspended');
        }elseif($event==='reopen'&&$old==='suspended'){
            mRun($p,"UPDATE companies SET partnership_status='rejected' WHERE id=?",[$cid]);
            iAudit($p,$cid,$uid,'partnership_reopened');iNotifyMembers($p,$cid,'industry_partnership_reopened');
        }else mFail('invalid_transition','Partnership status transition not permitted.');
        iSyncMembers($p,$cid,$uid);
    });basariYanit(null,'Partnership status updated.');
case 'review_affiliation':
    ubMethod('PUT');$d=istekVerisiAl();$cid=ubId($d['company_id']??null);$mid=ubId($d['mentor_id']??null);$rev=ubId($d['revision']??null);$decision=mEnum($d['status']??null,['approved','rejected']);$note=ubText($d,'review_note',1000,false);
    if($decision==='approved'&&!ubBool($d['checked_evidence']??false))mFail('evidence_required','Confirm affiliation evidence review.',400);
    if($mid===$uid)mFail('forbidden','Self-approval is not permitted.',403);
    mTx($p,function()use($p,$uid,$cid,$mid,$rev,$decision,$note){
        $c=iCompany($p,$cid,true);$a=iAffiliation($p,$cid,$mid,true);
        if($c['partnership_status']!=='approved'||$a['status']!=='pending'||$a['consent']!=='accepted'||(int)$a['revision']!==$rev)mFail('stale_review','Mentor affiliation has changed.');
        if($decision==='approved')iProfessional($p,$mid,true);
        mRun($p,'UPDATE company_mentors SET status=? WHERE company_id=? AND mentor_user_id=?',[$decision,$cid,$mid]);
        mRun($p,'UPDATE company_mentor_details SET reviewed_by=?,reviewed_at=UTC_TIMESTAMP(),review_note=?,revision=revision+1 WHERE company_id=? AND mentor_user_id=?',[$uid,$note,$cid,$mid]);
        iAudit($p,$cid,$uid,'affiliation_'.$decision,$mid);iNotifyMembers($p,$cid,'industry_affiliation_'.$decision);ubNotify($p,$mid,'industry_affiliation_'.$decision,['company_id'=>$cid]);
    });basariYanit(null,'Affiliation decision saved.');
default:mFail('not_found','Unknown industry administration action.',404);
}
