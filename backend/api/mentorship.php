<?php
require_once __DIR__.'/../services/industry.php';
baslikAyarla();$u=kullaniciDogrula();$p=baglan();$id=$u['id'];$action=$_GET['islem']??'student';$method=$_SERVER['REQUEST_METHOD'];
if($method!=='GET')mWriteLimit($p,$id);
switch($action){
case 'verification':
    if($method==='GET'){
        basariYanit(mRows($p,'SELECT id,status,evidence_url,evidence_description,created_at,reviewed_at FROM mentor_verifications WHERE mentor_user_id=? ORDER BY id DESC LIMIT 30',[$id]));
    }
    ubMethod('POST');$d=istekVerisiAl();$url=ubUrl($d,'evidence_url',false);$description=ubText($d,'evidence_description',4000);
    $result=mTx($p,function()use($p,$id,$url,$description){
        mRow($p,'SELECT id FROM kullanicilar WHERE id=? FOR UPDATE',[$id]);
        $m=mRow($p,'SELECT * FROM mentor_profiles WHERE user_id=? FOR UPDATE',[$id]);
        if(!$m)mFail('profile_required','Save a mentor identity first.');
        if($m['verification_status']==='approved')mFail('already_approved','Mentor is already verified.');
        if((int)$m['professional']&&!mRow($p,'SELECT mentor_user_id FROM mentor_experience WHERE mentor_user_id=?',[$id]))mFail('experience_required','Add your professional experience to your mentor identity first.');
        if(mRow($p,"SELECT id FROM mentor_verifications WHERE mentor_user_id=? AND status='pending'",[$id]))mFail('pending_verification','A verification request is already pending.');
        mRun($p,"UPDATE mentor_profiles SET verification_status='pending' WHERE user_id=?",[$id]);
        mRun($p,'INSERT INTO mentor_verifications(mentor_user_id,evidence_url,evidence_description) VALUES(?,?,?)',[$id,$url,$description]);
        return ['id'=>(int)$p->lastInsertId()];
    });basariYanit($result,'Verification submitted.',201);
case 'availability':
    ubMethod('PUT');$d=istekVerisiAl();$a=ubText($d,'availability',250);
    mTx($p,function()use($p,$id,$a){mMentor($p,$id,true);mRun($p,'UPDATE mentor_profiles SET availability=? WHERE user_id=?',[$a,$id]);});
    basariYanit(null,'Availability saved.');
case 'professional':
    mStudent($p,$u);
    if($method==='GET')basariYanit(mRow($p,'SELECT * FROM student_professional_profiles WHERE user_id=?',[$id]));
    ubMethod('PUT');$d=istekVerisiAl();
    $data=[$id,ubText($d,'interests',2000),ubText($d,'skills',2000),ubText($d,'career_field',150),ubText($d,'goals',2000),ubText($d,'language',80),ubText($d,'availability',250),ubUrl($d,'linkedin',false),ubUrl($d,'github',false)];
    mTx($p,function()use($p,$u,$data){
        mStudent($p,$u,true);
        mRun($p,'INSERT INTO student_professional_profiles(user_id,interests,skills,career_field,goals,language,availability,linkedin,github) VALUES(?,?,?,?,?,?,?,?,?)
        ON DUPLICATE KEY UPDATE interests=VALUES(interests),skills=VALUES(skills),career_field=VALUES(career_field),goals=VALUES(goals),language=VALUES(language),availability=VALUES(availability),linkedin=VALUES(linkedin),github=VALUES(github)',$data);
    });basariYanit(null,'Professional profile saved.');
case 'discover':
    ubMethod('GET');mStudent($p,$u);
    $search=ubText($_GET,'q',150,false);$offset=(sayfaAl()-1)*25;
    $term='%'.($search??'').'%';
    // Fetch a page in one query, then batch the public affiliations for that page.
    $rows=mRows($p,"SELECT m.user_id,k.ad_soyad AS name,m.alumni,m.professional,m.graduation_year,
        m.professional_title,m.employer,m.industry,m.expertise,m.languages,m.interests,m.availability,
        m.verification_status,b.ad AS alumni_department,u.ad AS alumni_university,e.experience
        FROM mentor_profiles m JOIN kullanicilar k ON k.id=m.user_id
        LEFT JOIN mentor_experience e ON e.mentor_user_id=m.user_id
        LEFT JOIN bolumler b ON b.id=m.alumni_department_id LEFT JOIN fakulteler f ON f.id=b.fakulte_id
        LEFT JOIN universiteler u ON u.id=f.universite_id
        WHERE m.verification_status='approved' AND EXISTS (
          SELECT 1 FROM user_roles r WHERE r.user_id=m.user_id AND
          ((m.alumni=1 AND r.role='alumni_mentor') OR (m.professional=1 AND r.role='professional_mentor')))
        AND (k.ad_soyad LIKE ? OR m.expertise LIKE ? OR m.professional_title LIKE ? OR m.industry LIKE ?)
        ORDER BY m.user_id LIMIT 26 OFFSET ".$offset,[$term,$term,$term,$term]);
    $items=array_slice($rows,0,25);
    $partners=iPartnersByMentor($p,array_column($items,'user_id'));
    foreach($items as &$item)$item['industry_partners']=$partners[$item['user_id']]??[];
    unset($item);
    basariYanit(['items'=>$items,'page'=>sayfaAl(),'has_more'=>count($rows)>25]);
case 'student':
    ubMethod('GET');$academic=mStudent($p,$u);
    $profile=mRow($p,'SELECT * FROM student_professional_profiles WHERE user_id=?',[$id]);
    $cycles=mRows($p,"SELECT id,name,specialization,start_date,end_date,question_days,cohort_capacity,response_business_days,shared_enabled FROM mentorship_cycles WHERE status='open' AND end_date>=UTC_DATE() ORDER BY start_date,id");
    $apps=mRows($p,'SELECT id FROM mentorship_applications WHERE student_id=? ORDER BY id DESC',[$id]);$items=[];
    foreach($apps as $r){
        $a=mApp($p,(int)$r['id']);$a['allowance']=mAllowance($p,$a);$a['mentor']=$a['mentor_id']?iMentorCard($p,(int)$a['mentor_id']):null;
        $a['members']=$a['cohort_id']&&in_array($a['status'],['matched','active','completed'],true)?mCohortMembers($p,(int)$a['cohort_id'],false):[];
        $a['questions']=mRows($p,'SELECT id,title,category,visibility,status,submitted_at,due_at,answered_at FROM mentorship_questions WHERE application_id=? ORDER BY id DESC',[$a['id']]);
        $a['shared_questions']=$a['cohort_id']&&in_array($a['status'],['active','completed'],true)?mRows($p,"SELECT q.id,q.title,q.status,q.submitted_at,k.ad_soyad AS student_name FROM mentorship_questions q JOIN mentorship_assignments x ON x.application_id=q.application_id JOIN mentorship_applications aa ON aa.id=x.application_id JOIN kullanicilar k ON k.id=aa.student_id WHERE x.cohort_id=? AND q.visibility='shared' AND aa.student_id<>? ORDER BY q.id DESC",[$a['cohort_id'],$id]):[];
        $items[]=$a;
    }
    basariYanit(['academic'=>$academic,'profile'=>$profile,'cycles'=>$cycles,'applications'=>$items,'registered'=>true]);
case 'apply':
    ubMethod('POST');$d=istekVerisiAl();$cycle=ubId($d['cycle_id']??null);$motivation=ubText($d,'motivation',3000);
    $result=mTx($p,function()use($p,$u,$id,$cycle,$motivation){
        $c=mCycle($p,$cycle,true);mStudent($p,$u,true);
        if($c['status']!=='open'||$c['end_date']<gmdate('Y-m-d'))mFail('cycle_closed','Applications are closed.');
        if(!mRow($p,'SELECT user_id FROM student_professional_profiles WHERE user_id=?',[$id]))mFail('profile_required','Create a professional profile first.');
        if(mRow($p,'SELECT id FROM mentorship_applications WHERE cycle_id=? AND student_id=?',[$cycle,$id]))mFail('duplicate_application','You already applied to this cycle.');
        mRun($p,'INSERT INTO mentorship_applications(cycle_id,student_id,motivation) VALUES(?,?,?)',[$cycle,$id,$motivation]);return ['id'=>(int)$p->lastInsertId()];
    });basariYanit($result,'Application submitted.',201);
case 'mentor':
    ubMethod('GET');mMentor($p,$id);
    $cohorts=mRows($p,'SELECT h.*,c.name AS cycle_name,c.status AS cycle_status,c.start_date,c.end_date,c.question_days,c.response_business_days,s.company_name_at_assignment AS sponsor_name FROM mentorship_cohorts h JOIN mentorship_cycles c ON c.id=h.cycle_id LEFT JOIN company_cohort_sponsorships s ON s.cohort_id=h.id WHERE h.mentor_id=? ORDER BY h.id DESC',[$id]);
    foreach($cohorts as &$h){
        $h['members']=mCohortMembers($p,(int)$h['id'],true);
        $h['questions']=mRows($p,'SELECT q.id,q.title,q.status,q.visibility,q.submitted_at,q.due_at,q.answered_at,k.ad_soyad AS student_name FROM mentorship_questions q JOIN mentorship_assignments x ON x.application_id=q.application_id JOIN mentorship_applications a ON a.id=x.application_id JOIN kullanicilar k ON k.id=a.student_id WHERE x.cohort_id=? ORDER BY q.id DESC',[$h['id']]);
    }unset($h);
    basariYanit(['profile'=>iMentorCard($p,$id),'cohorts'=>$cohorts]);
case 'question':
    if($method==='GET'){basariYanit(mQuestionView($p,$u,mQuestion($p,ubId($_GET['id']??null))));}
    ubMethod('POST');$d=istekVerisiAl();$app=ubId($d['application_id']??null);$title=ubText($d,'title',180);$body=ubText($d,'body',6000);
    $category=mEnum($d['category']??null,['career','skills','project','internship','industry','development']);
    $visibility=mEnum($d['visibility']??null,['private','shared']);$link=ubUrl($d,'project_url',false);
    $a=mApp($p,$app);if((int)$a['student_id']!==$id)mFail('forbidden','Not your application.',403);
    $result=mTx($p,function()use($p,$u,$id,$a,$app,$title,$body,$category,$visibility,$link){
        mCycle($p,(int)$a['cycle_id'],true);$a=mApp($p,$app,true);mStudent($p,$u,true);
        if($a['status']!=='active'||$a['cycle_status']!=='active')mFail('inactive','Your assignment is not active.');
        mMentor($p,(int)$a['mentor_id'],true);$period=mPeriod($a);
        if(!$period['within'])mFail('outside_period','The cycle is outside its question dates.');
        if($visibility==='shared'&&!(int)$a['shared_enabled'])mFail('sharing_disabled','Shared questions are disabled.');
        if(mRow($p,'SELECT id FROM mentorship_questions WHERE application_id=? AND period_number=?',[$app,$period['number']]))mFail('allowance_used','Question allowance already used for this period.');
        mRun($p,'INSERT INTO mentorship_questions(application_id,period_number,category,visibility,title,body,project_url,due_at) VALUES(?,?,?,?,?,?,?,?)',[$app,$period['number'],$category,$visibility,$title,$body,$link,mDeadline((int)$a['response_business_days'])]);
        $qid=(int)$p->lastInsertId();ubNotify($p,(int)$a['mentor_id'],'mentorship_question_received',['question_id'=>$qid]);return ['id'=>$qid];
    });basariYanit($result,'Question submitted.',201);
case 'respond':
    ubMethod('POST');$d=istekVerisiAl();$qid=ubId($d['question_id']??null);$event=mEnum($d['event']??null,['review','clarification_request','student_clarification','answer','close']);
    $body=ubText($d,'body',6000,!in_array($event,['review','close'],true));
    $q=mQuestion($p,$qid);mQuestionAccess($p,$u,$q);
    mTx($p,function()use($p,$u,$id,$qid,$q,$event,$body){
        mCycle($p,(int)$q['cycle_id'],true);
        $q=mQuestion($p,$qid);$access=mQuestionAccess($p,$u,$q);
        if($event==='close'&&$access==='owner'&&$q['status']==='answered'){
            mRun($p,"UPDATE mentorship_questions SET status='closed' WHERE id=?",[$qid]);return;
        }
        if($q['application_status']!=='active'||$q['cycle_status']!=='active')mFail('inactive','This program is not active.');
        if($access==='mentor'){
            mMentor($p,$id,true);
            $allowed=['review'=>['submitted'],'clarification_request'=>['submitted','under_review'],'answer'=>['submitted','under_review','clarification_requested']];
            if(!isset($allowed[$event])||!in_array($q['status'],$allowed[$event],true))mFail('invalid_transition','Action unavailable for this question.');
            $next=['review'=>'under_review','clarification_request'=>'clarification_requested','answer'=>'answered'][$event];
            if($event!=='review'){
                mRun($p,'INSERT INTO mentorship_responses(question_id,author_id,kind,body) VALUES(?,?,?,?)',[$qid,$id,$event,$body]);
                ubNotify($p,(int)$q['student_id'],'mentorship_'.$event,['question_id'=>$qid]);
            }
            mRun($p,'UPDATE mentorship_questions SET status=?,answered_at=IF(?=\'answered\',UTC_TIMESTAMP(),answered_at) WHERE id=?',[$next,$next,$qid]);
        }elseif($access==='owner'&&$event==='student_clarification'&&$q['status']==='clarification_requested'){
            mStudent($p,$u,true);mMentor($p,(int)$q['mentor_id'],true);
            mRun($p,'INSERT INTO mentorship_responses(question_id,author_id,kind,body) VALUES(?,?,?,?)',[$qid,$id,$event,$body]);
            mRun($p,"UPDATE mentorship_questions SET status='under_review' WHERE id=?",[$qid]);
            ubNotify($p,(int)$q['mentor_id'],'mentorship_student_clarification',['question_id'=>$qid]);
        }else mFail('forbidden','You cannot perform this action.',403);
    });basariYanit(null,'Question updated.');
case 'rating':
    ubMethod('POST');$d=istekVerisiAl();$qid=ubId($d['question_id']??null);$rating=mLimit($d['rating']??null,5);$feedback=ubText($d,'feedback',2000,false);
    $q=mQuestion($p,$qid);if(mQuestionAccess($p,$u,$q)!=='owner')mFail('forbidden','Only the question author can review.',403);
    mTx($p,function()use($p,$u,$qid,$rating,$feedback,$q){
        mCycle($p,(int)$q['cycle_id'],true);mStudent($p,$u,true);$q=mQuestion($p,$qid);
        if(!in_array($q['status'],['answered','closed'],true))mFail('not_answered','Wait for the mentor answer.');
        if(mRow($p,'SELECT question_id FROM mentorship_reviews WHERE question_id=?',[$qid]))mFail('already_rated','You already reviewed this response.');
        mRun($p,'INSERT INTO mentorship_reviews(question_id,rating,feedback) VALUES(?,?,?)',[$qid,$rating,$feedback]);
    });basariYanit(null,'Review saved.',201);
default:mFail('not_found','Unknown mentorship action.',404);
}
