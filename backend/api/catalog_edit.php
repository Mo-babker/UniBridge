<?php
require_once __DIR__.'/../services/peer.php';
baslikAyarla();
adminKontrol();
ubMethod('PUT');
$db=baglan();
$d=istekVerisiAl();
$tables=['university'=>'universiteler','faculty'=>'fakulteler','department'=>'bolumler','instructor'=>'instructors'];
$type=peerEnum($d['type']??null,array_keys($tables),'type');
$table=$tables[$type];
$id=ubId($d['id']??null);
$name=ubText($d,'name',200);
$db->beginTransaction();
if(!peerOne($db,"SELECT id FROM $table WHERE id=? FOR UPDATE",[$id]))hataYanit('Kayıt bulunamadı.',404);
if($type==='department'){
    $years=peerNumber($d['years']??null,2,6,'years');
    if(peerOne($db,'SELECT 1 FROM student_profiles WHERE department_id=? AND academic_year>? LIMIT 1',[$id,$years])||
       peerOne($db,'SELECT 1 FROM kurslar k LEFT JOIN course_levels l ON k.id=l.course_id WHERE k.bolum_id=? AND COALESCE(l.academic_level,k.sinif)>? LIMIT 1',[$id,$years]))
        hataYanit('Mevcut ders veya öğrenci sınıfı bu süreyi aşıyor.',409);
    peerExec($db,'INSERT INTO program_durations VALUES(?,?) ON DUPLICATE KEY UPDATE years_count=VALUES(years_count)',[$id,$years]);
}
if($type==='university')peerExec($db,'UPDATE universiteler SET ad=?,sehir=? WHERE id=?',[$name,ubText($d,'city',100),$id]);
elseif($type==='instructor')peerExec($db,'UPDATE instructors SET name=? WHERE id=?',[$name,$id]);
else peerExec($db,"UPDATE $table SET ad=? WHERE id=?",[$name,$id]);
$db->commit();
basariYanit();
