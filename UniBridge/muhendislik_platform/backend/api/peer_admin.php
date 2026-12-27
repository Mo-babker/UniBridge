<?php
require_once __DIR__.'/../services/peer.php';
baslikAyarla();$admin=adminKontrol();$pdo=baglan();$action=$_GET['islem']??'queue';$method=$_SERVER['REQUEST_METHOD'];

function peerAdminTarget(PDO $pdo,string $type,int $id): ?array {
    [$table,$key]=peerTarget($type);
    if($type==='resource'){
        return peerOne($pdo,"SELECT r.id,r.ekleyen_id AS author_id,r.link,r.aciklama AS description,r.kurs_id AS course_id,
            COALESCE(d.title,r.link) AS title,COALESCE(d.kind,IF(r.tur='Media','video','article')) AS kind,
            COALESCE(d.status,'approved') AS status,COALESCE(d.revision,1) AS revision FROM kaynaklar r LEFT JOIN peer_resource_details d ON d.resource_id=r.id WHERE r.id=?",[$id]);
    }
    if($type==='description')return peerOne($pdo,"SELECT da.id,da.ogrenci_id AS author_id,da.aciklama AS description,da.kurs_id AS course_id,
        COALESCE(d.status,'approved') AS status,COALESCE(d.revision,1) AS revision FROM ders_aciklamalari da LEFT JOIN peer_description_reviews d ON d.description_id=da.id WHERE da.id=?",[$id]);
    return peerOne($pdo,"SELECT * FROM $table WHERE $key=?",[$id]);
}

function peerAdminParent(PDO $pdo,string $type,array $row): bool {
    return match($type){
        'experience'=>(bool)peerOne($pdo,"SELECT o.id FROM course_offerings o JOIN kurslar k ON k.id=o.course_id WHERE o.id=? AND k.durum='onaylandi' FOR UPDATE",[$row['offering_id']]),
        'resource','description'=>(bool)peerOne($pdo,"SELECT id FROM kurslar WHERE id=? AND durum='onaylandi' FOR UPDATE",[$row['course_id']]),
        'question'=>(bool)peerOne($pdo,"SELECT id FROM kurslar WHERE id=? AND durum='onaylandi' FOR UPDATE",[$row['course_id']]),
        'answer'=>(bool)peerOne($pdo,"SELECT q.id FROM course_questions q JOIN kurslar k ON k.id=q.course_id WHERE q.id=? AND q.status='approved' AND k.durum='onaylandi' FOR UPDATE",[$row['question_id']]),
        'post'=>true,
        'comment'=>(bool)peerOne($pdo,"SELECT id FROM community_posts WHERE id=? AND status='approved' FOR UPDATE",[$row['post_id']]),
        default=>false
    };
}

switch($action){
case 'instructors':
    if($method==='GET'){
        $id=ubId($_GET['university_id']??null);
        basariYanit(peerPage($pdo,'SELECT id,name,university_id FROM instructors WHERE university_id=? ORDER BY name,id',[$id],50));
    }
    ubMethod('POST');$d=istekVerisiAl();$id=ubId($d['university_id']??null);
    if(!peerOne($pdo,'SELECT id FROM universiteler WHERE id=?',[$id]))hataYanit('Üniversite bulunamadı.',404,'not_found');
    $name=ubText($d,'name',200);
    $new=peerInsert($pdo,'INSERT INTO instructors(university_id,name) VALUES(?,?)',[$id,$name]);
    basariYanit(['id'=>$new],'Öğretim elemanı kaydedildi.',201);

case 'offerings':
    if($method==='GET'){
        $id=ubId($_GET['course_id']??null);peerCourse($pdo,$id);
        basariYanit(peerPage($pdo,'SELECT o.*,i.name AS instructor_name FROM course_offerings o JOIN instructors i ON i.id=o.instructor_id WHERE o.course_id=? ORDER BY o.academic_year DESC,o.id DESC',[$id],50));
    }
    ubMethod('POST');$d=istekVerisiAl();$course=peerCourse($pdo,ubId($d['course_id']??null));
    $instructor=ubId($d['instructor_id']??null);
    $i=peerOne($pdo,'SELECT id,university_id FROM instructors WHERE id=?',[$instructor]);
    if(!$i || (int)$i['university_id']!==(int)$course['universite_id'])hataYanit('Öğretim elemanı üniversiteyle eşleşmiyor.',400,'invalid_hierarchy');
    $year=peerNumber($d['academic_year']??null,1900,(int)gmdate('Y')+1,'academic_year');
    $semester=peerEnum($d['semester']??null,['fall','spring','summer'],'semester');
    $id=peerInsert($pdo,'INSERT INTO course_offerings(course_id,instructor_id,academic_year,semester) VALUES(?,?,?,?)',[$course['id'],$instructor,$year,$semester]);
    basariYanit(['id'=>$id],'Ders dönemi oluşturuldu.',201);

case 'queue':
    ubMethod('GET');$type=peerEnum($_GET['type']??'experience',['experience','resource','description','question','answer','post','comment'],'type');
    $sql=match($type){
        'experience'=>"SELECT e.*,u.ad_soyad AS author_name,k.ders_adi AS context,o.academic_year,o.semester,i.name AS instructor_name FROM course_experiences e JOIN kullanicilar u ON u.id=e.author_id JOIN course_offerings o ON o.id=e.offering_id JOIN kurslar k ON k.id=o.course_id JOIN instructors i ON i.id=o.instructor_id WHERE e.status='pending' ORDER BY e.created_at,e.id",
        'resource'=>"SELECT r.id,d.title,d.kind,d.status,d.revision,r.link,r.aciklama AS description,r.ekleyen_id AS author_id,u.ad_soyad AS author_name,k.ders_adi AS context FROM peer_resource_details d JOIN kaynaklar r ON r.id=d.resource_id JOIN kurslar k ON k.id=r.kurs_id LEFT JOIN kullanicilar u ON u.id=r.ekleyen_id WHERE d.status='pending' ORDER BY d.created_at,r.id",
        'description'=>"SELECT da.id,da.ogrenci_id AS author_id,da.aciklama AS description,pr.status,pr.revision,u.ad_soyad AS author_name,k.ders_adi AS context FROM peer_description_reviews pr JOIN ders_aciklamalari da ON da.id=pr.description_id JOIN kurslar k ON k.id=da.kurs_id JOIN kullanicilar u ON u.id=da.ogrenci_id WHERE pr.status='pending' ORDER BY pr.created_at,da.id",
        'question'=>"SELECT q.*,u.ad_soyad AS author_name,k.ders_adi AS context FROM course_questions q JOIN kullanicilar u ON u.id=q.author_id JOIN kurslar k ON k.id=q.course_id WHERE q.status='pending' ORDER BY q.created_at,q.id",
        'answer'=>"SELECT a.*,u.ad_soyad AS author_name,q.title AS context FROM course_answers a JOIN kullanicilar u ON u.id=a.author_id JOIN course_questions q ON q.id=a.question_id WHERE a.status='pending' ORDER BY a.created_at,a.id",
        'post'=>"SELECT p.*,u.ad_soyad AS author_name,c.label_en AS context FROM community_posts p JOIN kullanicilar u ON u.id=p.author_id JOIN post_categories c ON c.id=p.category_id WHERE p.status='pending' ORDER BY p.created_at,p.id",
        'comment'=>"SELECT c.*,u.ad_soyad AS author_name,p.title AS context FROM post_comments c JOIN kullanicilar u ON u.id=c.author_id JOIN community_posts p ON p.id=c.post_id WHERE c.status='pending' ORDER BY c.created_at,c.id",
    };
    basariYanit(peerPage($pdo,$sql,[],20));

case 'review':
    ubMethod('PUT');$d=istekVerisiAl();$type=peerEnum($d['type']??null,['experience','resource','description','question','answer','post','comment'],'type');
    $id=ubId($d['id']??null);$revision=ubId($d['revision']??null);
    $status=peerEnum($d['status']??null,['approved','rejected'],'status');
    $verified=$status==='approved' && $type==='experience' ? ubBool($d['completion_verified']??false) : 0;
    [$table,$key]=peerTarget($type);
    $pdo->beginTransaction();
    try{
        $locked=peerOne($pdo,"SELECT $key,status,revision FROM $table WHERE $key=? FOR UPDATE",[$id]);
        if(!$locked||$locked['status']!=='pending'||(int)$locked['revision']!==$revision){
            $pdo->rollBack();hataYanit('İçerik değişti veya incelendi.',409,'stale_content');
        }
        $row=peerAdminTarget($pdo,$type,$id);
        if($status==='approved'&&!peerAdminParent($pdo,$type,$row)){
            $pdo->rollBack();hataYanit('Önce bağlı içerik onaylanmalıdır.',409,'parent_not_approved');
        }
        if($type==='answer'&&$status==='approved'){
            $question=peerOne($pdo,'SELECT course_id FROM course_questions WHERE id=?',[$row['question_id']]);
            if(!peerCanAnswer($pdo,(int)$row['author_id'],(int)$question['course_id'])){
                $pdo->rollBack();hataYanit('Yanıtlayan öğrencinin onaylı deneyimi yok.',409,'completion_required');
            }
        }
        $extra=$type==='experience'?',completion_verified=?,verified_by=?':'';
        $args=[$status];if($type==='experience')array_push($args,$verified,$verified?$admin['id']:null);
        $args[]=$id;
        peerExec($pdo,"UPDATE $table SET status=?,revision=revision+1$extra WHERE $key=?",$args);
        if(!empty($row['author_id']))ubNotify($pdo,(int)$row['author_id'],'peer_content_'.$status,['type'=>$type,'id'=>$id]);
        if($status==='approved'&&in_array($type,['answer','comment'],true)){
            $target=$type==='answer'?peerOne($pdo,'SELECT author_id,course_id FROM course_questions WHERE id=?',[$row['question_id']]):peerOne($pdo,'SELECT author_id FROM community_posts WHERE id=?',[$row['post_id']]);
            if($target&&(int)$target['author_id']!==(int)$row['author_id'])ubNotify($pdo,(int)$target['author_id'],$type==='answer'?'peer_question_answered':'peer_post_commented', $type==='answer'?['id'=>$id,'course_id'=>(int)$target['course_id']]:['id'=>$id,'post_id'=>(int)$row['post_id']]);
        }
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    basariYanit(['id'=>$id,'status'=>$status],'İnceleme kaydedildi.');

case 'reports':
    ubMethod('GET');
    $page=peerPage($pdo,"SELECT r.*,u.ad_soyad AS reporter_name FROM content_reports r JOIN kullanicilar u ON u.id=r.reporter_id WHERE r.status='pending' ORDER BY r.created_at,r.id",[],20);
    foreach($page['items'] as &$item)$item['target']=peerAdminTarget($pdo,$item['target_type'],(int)$item['target_id']);
    unset($item);basariYanit($page);

case 'report_review':
    ubMethod('PUT');$d=istekVerisiAl();$id=ubId($d['id']??null);
    $decision=peerEnum($d['decision']??null,['dismiss','hide'],'decision');
    $pdo->beginTransaction();
    try{
        $r=peerOne($pdo,"SELECT * FROM content_reports WHERE id=? AND status='pending' FOR UPDATE",[$id]);
        if(!$r){$pdo->rollBack();hataYanit('Bildirim değişti.',409,'stale_report');}
        $type=$r['target_type'];$target=(int)$r['target_id'];
        $row=peerAdminTarget($pdo,$type,$target);
        if($decision==='hide'&&$row){
            if($type==='resource')peerEnsureResourceMeta($pdo,$target);
            if($type==='description')peerExec($pdo,"INSERT IGNORE INTO peer_description_reviews(description_id,status) SELECT id,'approved' FROM ders_aciklamalari WHERE id=?",[$target]);
            [$table,$key]=peerTarget($type);
            peerExec($pdo,"UPDATE $table SET status='hidden',revision=revision+1 WHERE $key=?",[$target]);
            if(!empty($row['author_id']))ubNotify($pdo,(int)$row['author_id'],'peer_content_hidden',['type'=>$type,'id'=>$target]);
        }
        peerExec($pdo,'UPDATE content_reports SET status=?,reviewed_by=?,reviewed_at=UTC_TIMESTAMP() WHERE id=?',[$decision==='hide'?'actioned':'dismissed',$admin['id'],$id]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    basariYanit(null,'Bildirim incelendi.');

default:hataYanit('Geçersiz işlem.',404,'not_found');
}
