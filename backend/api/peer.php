<?php
require_once __DIR__.'/../services/peer.php';
baslikAyarla();
$pdo=baglan();$action=$_GET['islem']??'search';$method=$_SERVER['REQUEST_METHOD'];
$actor=istegeBagliKullanici();$uid=(int)($actor['id']??0);

switch($action){
case 'search':
    ubMethod('GET');
    $sql="SELECT k.id,k.ders_adi AS name,k.ders_kodu AS code,COALESCE(l.academic_level,k.sinif) AS academic_level,k.tur AS classification,
        u.id AS university_id,f.id AS faculty_id,b.id AS department_id,u.ad AS university_name,f.ad AS faculty_name,b.ad AS department_name,k.ders_aciklamasi AS description,
        (SELECT COUNT(*) FROM course_experiences e JOIN course_offerings o ON o.id=e.offering_id WHERE o.course_id=k.id AND e.status='approved') AS experience_count,
        (SELECT COUNT(*) FROM kaynaklar r LEFT JOIN peer_resource_details d ON d.resource_id=r.id WHERE r.kurs_id=k.id AND COALESCE(d.status,'approved')='approved') AS resource_count
        FROM kurslar k JOIN bolumler b ON b.id=k.bolum_id JOIN fakulteler f ON f.id=b.fakulte_id JOIN universiteler u ON u.id=f.universite_id
        LEFT JOIN course_levels l ON l.course_id=k.id WHERE k.durum='onaylandi'";
    $args=[];
    foreach(['university_id'=>'u.id','faculty_id'=>'f.id','department_id'=>'b.id'] as $param=>$column){
        if(isset($_GET[$param])&&$_GET[$param]!==''){$sql.=" AND $column=?";$args[]=ubId($_GET[$param]);}
    }
    if(isset($_GET['level'])&&$_GET['level']!==''){$sql.=' AND COALESCE(l.academic_level,k.sinif)=?';$args[]=peerNumber($_GET['level'],1,6,'level');}
    $term=[];$termArgs=[];
    if(isset($_GET['instructor'])&&$_GET['instructor']!==''){$term[]='i.name LIKE ?';$termArgs[]='%'.ubText($_GET,'instructor',200).'%';}
    if(isset($_GET['academic_year'])&&$_GET['academic_year']!==''){$term[]='o.academic_year=?';$termArgs[]=peerNumber($_GET['academic_year'],1900,2100,'academic_year');}
    if(isset($_GET['semester'])&&$_GET['semester']!==''){$term[]='o.semester=?';$termArgs[]=peerEnum($_GET['semester'],['fall','spring','summer'],'semester');}
    if($term){$sql.=' AND EXISTS (SELECT 1 FROM course_offerings o JOIN instructors i ON i.id=o.instructor_id WHERE o.course_id=k.id AND '.implode(' AND ',$term).')';array_push($args,...$termArgs);}
    if(isset($_GET['q'])&&trim((string)$_GET['q'])!==''){
        $like='%'.ubText($_GET,'q',150).'%';
        $sql.=" AND (k.ders_adi LIKE ? OR
            (CASE k.ders_adi WHEN 'Mythology' THEN 'Mitoloji' WHEN 'Data Structures' THEN 'Veri Yapıları' END) LIKE ?
            OR k.ders_kodu LIKE ? OR k.ders_aciklamasi LIKE ?
            OR EXISTS(SELECT 1 FROM course_offerings o JOIN instructors i ON i.id=o.instructor_id WHERE o.course_id=k.id AND i.name LIKE ?)
            OR EXISTS(SELECT 1 FROM course_experiences e JOIN course_offerings o ON o.id=e.offering_id WHERE o.course_id=k.id AND e.status='approved' AND (e.general_experience LIKE ? OR e.advice LIKE ? OR e.exam_experience LIKE ? OR e.recommended_resources LIKE ? OR e.topics LIKE ?))
            OR EXISTS(SELECT 1 FROM kaynaklar r LEFT JOIN peer_resource_details d ON d.resource_id=r.id WHERE r.kurs_id=k.id AND COALESCE(d.status,'approved')='approved' AND (d.title LIKE ? OR r.aciklama LIKE ?))
            OR EXISTS(SELECT 1 FROM course_questions q LEFT JOIN course_answers a ON a.question_id=q.id AND a.status='approved' WHERE q.course_id=k.id AND q.status='approved' AND (q.title LIKE ? OR q.body LIKE ? OR a.body LIKE ?)))";
        array_push($args,...array_fill(0,15,$like));
    }
    basariYanit(peerPage($pdo,$sql.' ORDER BY k.ders_adi,k.id',$args));

