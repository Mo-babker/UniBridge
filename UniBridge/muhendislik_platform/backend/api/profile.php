<?php
require_once __DIR__ . '/../services/core.php';
baslikAyarla();
$action=$_GET['islem'] ?? 'me';
$method=$_SERVER['REQUEST_METHOD'];
$u=kullaniciDogrula();
$pdo=baglan();

switch ($action) {
case 'me':
    ubMethod('GET');
    basariYanit(ubUserView($pdo,$u));

case 'academic':
    ubMethod('PUT');
    ubRequireRole($pdo,$u,'student');
    $data=istekVerisiAl();
    $department=ubId($data['department_id'] ?? null);
    $year=ubId($data['academic_year'] ?? null);
    if ($year>8) hataYanit('Akademik yıl 1–8 olmalıdır.',400,'invalid_year');
    ubDepartment($pdo,$department);
    $pdo->beginTransaction();
    try {
        $pdo->prepare('SELECT id FROM kullanicilar WHERE id=? FOR UPDATE')->execute([$u['id']]);
        $q=$pdo->prepare('SELECT department_id,academic_year FROM student_profiles WHERE user_id=? FOR UPDATE');
        $q->execute([$u['id']]);$old=$q->fetch();
        if (!$old) {
            $pdo->prepare('INSERT INTO student_profiles(user_id,department_id,academic_year) VALUES(?,?,?)')
                ->execute([$u['id'],$department,$year]);
        } elseif ((int)$old['department_id']!==$department || (int)$old['academic_year']!==$year) {
            $pdo->prepare("UPDATE student_profiles SET department_id=?,academic_year=?,revision=revision+1,
                review_status='pending',reviewed_by=NULL,reviewed_at=NULL WHERE user_id=?")->execute([$department,$year,$u['id']]);
        }
        $profile=ubAcademicProfile($pdo,$u['id']);
        $pdo->commit();
    } catch (Throwable $e) { if($pdo->inTransaction())$pdo->rollBack();throw $e; }
    basariYanit($profile,'Akademik profil kaydedildi.');

case 'pending':
    ubMethod('GET'); ubRequireRole($pdo,$u,'admin');
    $page=sayfaAl(); $offset=($page-1)*50;
    $q=$pdo->prepare("SELECT p.user_id,p.department_id,p.academic_year,p.revision,p.review_status,k.ad_soyad,
        k.email,k.ogrenci_no,b.ad AS department_name,f.ad AS faculty_name,un.ad AS university_name
        FROM student_profiles p JOIN kullanicilar k ON k.id=p.user_id JOIN bolumler b ON b.id=p.department_id
        JOIN fakulteler f ON f.id=b.fakulte_id JOIN universiteler un ON un.id=f.universite_id
        WHERE p.review_status='pending' ORDER BY p.updated_at,p.user_id LIMIT 50 OFFSET ?");
    $q->bindValue(1,$offset,PDO::PARAM_INT);$q->execute();basariYanit($q->fetchAll());

case 'review':
    ubMethod('PUT'); ubRequireRole($pdo,$u,'admin');
    $data=istekVerisiAl();$id=ubId($data['user_id'] ?? null);$revision=ubId($data['revision'] ?? null);
    $status=$data['status'] ?? '';
    if (!in_array($status,['approved','rejected'],true)) hataYanit('Geçersiz durum.',400,'invalid_status');
    $pdo->beginTransaction();
    try {
        $q=$pdo->prepare("UPDATE student_profiles SET review_status=?,reviewed_by=?,reviewed_at=UTC_TIMESTAMP(),revision=revision+1
            WHERE user_id=? AND revision=? AND review_status='pending'");
        $q->execute([$status,$u['id'],$id,$revision]);
        if ($q->rowCount()!==1) {
            $pdo->rollBack();hataYanit('Profil değişti veya inceleme tamamlandı.',409,'stale_review');
        }
        ubNotify($pdo,$id,'academic_profile_'.$status,['status'=>$status]);
        $pdo->commit();
    } catch (Throwable $e) { if($pdo->inTransaction())$pdo->rollBack();throw $e; }
    basariYanit(ubAcademicProfile($pdo,$id),'İnceleme kaydedildi.');

case 'eligibility':
    ubRequireRole($pdo,$u,'admin');
    if ($method==='GET') {
        $q=$pdo->query('SELECT b.id AS department_id,b.ad AS department_name,f.ad AS faculty_name,un.ad AS university_name,
            COALESCE(e.enabled,0) AS enabled FROM bolumler b JOIN fakulteler f ON f.id=b.fakulte_id
            JOIN universiteler un ON un.id=f.universite_id LEFT JOIN mentorship_eligibility e ON e.department_id=b.id
            ORDER BY un.ad,f.ad,b.ad');
        basariYanit($q->fetchAll());
    }
    ubMethod('PUT');
    $data=istekVerisiAl(); $id=ubId($data['department_id'] ?? null);$enabled=ubBool($data['enabled'] ?? null);
    ubDepartment($pdo,$id);
    $pdo->prepare('INSERT INTO mentorship_eligibility(department_id,enabled,updated_by) VALUES(?,?,?)
        ON DUPLICATE KEY UPDATE enabled=VALUES(enabled),updated_by=VALUES(updated_by)')
        ->execute([$id,$enabled,$u['id']]);
    basariYanit(['department_id'=>$id,'enabled'=>$enabled],'Uygunluk güncellendi.');

case 'mentor':
    // Self-service identity only: no client-supplied verification or role is ever accepted.
    if ($method==='GET') {
        $q=$pdo->prepare('SELECT m.*,e.experience FROM mentor_profiles m LEFT JOIN mentor_experience e ON e.mentor_user_id=m.user_id WHERE m.user_id=?');$q->execute([$u['id']]);
        basariYanit($q->fetch() ?: null);
    }
    ubMethod('PUT');$data=istekVerisiAl();
    $alumni=ubBool($data['alumni'] ?? false);$professional=ubBool($data['professional'] ?? false);
    if (!$alumni && !$professional) hataYanit('Mentor türü seçin.',400,'invalid_mentor_type');
    $dept=null;$grad=null;
    if ($alumni) {
        $dept=ubId($data['alumni_department_id'] ?? null);ubDepartment($pdo,$dept);
        $grad=ubId($data['graduation_year'] ?? null);
        if ($grad<1900 || $grad>(int)gmdate('Y')) hataYanit('Geçersiz mezuniyet yılı.',400,'invalid_year');
    }
    $title=ubText($data,'professional_title',150,(bool)$professional);
    $employer=ubText($data,'employer',150,false);
    $industry=ubText($data,'industry',100,(bool)$professional);
    $expertise=ubText($data,'expertise',2000);
    $languages=ubText($data,'languages',250);
    $interests=ubText($data,'interests',2000,false);
    $availability=ubText($data,'availability',250);
    $experience=ubText($data,'experience',3000,false);
    $pdo->beginTransaction();
    try {
        $pdo->prepare('SELECT id FROM kullanicilar WHERE id=? FOR UPDATE')->execute([$u['id']]);
        $q=$pdo->prepare('SELECT verification_status FROM mentor_profiles WHERE user_id=? FOR UPDATE');
        $q->execute([$u['id']]);$old=$q->fetch();
        if ($old && $old['verification_status']==='approved') {
            $pdo->rollBack();hataYanit('Onaylı profil değişiklikleri yeniden inceleme gerektirir.',409,'review_required');
        }
        $pdo->prepare("INSERT INTO mentor_profiles(user_id,alumni,professional,alumni_department_id,graduation_year,
            professional_title,employer,industry,expertise,languages,interests,availability)
            VALUES(?,?,?,?,?,?,?,?,?,?,?,?)
            ON DUPLICATE KEY UPDATE alumni=VALUES(alumni),professional=VALUES(professional),
            alumni_department_id=VALUES(alumni_department_id),graduation_year=VALUES(graduation_year),
            professional_title=VALUES(professional_title),employer=VALUES(employer),industry=VALUES(industry),
            expertise=VALUES(expertise),languages=VALUES(languages),interests=VALUES(interests),availability=VALUES(availability),
            verification_status='pending'")
            ->execute([$u['id'],$alumni,$professional,$dept,$grad,$title,$employer,$industry,$expertise,$languages,$interests,$availability]);
        if ($experience!==null) $pdo->prepare('INSERT INTO mentor_experience(mentor_user_id,experience) VALUES(?,?) ON DUPLICATE KEY UPDATE experience=VALUES(experience)')->execute([$u['id'],$experience]);
        $pdo->prepare("UPDATE mentor_verifications SET status='rejected',reviewed_at=UTC_TIMESTAMP() WHERE mentor_user_id=? AND status='pending'")->execute([$u['id']]);
        $q=$pdo->prepare('SELECT m.*,e.experience FROM mentor_profiles m LEFT JOIN mentor_experience e ON e.mentor_user_id=m.user_id WHERE m.user_id=?');$q->execute([$u['id']]);$row=$q->fetch();
        $pdo->commit();
    } catch (Throwable $e) { if($pdo->inTransaction())$pdo->rollBack();throw $e; }
    basariYanit($row,'Mentor profili kaydedildi. Mentor panelinden doğrulama isteyin.');

default: hataYanit('Geçersiz işlem.',404,'not_found');
}
