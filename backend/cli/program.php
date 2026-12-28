<?php
// Called inside sunum.php's locked transaction on a disposable database.
if (PHP_SAPI !== 'cli') {http_response_code(404); exit;}
function seedProgram(PDO $p, int $department, array $students, array &$credentials): void {
    $accounts=[];
    foreach(['admin'=>'Kampüs Yönetimi','mentor'=>'Elif Karaca','partner'=>'Bora Kaya'] as $key=>$name){
        $email="$key@unibridge.example.test";
        $password=bin2hex(random_bytes(16));
        $accounts[$key]=addRow($p,'INSERT INTO kullanicilar(ad_soyad,email,sifre,rol) VALUES(?,?,?,?)',
            ["$name",$email,password_hash($password,PASSWORD_DEFAULT),$key==='admin'?'admin':'ogrenci']);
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
        VALUES(?,'Yapay Zekâ ve Veri Bilimi','Python, SQL ve istatistik','Veri Bilimi','Staj için portfolyo hazırlamak','Türkçe','Cumartesi öğleden sonra')",[$students['engineer']]);
    $company='Palandöken Veri Atölyesi';
    $run("INSERT INTO mentor_profiles(user_id,professional,professional_title,employer,industry,expertise,languages,availability,verification_status)
        VALUES(?,1,'Veri Bilimci',?,'Yazılım ve Veri Analitiği','Veri analizi, yapay zekâ ve model değerlendirme','Türkçe, İngilizce','Haftada bir','approved')",[$mentor,$company]);
    $run("INSERT INTO mentor_experience(mentor_user_id,experience) VALUES(?,'Üretim süreçlerinde veri analizi ve tahmin modelleri')",[$mentor]);
    $run("INSERT INTO mentor_verifications(mentor_user_id,evidence_description,status,reviewed_by,reviewed_at)
        VALUES(?,'Yerel sunum / verification only','approved',?,UTC_TIMESTAMP())",[$mentor,$admin]);
    $run("INSERT INTO user_roles(user_id,role,granted_by) VALUES(?,'professional_mentor',?),(?,'company_representative',?)",[$mentor,$admin,$owner,$admin]);
    $cid=addRow($p,"INSERT INTO companies(name,industry,description,contact_email,partnership_status)
        VALUES(?,'Yazılım ve Veri Analitiği','Erzurum merkezli ekip, üretim verilerinin görselleştirilmesi ve enerji verimliliği üzerine çalışıyor.','partner@unibridge.example.test','approved')",[$company]);
    $run('INSERT INTO company_profiles(company_id,owner_user_id) VALUES(?,?)',[$cid,$owner]);
    $run('INSERT INTO company_users(company_id,user_id) VALUES(?,?)',[$cid,$owner]);
    $run("INSERT INTO company_partnerships(company_id,submitted_by,evidence_description,status,reviewed_by,reviewed_at)
        VALUES(?,?,'Yerel sunum / partnership','approved',?,UTC_TIMESTAMP())",[$cid,$owner,$admin]);
    $run("INSERT INTO company_mentors(company_id,mentor_user_id,status) VALUES(?,?,'approved')",[$cid,$mentor]);
    $run("INSERT INTO company_mentor_details(company_id,mentor_user_id,invited_by,consent,offered_capacity,evidence_description,reviewed_by,reviewed_at)
        VALUES(?,?,?,'accepted',6,'Yerel sunum / consent',?,UTC_TIMESTAMP())",[$cid,$mentor,$owner,$admin]);
    $cycle=addRow($p,"INSERT INTO mentorship_cycles(name,specialization,start_date,end_date,question_days,cohort_capacity,created_by)
        VALUES('Veri Bilimi ve Staj Hazırlığı','Yapay Zekâ ve Veri Bilimi',UTC_DATE(),DATE_ADD(UTC_DATE(),INTERVAL 84 DAY),14,4,?)",[$admin]);
    $cohort=addRow($p,"INSERT INTO mentorship_cohorts(cycle_id,mentor_id,name,specialization,capacity)
        VALUES(?,?,'Portfolyo Atölyesi','Yapay Zekâ ve Veri Bilimi',4)",[$cycle,$mentor]);
    $run('INSERT INTO company_cohort_sponsorships(cohort_id,company_id,mentor_user_id,company_name_at_assignment,created_by) VALUES(?,?,?,?,?)',[$cohort,$cid,$mentor,$company,$admin]);

    $live=addRow($p,"INSERT INTO mentorship_cycles(name,specialization,start_date,end_date,status,created_by) VALUES('Üretimde Veri Analizi','Endüstriyel yazılım',UTC_DATE(),DATE_ADD(UTC_DATE(),INTERVAL 56 DAY),'active',?)",[$admin]);
    $group=addRow($p,"INSERT INTO mentorship_cohorts(cycle_id,mentor_id,name,specialization,capacity) VALUES(?,?,'Enerji Verimliliği','Veri analizi',2)",[$live,$mentor]);
    $app=addRow($p,"INSERT INTO mentorship_applications(cycle_id,student_id,motivation,status,reviewed_by,reviewed_at) VALUES(?,?,'Enerji tüketim verilerini yorumlamayı öğrenmek istiyorum.','active',?,UTC_TIMESTAMP())",[$live,$students['engineer'],$admin]);
    $run('INSERT INTO mentorship_assignments(application_id,cohort_id,assigned_by) VALUES(?,?,?)',[$app,$group,$admin]);
    $run("INSERT INTO mentorship_questions(application_id,period_number,category,visibility,title,body,due_at) VALUES(?,1,'project','private','Enerji tüketimini nasıl karşılaştırabilirim?','Atölyedeki makinelerin çalışma süreleri farklı. Saatlik tüketimi mi yoksa üretilen parça başına tüketimi mi esas almalıyım?',DATE_ADD(UTC_TIMESTAMP(),INTERVAL 7 DAY))",[$app]);
}
