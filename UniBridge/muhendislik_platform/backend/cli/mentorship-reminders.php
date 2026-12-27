<?php
// Schedule daily alongside cleanup.php. Idempotent per application/period.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../services/mentorship.php';
$p=baglan();$count=0;
try{
    $apps=mRows($p,"SELECT a.id,a.cycle_id FROM mentorship_applications a JOIN mentorship_cycles c ON c.id=a.cycle_id WHERE a.status='active' AND c.status='active' AND UTC_DATE() BETWEEN c.start_date AND c.end_date");
    foreach($apps as $r){
        $count+=mTx($p,function()use($p,$r){
            mCycle($p,(int)$r['cycle_id'],true);$a=mApp($p,(int)$r['id'],true);
            $profile=ubAcademicProfile($p,(int)$a['student_id']);
            if(!$profile||!$profile['mentorship_eligible']||$a['status']!=='active'||$a['cycle_status']!=='active'||!ubMentorApproved($p,(int)$a['mentor_id']))return 0;
            $allow=mAllowance($p,$a);$events=[];
            if($allow['remaining'])$events[]=['question_available',$allow['period_number']];
            $days=(int)(new DateTimeImmutable(gmdate('Y-m-d')))->diff(new DateTimeImmutable($a['end_date']))->format('%r%a');
            if($days>=0&&$days<=7)$events[]=['cycle_ending',-1];
            $n=0;foreach($events as [$kind,$period]){
                if(mRow($p,'SELECT application_id FROM mentorship_reminders WHERE application_id=? AND kind=? AND period_number=?',[$a['id'],$kind,$period]))continue;
                mRun($p,'INSERT INTO mentorship_reminders(application_id,kind,period_number) VALUES(?,?,?)',[$a['id'],$kind,$period]);
                ubNotify($p,(int)$a['student_id'],'mentorship_'.$kind,['application_id'=>(int)$a['id']]);$n++;
            }return $n;
        });
    }echo "Mentorship reminders created: $count\n";
}catch(Throwable $e){fwrite(STDERR,"Reminder job failed. See local logs.\n");exit(1);}