case 'course':
    ubMethod('GET');$id=ubId($_GET['id']??null);peerCourse($pdo,$id);
    $data=peerOne($pdo,"SELECT k.id,k.ders_adi AS name,k.ders_kodu AS code,k.ders_aciklamasi AS description,k.tur AS classification,
        COALESCE(l.academic_level,k.sinif) AS academic_level,u.ad AS university_name,f.ad AS faculty_name,b.ad AS department_name,
        (SELECT COUNT(*) FROM course_experiences e JOIN course_offerings o ON o.id=e.offering_id WHERE o.course_id=k.id AND e.status='approved') AS experience_count,
        (SELECT COUNT(DISTINCT e.author_id) FROM course_experiences e JOIN course_offerings o ON o.id=e.offering_id WHERE o.course_id=k.id AND e.status='approved') AS contributor_count,
        (SELECT COUNT(*) FROM kaynaklar r LEFT JOIN peer_resource_details d ON d.resource_id=r.id WHERE r.kurs_id=k.id AND COALESCE(d.status,'approved')='approved') AS resource_count,
        (SELECT COUNT(*) FROM course_questions q WHERE q.course_id=k.id AND q.status='approved') AS question_count
        FROM kurslar k JOIN bolumler b ON b.id=k.bolum_id JOIN fakulteler f ON f.id=b.fakulte_id JOIN universiteler u ON u.id=f.universite_id LEFT JOIN course_levels l ON l.course_id=k.id WHERE k.id=?",[$id]);
    $data['offerings']=peerQuery($pdo,"SELECT o.id,o.academic_year,o.semester,i.name AS instructor_name,
        (SELECT COUNT(*) FROM course_experiences e WHERE e.offering_id=o.id AND e.status='approved') AS experience_count
        FROM course_offerings o JOIN instructors i ON i.id=o.instructor_id WHERE o.course_id=? ORDER BY o.academic_year DESC,FIELD(o.semester,'summer','spring','fall'),i.name",[$id]);
    $data['can_answer']=$uid>0 && peerCanAnswer($pdo,$uid,$id);
    basariYanit($data);

case 'experiences':
    ubMethod('GET');$id=ubId($_GET['course_id']??null);peerCourse($pdo,$id);
    $args=[$id];$filter='';
    if(!empty($_GET['offering_id'])){$filter=' AND o.id=?';$args[]=ubId($_GET['offering_id']);}
    basariYanit(peerPage($pdo,"SELECT e.id,e.offering_id,e.difficulty,e.general_experience,e.exam_experience,e.recommended_resources,e.advice,e.topics,e.common_mistakes,e.preparation_hours,e.additional_comments,e.completion_verified,e.created_at,
        o.academic_year,o.semester,i.name AS instructor_name,k.ad_soyad AS author_name
        FROM course_experiences e JOIN course_offerings o ON o.id=e.offering_id JOIN instructors i ON i.id=o.instructor_id
        JOIN kullanicilar k ON k.id=e.author_id WHERE o.course_id=? AND e.status='approved'".$filter.' ORDER BY e.created_at DESC,e.id DESC',$args));

case 'experience':
    $u=peerStudent($pdo);$d=istekVerisiAl();if(!in_array($method,['POST','PUT'],true))hataYanit('Geçersiz yöntem.',405,'method_not_allowed');
    if(!isset($d['completed'])||ubBool($d['completed'])!==1)hataYanit('Dersi tamamladığınızı beyan edin.',400,'completion_required');
    $fields=['difficulty'=>peerNumber($d['difficulty']??null,1,5,'difficulty')];
    foreach(['general_experience','exam_experience','recommended_resources','advice'] as $key)$fields[$key]=ubText($d,$key,3500);
    foreach(['topics','common_mistakes','additional_comments'] as $key)$fields[$key]=ubText($d,$key,2000,false);
    $fields['preparation_hours']=isset($d['preparation_hours'])&&$d['preparation_hours']!==''?peerNumber($d['preparation_hours'],0,1000,'preparation_hours'):null;
    if($method==='POST'){
        $off=peerOffering($pdo,ubId($d['offering_id']??null));
        $id=peerInsert($pdo,'INSERT INTO course_experiences(offering_id,author_id,'.implode(',',array_keys($fields)).') VALUES('.implode(',',array_fill(0,count($fields)+2,'?')).')',array_merge([$off['id'],$u['id']],array_values($fields)));
        basariYanit(['id'=>$id,'status'=>'pending'],'Deneyim incelemeye gönderildi.',201);
    }
    $id=ubId($d['id']??null);$existing=peerOwn($pdo,'course_experiences',$id,$u['id']);peerOffering($pdo,(int)$existing['offering_id']);
    $fields['completion_verified']=0;$fields['verified_by']=null;
    peerUpdateOwn($pdo,'course_experiences',$id,$u['id'],ubId($d['revision']??null),$fields);basariYanit(['id'=>$id,'status'=>'pending']);

case 'resources':
    ubMethod('GET');$id=ubId($_GET['course_id']??null);peerCourse($pdo,$id);
    basariYanit(peerPage($pdo,"SELECT r.id,r.link,r.aciklama AS description,r.begeni AS likes,r.begenmeme AS dislikes,k.ad_soyad AS author_name,
        COALESCE(d.kind,IF(r.tur='Media','video','article')) AS kind,COALESCE(d.title,LEFT(COALESCE(NULLIF(r.aciklama,''),r.link),200)) AS title,
        (SELECT v.oy_turu FROM kaynak_oylari v WHERE v.kaynak_id=r.id AND v.oylayan_kimlik=?) AS my_vote
        FROM kaynaklar r LEFT JOIN peer_resource_details d ON d.resource_id=r.id LEFT JOIN kullanicilar k ON k.id=r.ekleyen_id
        WHERE r.kurs_id=? AND COALESCE(d.status,'approved')='approved' ORDER BY r.begeni DESC,r.id DESC",['user_'.$uid,$id]));

case 'resource':
    ubMethod('POST');$u=peerStudent($pdo);$d=istekVerisiAl();$course=ubId($d['course_id']??null);peerCourse($pdo,$course);
    $kind=peerEnum($d['kind']??null,['video','article','website','document','exercise','other'],'kind');
    $title=ubText($d,'title',200);$link=ubUrl($d,'url');$description=ubText($d,'description',3500);
    $pdo->beginTransaction();
    try{
        peerCheckLink($pdo,$course,$link);
        peerExec($pdo,'INSERT INTO kaynaklar(kurs_id,tur,link,aciklama,ekleyen_id) VALUES(?,?,?,?,?)',[$course,peerResourceKind($kind),$link,$description,$u['id']]);
        $id=(int)$pdo->lastInsertId();peerResourceMetadata($pdo,$id,$kind,$title);$pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    basariYanit(['id'=>$id,'status'=>'pending'],'Kaynak incelemeye gönderildi.',201);

case 'questions':
    ubMethod('GET');$id=ubId($_GET['course_id']??null);peerCourse($pdo,$id);
    basariYanit(peerPage($pdo,"SELECT q.id,q.title,q.body,q.created_at,u.ad_soyad AS author_name,
        (SELECT COUNT(*) FROM course_answers a WHERE a.question_id=q.id AND a.status='approved') AS answer_count
        FROM course_questions q JOIN kullanicilar u ON u.id=q.author_id WHERE q.course_id=? AND q.status='approved' ORDER BY q.created_at DESC,q.id DESC",[$id]));

case 'question':
    $u=peerStudent($pdo);$d=istekVerisiAl();$fields=['title'=>ubText($d,'title',180),'body'=>ubText($d,'body',5000)];
    if($method==='POST'){
        $id=ubId($d['course_id']??null);peerCourse($pdo,$id);
        $id=peerInsert($pdo,'INSERT INTO course_questions(course_id,author_id,title,body) VALUES(?,?,?,?)',[$id,$u['id'],$fields['title'],$fields['body']]);
        basariYanit(['id'=>$id,'status'=>'pending'],'Soru incelemeye gönderildi.',201);
    }
    ubMethod('PUT');$id=ubId($d['id']??null);$old=peerOwn($pdo,'course_questions',$id,$u['id']);peerCourse($pdo,(int)$old['course_id']);
    peerUpdateOwn($pdo,'course_questions',$id,$u['id'],ubId($d['revision']??null),$fields);basariYanit(['id'=>$id,'status'=>'pending']);

case 'answers':
    ubMethod('GET');$id=ubId($_GET['question_id']??null);peerVisibleQuestion($pdo,$id);
    basariYanit(peerPage($pdo,"SELECT a.id,a.body,a.created_at,u.ad_soyad AS author_name,
        (SELECT COUNT(*) FROM course_answer_votes v WHERE v.answer_id=a.id) AS helpful_count,
        EXISTS(SELECT 1 FROM course_answer_votes v WHERE v.answer_id=a.id AND v.user_id=?) AS my_vote
        FROM course_answers a JOIN kullanicilar u ON u.id=a.author_id WHERE a.question_id=? AND a.status='approved'
        ORDER BY helpful_count DESC,a.created_at,a.id",[$uid,$id]));

case 'answer':
    $u=peerStudent($pdo);$d=istekVerisiAl();$body=ubText($d,'body',5000);
    if($method==='POST'){
        $q=peerVisibleQuestion($pdo,ubId($d['question_id']??null));
        if(!peerCanAnswer($pdo,$u['id'],(int)$q['course_id']))hataYanit('Önce bu derste onaylı deneyim paylaşmalısınız.',403,'completion_required');
        $id=peerInsert($pdo,'INSERT INTO course_answers(question_id,author_id,body) VALUES(?,?,?)',[$q['id'],$u['id'],$body]);
        basariYanit(['id'=>$id,'status'=>'pending'],'Yanıt incelemeye gönderildi.',201);
    }
    ubMethod('PUT');$id=ubId($d['id']??null);$old=peerOwn($pdo,'course_answers',$id,$u['id']);$q=peerVisibleQuestion($pdo,(int)$old['question_id']);
    if(!peerCanAnswer($pdo,$u['id'],(int)$q['course_id']))hataYanit('Onaylı deneyim gerekli.',403,'completion_required');
    peerUpdateOwn($pdo,'course_answers',$id,$u['id'],ubId($d['revision']??null),['body'=>$body]);basariYanit(['id'=>$id,'status'=>'pending']);

case 'helpful':
    ubMethod('POST');$u=peerStudent($pdo);$d=istekVerisiAl();
    basariYanit(peerToggle($pdo,'answer',ubId($d['answer_id']??null),$u['id']));

case 'report':
    ubMethod('POST');$u=peerStudent($pdo);$d=istekVerisiAl();
    $type=peerEnum($d['target_type']??null,['experience','resource','description','question','answer','post','comment'],'target_type');
    $id=ubId($d['target_id']??null);if(!peerVisibleTarget($pdo,$type,$id))hataYanit('İçerik bulunamadı.',404,'not_found');
    $reason=peerEnum($d['reason']??null,['abuse','misinformation','broken_link','privacy','spam','other'],'reason');
    $report=peerInsert($pdo,'INSERT INTO content_reports(reporter_id,target_type,target_id,reason,details) VALUES(?,?,?,?,?)',[$u['id'],$type,$id,$reason,ubText($d,'details',1000,false)]);
    basariYanit(['id'=>$report],'Bildirim incelemeye gönderildi.',201);

case 'mine':
    ubMethod('GET');$u=peerStudent($pdo);$type=peerEnum($_GET['type']??'experience',['experience','resource','question','answer','post','comment'],'type');
    $query=match($type){
        'experience'=>"SELECT e.*,o.course_id,o.academic_year,o.semester,i.name AS instructor_name,k.ders_adi AS context FROM course_experiences e JOIN course_offerings o ON o.id=e.offering_id JOIN instructors i ON i.id=o.instructor_id JOIN kurslar k ON k.id=o.course_id WHERE e.author_id=? ORDER BY e.id DESC",
        'resource'=>"SELECT r.id,r.kurs_id AS course_id,r.link,r.aciklama AS description,k.ders_adi AS context,COALESCE(d.title,r.link) AS title,COALESCE(d.status,'approved') AS status,COALESCE(d.kind,IF(r.tur='Media','video','article')) AS kind FROM kaynaklar r JOIN kurslar k ON k.id=r.kurs_id LEFT JOIN peer_resource_details d ON d.resource_id=r.id WHERE r.ekleyen_id=? ORDER BY r.id DESC",
        'question'=>"SELECT q.*,k.ders_adi AS context FROM course_questions q JOIN kurslar k ON k.id=q.course_id WHERE q.author_id=? ORDER BY q.id DESC",
        'answer'=>"SELECT a.*,q.course_id,q.title AS context FROM course_answers a JOIN course_questions q ON q.id=a.question_id WHERE a.author_id=? ORDER BY a.id DESC",
        'post'=>"SELECT p.*,c.label_en AS context FROM community_posts p JOIN post_categories c ON c.id=p.category_id WHERE p.author_id=? ORDER BY p.id DESC",
        'comment'=>"SELECT c.*,p.title AS context FROM post_comments c JOIN community_posts p ON p.id=c.post_id WHERE c.author_id=? ORDER BY c.id DESC"
    };
    basariYanit(peerPage($pdo,$query,[$u['id']]));

default:hataYanit('Geçersiz işlem.',404,'not_found');
}
