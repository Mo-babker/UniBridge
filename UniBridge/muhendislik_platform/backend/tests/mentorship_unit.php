<?php
// No database connection needed. Run: php tests/mentorship_unit.php
require_once __DIR__.'/../services/mentorship.php';
function check($v,$message){if(!$v)throw new RuntimeException($message);echo "PASS $message\n";}
$a=['start_date'=>'2026-01-01','end_date'=>'2026-04-01','question_days'=>14];
check(mPeriod($a,'2025-12-31')===['number'=>-1,'within'=>false,'next_date'=>'2026-01-01'],'before program');
check(mPeriod($a,'2026-01-01')['number']===0,'first period');
check(mPeriod($a,'2026-01-14')['number']===0,'last day of first period');
check(mPeriod($a,'2026-01-15')['number']===1,'next period');
check(mPeriod($a,'2026-04-02')['within']===false,'outside program');
check(mPeriod($a,'2026-04-01')['next_date']===null,'last program day');
$a['question_days']=7;
check(mPeriod($a,'2026-01-08')['number']===1,'configurable question frequency');
check(mDeadline(1,new DateTimeImmutable('2026-01-02 10:00:00',new DateTimeZone('UTC')))==='2026-01-05 10:00:00','Friday to Monday');
check(mDeadline(5,new DateTimeImmutable('2026-01-02 10:00:00',new DateTimeZone('UTC')))==='2026-01-09 10:00:00','Five business days');
