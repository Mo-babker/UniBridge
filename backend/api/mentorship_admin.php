<?php
require_once __DIR__.'/../services/industry.php';
baslikAyarla();$u=adminKontrol();$p=baglan();$id=$u['id'];$action=$_GET['islem']??'overview';$method=$_SERVER['REQUEST_METHOD'];
if($method!=='GET')mWriteLimit($p,$id);
switch($action){
case 'overview':
    ubMethod('GET');
    $cycles=mRows($p,'SELECT c.*,(SELECT COUNT(*) FROM mentorship_applications a WHERE a.cycle_id=c.id) AS applications,(SELECT COUNT(*) FROM mentorship_cohorts h WHERE h.cycle_id=c.id) AS cohorts FROM mentorship_cycles c ORDER BY c.id DESC');
    $mentors=mRows($p,"SELECT DISTINCT m.user_id,k.ad_soyad AS name,m.expertise,m.availability,m.professional_title,(SELECT COUNT(*) FROM mentorship_cohorts h JOIN mentorship_cycles c ON c.id=h.cycle_id WHERE h.mentor_id=m.user_id AND c.status IN ('open','active')) AS workload FROM mentor_profiles m JOIN kullanicilar k ON k.id=m.user_id JOIN user_roles r ON r.user_id=m.user_id WHERE m.verification_status='approved' AND ((m.alumni=1 AND r.role='alumni_mentor') OR (m.professional=1 AND r.role='professional_mentor')) ORDER BY k.ad_soyad");
    $verifications=mRows($p,"SELECT v.id,v.mentor_user_id,v.evidence_url,v.evidence_description,v.created_at,m.alumni,m.professional,m.graduation_year,m.professional_title,m.employer,m.industry,m.expertise,m.languages,m.availability,m.interests,e.experience,k.ad_soyad AS name,b.ad AS department_name,un.ad AS university_name
    FROM mentor_verifications v JOIN mentor_profiles m ON m.user_id=v.mentor_user_id JOIN kullanicilar k ON k.id=m.user_id LEFT JOIN mentor_experience e ON e.mentor_user_id=m.user_id LEFT JOIN bolumler b ON b.id=m.alumni_department_id LEFT JOIN fakulteler f ON f.id=b.fakulte_id LEFT JOIN universiteler un ON un.id=f.universite_id
    WHERE v.status='pending' ORDER BY v.id LIMIT 100");
    $metrics=mRow($p,"SELECT (SELECT COUNT(*) FROM mentorship_cycles WHERE status='active') AS active_cycles,
     (SELECT COUNT(*) FROM mentorship_cohorts h JOIN mentorship_cycles c ON c.id=h.cycle_id WHERE c.status='active') AS active_cohorts,
     (SELECT COUNT(*) FROM mentorship_applications WHERE status='accepted') AS unassigned,
     (SELECT COUNT(*) FROM mentorship_applications WHERE status='completed') AS completed,
     (SELECT COUNT(DISTINCT h.mentor_id) FROM mentorship_cohorts h JOIN mentorship_cycles c ON c.id=h.cycle_id JOIN mentor_profiles m ON m.user_id=h.mentor_id WHERE c.status='active' AND m.verification_status='approved') AS active_mentors,
     (SELECT ROUND(100*SUM(a.status='completed')/NULLIF(COUNT(*),0),1) FROM mentorship_applications a JOIN mentorship_assignments x ON x.application_id=a.id JOIN mentorship_cycles c ON c.id=a.cycle_id WHERE c.status='completed') AS completion_rate,
     (SELECT COUNT(*) FROM mentorship_questions WHERE status IN ('answered','closed')) AS answered,
     (SELECT COUNT(*) FROM mentorship_questions q JOIN mentorship_applications a ON a.id=q.application_id JOIN mentorship_cycles c ON c.id=a.cycle_id WHERE q.status IN ('submitted','under_review','clarification_requested') AND q.due_at<UTC_TIMESTAMP() AND a.status='active' AND c.status='active') AS overdue,
     (SELECT ROUND(AVG(TIMESTAMPDIFF(HOUR,submitted_at,answered_at)),1) FROM mentorship_questions WHERE answered_at IS NOT NULL) AS mean_response_hours,
     (SELECT ROUND(AVG(rating),2) FROM mentorship_reviews) AS mean_rating");
    basariYanit(['cycles'=>$cycles,'mentors'=>$mentors,'verifications'=>$verifications,'metrics'=>$metrics,'sponsor_options'=>iSponsorOptions($p)]);
case 'verify':
    ubMethod('PUT');$d=istekVerisiAl();$vid=ubId($d['id']??null);$decision=mEnum($d['status']??null,['approved','rejected']);
    if($decision==='approved'&&!ubBool($d['checked_evidence']??false))mFail('evidence_required','Confirm independent evidence review.',400);
    $v=mRow($p,'SELECT mentor_user_id FROM mentor_verifications WHERE id=?',[$vid]);if(!$v)mFail('not_found','Verification not found.',404);
    mTx($p,function()use($p,$id,$vid,$decision,$v){
        $mentor=(int)$v['mentor_user_id'];
        if($mentor===$id)mFail('forbidden','You cannot verify your own profile.',403);
        mRow($p,'SELECT id FROM kullanicilar WHERE id=? FOR UPDATE',[$mentor]);
        $m=mRow($p,'SELECT * FROM mentor_profiles WHERE user_id=? FOR UPDATE',[$mentor]);
        $request=mRow($p,'SELECT status FROM mentor_verifications WHERE id=? FOR UPDATE',[$vid]);
        if(!$m||$request['status']!=='pending'||$m['verification_status']!=='pending')mFail('stale_review','Verification has changed. Refresh the queue.');
        mRun($p,'UPDATE mentor_verifications SET status=?,reviewed_by=?,reviewed_at=UTC_TIMESTAMP() WHERE id=?',[$decision,$id,$vid]);
        mRun($p,'UPDATE mentor_profiles SET verification_status=? WHERE user_id=?',[$decision,$mentor]);
        if($decision==='approved'){
            foreach(['alumni'=>'alumni_mentor','professional'=>'professional_mentor'] as $flag=>$role)
                if((int)$m[$flag])mRun($p,'INSERT INTO user_roles(user_id,role,granted_by) VALUES(?,?,?) ON DUPLICATE KEY UPDATE granted_by=VALUES(granted_by)',[$mentor,$role,$id]);
        }
        ubNotify($p,$mentor,'mentorship_verification_'.$decision,[]);
    });basariYanit(null,'Verification decision saved.');
case 'revoke':
    ubMethod('PUT');$d=istekVerisiAl();$mentor=ubId($d['mentor_id']??null);
    if($mentor===$id)mFail('forbidden','You cannot revoke your own verification.',403);
    mTx($p,function()use($p,$mentor){
        mRow($p,'SELECT id FROM kullanicilar WHERE id=? FOR UPDATE',[$mentor]);mMentor($p,$mentor,true);
        mRun($p,"UPDATE mentor_profiles SET verification_status='rejected' WHERE user_id=?",[$mentor]);
        mRun($p,"DELETE FROM user_roles WHERE user_id=? AND role IN ('alumni_mentor','professional_mentor')",[$mentor]);
        ubNotify($p,$mentor,'mentorship_verification_revoked',[]);
    });basariYanit(null,'Mentor verification revoked.');
case 'cycle':
    if($method==='GET'){
        $cid=ubId($_GET['id']??null);$c=mCycle($p,$cid);
        $apps=mRows($p,"SELECT a.*,k.ad_soyad AS name,s.review_status,COALESCE(e.enabled,0) AS eligible_department,b.ad AS department_name,xp.career_field,xp.interests,xp.skills,xp.goals,xp.language,xp.availability,x.cohort_id
          FROM mentorship_applications a JOIN kullanicilar k ON k.id=a.student_id JOIN student_profiles s ON s.user_id=a.student_id JOIN bolumler b ON b.id=s.department_id LEFT JOIN mentorship_eligibility e ON e.department_id=s.department_id JOIN student_professional_profiles xp ON xp.user_id=a.student_id LEFT JOIN mentorship_assignments x ON x.application_id=a.id WHERE a.cycle_id=? ORDER BY a.id",[$cid]);
        $cohorts=mRows($p,'SELECT h.*,k.ad_soyad AS mentor_name,s.company_name_at_assignment AS sponsor_name,(SELECT COUNT(*) FROM mentorship_assignments x WHERE x.cohort_id=h.id) AS member_count FROM mentorship_cohorts h JOIN kullanicilar k ON k.id=h.mentor_id LEFT JOIN company_cohort_sponsorships s ON s.cohort_id=h.id WHERE h.cycle_id=? ORDER BY h.id',[$cid]);
        $pending=mRows($p,"SELECT q.id,q.status,q.submitted_at,q.due_at,h.name AS cohort_name,k.ad_soyad AS mentor_name FROM mentorship_questions q JOIN mentorship_applications a ON a.id=q.application_id JOIN mentorship_assignments x ON x.application_id=a.id JOIN mentorship_cohorts h ON h.id=x.cohort_id JOIN kullanicilar k ON k.id=h.mentor_id WHERE a.cycle_id=? AND q.status IN ('submitted','under_review','clarification_requested') ORDER BY q.due_at",[$cid]);
        basariYanit(['cycle'=>$c,'applications'=>$apps,'cohorts'=>$cohorts,'pending'=>$pending]);
    }
    ubMethod('POST');$d=istekVerisiAl();
    $name=ubText($d,'name',180);$spec=ubText($d,'specialization',150);$start=mDate($d['start_date']??null);$end=mDate($d['end_date']??null);
    if($end<=$start||$end<gmdate('Y-m-d'))mFail('invalid_dates','End date must be after start and not in the past.',400);
    $days=mLimit($d['question_days']??14,90);$capacity=mLimit($d['cohort_capacity']??6,30);$response=mLimit($d['response_business_days']??5,30);$shared=ubBool($d['shared_enabled']??true);
    mRun($p,'INSERT INTO mentorship_cycles(name,specialization,start_date,end_date,question_days,cohort_capacity,response_business_days,shared_enabled,created_by) VALUES(?,?,?,?,?,?,?,?,?)',[$name,$spec,$start,$end,$days,$capacity,$response,$shared,$id]);
    basariYanit(['id'=>(int)$p->lastInsertId()],'Cycle created.',201);
case 'application':
    ubMethod('PUT');$d=istekVerisiAl();$aid=ubId($d['id']??null);$status=mEnum($d['status']??null,['accepted','rejected','suspended']);$a=mApp($p,$aid);
    mTx($p,function()use($p,$id,$aid,$a,$status){
        $c=mCycle($p,(int)$a['cycle_id'],true);$a=mApp($p,$aid,true);
        if(!in_array($c['status'],['open','active'],true))mFail('cycle_closed','The cycle is closed.');
        if($status==='suspended'){
            if(!in_array($a['status'],['accepted','matched','active'],true))mFail('invalid_transition','Application cannot be suspended.');
        }else{
            if($a['status']!=='applied')mFail('invalid_transition','Only pending applications can be reviewed.');
            if($status==='accepted')mStudent($p,['id'=>(int)$a['student_id'],'rol'=>'ogrenci'],true);
        }
        mRun($p,'UPDATE mentorship_applications SET status=?,reviewed_by=?,reviewed_at=UTC_TIMESTAMP() WHERE id=?',[$status,$id,$aid]);
        ubNotify($p,(int)$a['student_id'],'mentorship_application_'.$status,['application_id'=>$aid]);
    });basariYanit(null,'Application updated.');
case 'cohort':
    ubMethod('POST');$d=istekVerisiAl();$cid=ubId($d['cycle_id']??null);$mentor=ubId($d['mentor_id']??null);
    $name=ubText($d,'name',150);$spec=ubText($d,'specialization',150);$cap=mLimit($d['capacity']??null,30);$company=isset($d['company_id'])?ubId($d['company_id']):null;
    $result=mTx($p,function()use($p,$cid,$mentor,$name,$spec,$cap,$company,$id){
        $c=mCycle($p,$cid,true);
        $sponsor=$company!==null?iSponsor($p,$company,$mentor,$cap):null;
        mMentor($p,$mentor,true);
        if(!in_array($c['status'],['open','active'],true)||$c['end_date']<gmdate('Y-m-d'))mFail('cycle_closed','Cannot add a cohort to this cycle.');
        if($cap>(int)$c['cohort_capacity'])mFail('capacity_limit','Capacity exceeds cycle limit.',400);
        mRun($p,'INSERT INTO mentorship_cohorts(cycle_id,mentor_id,name,specialization,capacity) VALUES(?,?,?,?,?)',[$cid,$mentor,$name,$spec,$cap]);$hid=(int)$p->lastInsertId();
        if($sponsor){mRun($p,'INSERT INTO company_cohort_sponsorships(cohort_id,company_id,mentor_user_id,company_name_at_assignment,created_by) VALUES(?,?,?,?,?)',[$hid,$company,$mentor,$sponsor['name'],$id]);iAudit($p,$company,$id,'cohort_capacity_reserved',$mentor);}
        return ['id'=>$hid];
    });basariYanit($result,'Cohort created.',201);
case 'assign':
    ubMethod('POST');$d=istekVerisiAl();$aid=ubId($d['application_id']??null);$hid=ubId($d['cohort_id']??null);$a=mApp($p,$aid);
    mTx($p,function()use($p,$id,$aid,$hid,$a){
        $c=mCycle($p,(int)$a['cycle_id'],true);$a=mApp($p,$aid,true);
        $reassign=$c['status']==='open'&&$a['status']==='matched'&&$a['cohort_id']&&(int)$a['cohort_id']!==$hid;
        if(!in_array($c['status'],['open','active'],true)||$c['end_date']<gmdate('Y-m-d')||(!$reassign&&($a['status']!=='accepted'||$a['cohort_id'])))mFail('invalid_transition','Only accepted students or pre-activation reassignments can be matched.');
        $h=mRow($p,'SELECT * FROM mentorship_cohorts WHERE id=? AND cycle_id=? FOR UPDATE',[$hid,$c['id']]);
        if(!$h)mFail('invalid_cohort','Cohort belongs to another cycle or does not exist.',400);
        if((int)$h['mentor_id']===(int)$a['student_id'])mFail('self_assignment','A mentor cannot mentor themselves.');
        iCohortSponsor($p,(int)$h['id'],(int)$h['mentor_id']);mMentor($p,(int)$h['mentor_id'],true);mStudent($p,['id'=>(int)$a['student_id'],'rol'=>'ogrenci'],true);
        $count=mRow($p,'SELECT COUNT(*) AS n FROM mentorship_assignments WHERE cohort_id=?',[$hid]);
        if((int)$count['n']>=(int)$h['capacity'])mFail('cohort_full','Cohort capacity is full.');
        if($reassign)mRun($p,'UPDATE mentorship_assignments SET cohort_id=?,assigned_by=?,assigned_at=UTC_TIMESTAMP() WHERE application_id=?',[$hid,$id,$aid]);
        else mRun($p,'INSERT INTO mentorship_assignments(application_id,cohort_id,assigned_by) VALUES(?,?,?)',[$aid,$hid,$id]);
        $state=$c['status']==='active'?'active':'matched';mRun($p,'UPDATE mentorship_applications SET status=? WHERE id=?',[$state,$aid]);
        ubNotify($p,(int)$a['student_id'],'mentorship_assigned',['application_id'=>$aid]);ubNotify($p,(int)$h['mentor_id'],'mentorship_member_assigned',['cohort_id'=>$hid]);
    });basariYanit(null,'Student assigned.',201);
case 'lifecycle':
    ubMethod('PUT');$d=istekVerisiAl();$cid=ubId($d['cycle_id']??null);$status=mEnum($d['status']??null,['active','completed','suspended']);
    mTx($p,function()use($p,$cid,$status){
        $c=mCycle($p,$cid,true);
        if(($status==='active'&&$c['status']!=='open')||($status==='completed'&&$c['status']!=='active')||($status==='suspended'&&!in_array($c['status'],['open','active'],true)))mFail('invalid_transition','Invalid cycle transition.');
        if($status==='active'&&($c['start_date']>gmdate('Y-m-d')||$c['end_date']<gmdate('Y-m-d')))mFail('outside_period','Activate during the configured dates.');
        $apps=mRows($p,'SELECT a.id,a.student_id,a.status,h.mentor_id FROM mentorship_applications a LEFT JOIN mentorship_assignments x ON x.application_id=a.id LEFT JOIN mentorship_cohorts h ON h.id=x.cohort_id WHERE a.cycle_id=? FOR UPDATE',[$cid]);
        if($status==='active'){
            $matched=array_filter($apps,fn($a)=>$a['status']==='matched');
            if(!$matched)mFail('no_assignments','Assign at least one eligible student first.');
            foreach($matched as $a){mStudent($p,['id'=>(int)$a['student_id'],'rol'=>'ogrenci'],true);mMentor($p,(int)$a['mentor_id'],true);}
        }
        mRun($p,'UPDATE mentorship_cycles SET status=? WHERE id=?',[$status,$cid]);
        foreach($apps as $a){
            $next=null;
            if($status==='active'&&$a['status']==='matched')$next='active';
            if($status==='completed'&&$a['status']==='active')$next='completed';
            if(in_array($status,['completed','suspended'],true)&&in_array($a['status'],['applied','accepted','matched','active'],true)&&!$next)$next='suspended';
            if($next){mRun($p,'UPDATE mentorship_applications SET status=? WHERE id=?',[$next,$a['id']]);ubNotify($p,(int)$a['student_id'],'mentorship_program_'.$next,['application_id'=>(int)$a['id']]);}
        }
    });basariYanit(null,'Cycle status updated.');
default:mFail('not_found','Unknown mentorship administration action.',404);
}
