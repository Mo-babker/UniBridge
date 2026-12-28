<?php
require_once __DIR__.'/core.php';

function mRows(PDO $p,string $sql,array $params=[]): array {
    $q=$p->prepare($sql);$q->execute($params);return $q->fetchAll();
}
function mRow(PDO $p,string $sql,array $params=[]): ?array {
    return mRows($p,$sql,$params)[0]??null;
}
function mRun(PDO $p,string $sql,array $params=[]): void {$p->prepare($sql)->execute($params);}
function mFail(string $code,string $message,int $http=409): never {
    $p=baglan();if($p->inTransaction())$p->rollBack();hataYanit($message,$http,$code);
}
function mTx(PDO $p,callable $fn): mixed {
    $p->beginTransaction();
    try{$r=$fn();$p->commit();return $r;}catch(Throwable $e){if($p->inTransaction())$p->rollBack();throw $e;}
}
function mLimit(mixed $x,int $max): int {
    $n=ubId($x);if($n>$max)mFail('invalid_value','Value is outside the allowed range.',400);return $n;
}
function mDate(mixed $x): string {
    if(!is_string($x)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$x))mFail('invalid_date','Use YYYY-MM-DD.',400);
    [$y,$m,$d]=array_map('intval',explode('-',$x));
    if($y<2000||$y>2099||!checkdate($m,$d,$y))mFail('invalid_date','Invalid calendar date.',400);
    return $x;
}
function mEnum(mixed $x,array $allowed): string {
    if(!in_array($x,$allowed,true))mFail('invalid_value','Invalid option.',400);return $x;
}
function mStudent(PDO $p,array $u,bool $lock=false): array {
    if($lock){
        mRow($p,'SELECT user_id FROM student_profiles WHERE user_id=? FOR UPDATE',[$u['id']]);
        mRow($p,'SELECT e.department_id FROM student_profiles s JOIN mentorship_eligibility e ON e.department_id=s.department_id WHERE s.user_id=? FOR UPDATE',[$u['id']]);
    }
    return ubRequireEligible($p,$u);
}
function mMentor(PDO $p,int $id,bool $lock=false): void {
    if($lock)mRow($p,'SELECT user_id FROM mentor_profiles WHERE user_id=? FOR UPDATE',[$id]);
    if(!ubMentorApproved($p,$id))mFail('mentor_not_approved','An approved mentor is required.',403);
}
function mWriteLimit(PDO $p,int $id): void {
    $key=hash('sha256','mentorship-write:'.$id);$w=intdiv(time(),900)*900;
    mRun($p,'INSERT INTO auth_rate_limits(scope_key,window_start,attempts) VALUES(?,?,1) ON DUPLICATE KEY UPDATE attempts=attempts+1',[$key,$w]);
    $r=mRow($p,'SELECT attempts FROM auth_rate_limits WHERE scope_key=? AND window_start=?',[$key,$w]);
    if((int)$r['attempts']>100)mFail('rate_limited','Too many requests; retry later.',429);
}
function mCycle(PDO $p,int $id,bool $lock=false): array {
    $r=mRow($p,'SELECT * FROM mentorship_cycles WHERE id=?'.($lock?' FOR UPDATE':''),[$id]);
    if(!$r)mFail('not_found','Cycle not found.',404);return $r;
}
function mApp(PDO $p,int $id,bool $lock=false): array {
    $r=mRow($p,'SELECT a.*,c.start_date,c.end_date,c.question_days,c.response_business_days,c.shared_enabled,c.status AS cycle_status,c.name AS cycle_name,
      x.cohort_id,h.name AS cohort_name,h.mentor_id,h.specialization,h.capacity,cs.company_name_at_assignment AS sponsor_name
      FROM mentorship_applications a JOIN mentorship_cycles c ON c.id=a.cycle_id
      LEFT JOIN mentorship_assignments x ON x.application_id=a.id LEFT JOIN mentorship_cohorts h ON h.id=x.cohort_id LEFT JOIN company_cohort_sponsorships cs ON cs.cohort_id=h.id WHERE a.id=?'.($lock?' FOR UPDATE':''),[$id]);
    if(!$r)mFail('not_found','Application not found.',404);return $r;
}
function mPeriod(array $a,?string $today=null): array {
    $today=$today??gmdate('Y-m-d');$start=new DateTimeImmutable($a['start_date'],new DateTimeZone('UTC'));
    $day=new DateTimeImmutable($today,new DateTimeZone('UTC'));
    $end=new DateTimeImmutable($a['end_date'],new DateTimeZone('UTC'));
    $days=(int)$a['question_days'];
    $index=$day<$start?-1:intdiv((int)$start->diff($day)->days,$days);
    $next=$index<0?$start:$start->modify('+'.(($index+1)*$days).' days');
    return ['number'=>$index,'within'=>$day>=$start&&$day<=$end,'next_date'=>$next<=$end?$next->format('Y-m-d'):null];
}
function mDeadline(int $days,?DateTimeImmutable $now=null): string {
    $now=$now??new DateTimeImmutable('now',new DateTimeZone('UTC'));
    while($days>0){$now=$now->modify('+1 day');if((int)$now->format('N')<=5)$days--;}
    return $now->format('Y-m-d H:i:s');
}
function mAllowance(PDO $p,array $a): array {
    $period=mPeriod($a);
    $used=$period['number']>=0&&mRow($p,'SELECT id FROM mentorship_questions WHERE application_id=? AND period_number=?',[$a['id'],$period['number']]);
    $allowed=$a['status']==='active'&&$a['cycle_status']==='active'&&$period['within']&&ubMentorApproved($p,(int)$a['mentor_id']);
    return ['remaining'=>$allowed&&!$used?1:0,'period_number'=>$period['number'],'next_date'=>$a['cycle_status']==='active'||$a['cycle_status']==='open'?$period['next_date']:null];
}
function mMentorCard(PDO $p,int $id): ?array {
    if(!ubMentorApproved($p,$id))return null;
    return mRow($p,'SELECT m.user_id,k.ad_soyad AS name,m.alumni,m.professional,m.graduation_year,m.professional_title,m.employer,m.industry,m.expertise,m.languages,m.interests,m.availability,
    m.verification_status,b.ad AS alumni_department,u.ad AS alumni_university,e.experience
    FROM mentor_profiles m JOIN kullanicilar k ON k.id=m.user_id
    LEFT JOIN mentor_experience e ON e.mentor_user_id=m.user_id LEFT JOIN bolumler b ON b.id=m.alumni_department_id LEFT JOIN fakulteler f ON f.id=b.fakulte_id LEFT JOIN universiteler u ON u.id=f.universite_id WHERE m.user_id=?',[$id]);
}
function mQuestion(PDO $p,int $id): array {
    $q=mRow($p,'SELECT q.*,a.student_id,a.cycle_id,a.status AS application_status,c.status AS cycle_status,x.cohort_id,h.mentor_id,k.ad_soyad AS student_name
    FROM mentorship_questions q JOIN mentorship_applications a ON a.id=q.application_id
    JOIN mentorship_cycles c ON c.id=a.cycle_id JOIN mentorship_assignments x ON x.application_id=a.id
    JOIN mentorship_cohorts h ON h.id=x.cohort_id JOIN kullanicilar k ON k.id=a.student_id WHERE q.id=?',[$id]);
    if(!$q)mFail('not_found','Question not found.',404);return $q;
}
// A mentor sees only their assigned threads; a student sees their own or explicitly shared threads in their cohort.
// Admin/company roles do not grant thread access.
function mQuestionAccess(PDO $p,array $u,array $q): string {
    $id=(int)$u['id'];
    if($id===(int)$q['mentor_id']){mMentor($p,$id);return 'mentor';}
    if($id===(int)$q['student_id']){mStudent($p,$u);return 'owner';}
    if($q['visibility']==='shared' && $u['rol']!=='admin'){
        mStudent($p,$u);
        if(mRow($p,"SELECT a.id FROM mentorship_assignments x JOIN mentorship_applications a ON a.id=x.application_id WHERE x.cohort_id=? AND a.student_id=? AND a.status IN ('active','completed')",[$q['cohort_id'],$id]))return 'shared';
    }
    mFail('forbidden','You cannot access this question.',403);
}
function mQuestionView(PDO $p,array $u,array $q): array {
    $access=mQuestionAccess($p,$u,$q);
    $q['access']=$access;
    $q['responses']=mRows($p,'SELECT r.id,r.kind,r.body,r.created_at,k.ad_soyad AS author_name FROM mentorship_responses r JOIN kullanicilar k ON k.id=r.author_id WHERE question_id=? ORDER BY r.id',[$q['id']]);
    $q['review']=$access==='shared'?null:mRow($p,'SELECT rating,feedback,created_at FROM mentorship_reviews WHERE question_id=?',[$q['id']]);
    return $q;
}
function mCohortMembers(PDO $p,int $cohort,bool $mentor): array {
    $sql='SELECT k.id,k.ad_soyad AS name,a.status';
    if($mentor)$sql.=',s.academic_year,b.ad AS department_name,f.ad AS faculty_name,u.ad AS university_name,xp.interests,xp.skills,xp.career_field,xp.goals,xp.language,xp.availability,xp.linkedin,xp.github';
    $sql.=' FROM mentorship_assignments x JOIN mentorship_applications a ON a.id=x.application_id JOIN kullanicilar k ON k.id=a.student_id
       JOIN student_professional_profiles xp ON xp.user_id=a.student_id JOIN student_profiles s ON s.user_id=a.student_id
       JOIN bolumler b ON b.id=s.department_id JOIN fakulteler f ON f.id=b.fakulte_id JOIN universiteler u ON u.id=f.universite_id
       WHERE x.cohort_id=? AND a.status IN (\'matched\',\'active\',\'completed\') ORDER BY k.ad_soyad';
    return mRows($p,$sql,[$cohort]);
}
