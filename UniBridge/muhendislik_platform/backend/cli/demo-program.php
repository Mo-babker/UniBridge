<?php
// Called inside demo-peer.php's locked transaction on a disposable database.
if (PHP_SAPI !== 'cli') {http_response_code(404); exit;}
function demoProgram(PDO $p, int $department, array $students, array &$credentials): void {
    $accounts=[];
    foreach(['admin'=>'Program Administrator','mentor'=>'Data Science Mentor','partner'=>'Company Owner'] as $key=>$name){
        $email="demo.$key@unibridge.example.test";
        $password=bin2hex(random_bytes(16));
        $accounts[$key]=demoId($p,'INSERT INTO kullanicilar(ad_soyad,email,sifre,rol) VALUES(?,?,?,?)',
            ["DEMO $name",$email,password_hash($password,PASSWORD_DEFAULT),$key==='admin'?'admin':'ogrenci']);
        $credentials[]=[$email,$password];
    }
    $admin=$accounts['admin']; $mentor=$accounts['mentor']; $owner=$accounts['partner'];
    $run=static function(string $sql,array $params) use ($p):void {$p->prepare($sql)->execute($params);};
    foreach($students as $student){
        $run("UPDATE student_profiles SET review_status='approved',reviewed_by=?,reviewed_at=UTC_TIMESTAMP() WHERE user_id=?",[$admin,$student]);
        $run("INSERT INTO notifications(user_id,event_type,payload) VALUES(?,'academic_profile_approved','{}')",[$student]);
    }
    $run('INSERT INTO mentorship_eligibility(department_id,enabled,updated_by) VALUES(?,1,?)',[$department,$admin]);
    $run("INSERT INTO student_professional_profiles(user_id,interests,skills,career_field,goals,language,availability)
        VALUES(?,'AI and Data Science','Python, SQL and statistics','Data Science','Build an internship portfolio','English','Saturday afternoons')",[$students['engineer']]);
    $company='DEMO Northstar Analytics (fictional)';
    $run("INSERT INTO mentor_profiles(user_id,professional,professional_title,employer,industry,expertise,languages,availability,verification_status)
        VALUES(?,1,'Data Scientist',?,'Technology','Data Science, AI, model evaluation','English, Turkish','Weekly','approved')",[$mentor,$company]);
    $run("INSERT INTO mentor_experience(mentor_user_id,experience) VALUES(?,'Fictional analytics team lead for demonstration only')",[$mentor]);
    $run("INSERT INTO mentor_verifications(mentor_user_id,evidence_description,status,reviewed_by,reviewed_at)
        VALUES(?,'DEMO simulated verification only','approved',?,UTC_TIMESTAMP())",[$mentor,$admin]);
    $run("INSERT INTO user_roles(user_id,role,granted_by) VALUES(?,'professional_mentor',?),(?,'company_representative',?)",[$mentor,$admin,$owner,$admin]);
    $cid=demoId($p,"INSERT INTO companies(name,industry,description,contact_email,partnership_status)
        VALUES(?,'Technology','Fictional partner for the UniBridge demonstration','demo.partner@unibridge.example.test','approved')",[$company]);
    $run('INSERT INTO company_profiles(company_id,owner_user_id) VALUES(?,?)',[$cid,$owner]);
    $run('INSERT INTO company_users(company_id,user_id) VALUES(?,?)',[$cid,$owner]);
    $run("INSERT INTO company_partnerships(company_id,submitted_by,evidence_description,status,reviewed_by,reviewed_at)
        VALUES(?,?,'DEMO simulated partnership','approved',?,UTC_TIMESTAMP())",[$cid,$owner,$admin]);
    $run("INSERT INTO company_mentors(company_id,mentor_user_id,status) VALUES(?,?,'approved')",[$cid,$mentor]);
    $run("INSERT INTO company_mentor_details(company_id,mentor_user_id,invited_by,consent,offered_capacity,evidence_description,reviewed_by,reviewed_at)
        VALUES(?,?,?,'accepted',6,'DEMO simulated consent',?,UTC_TIMESTAMP())",[$cid,$mentor,$owner,$admin]);
    $cycle=demoId($p,"INSERT INTO mentorship_cycles(name,specialization,start_date,end_date,question_days,cohort_capacity,created_by)
        VALUES('DEMO Data Science Internship Lab','AI and Data Science',UTC_DATE(),DATE_ADD(UTC_DATE(),INTERVAL 84 DAY),14,4,?)",[$admin]);
    $cohort=demoId($p,"INSERT INTO mentorship_cohorts(cycle_id,mentor_id,name,specialization,capacity)
        VALUES(?,?,'DEMO Portfolio Studio','AI and Data Science',4)",[$cycle,$mentor]);
    $run('INSERT INTO company_cohort_sponsorships(cohort_id,company_id,mentor_user_id,company_name_at_assignment,created_by) VALUES(?,?,?,?,?)',[$cohort,$cid,$mentor,$company,$admin]);
}
