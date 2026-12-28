<?php
require_once __DIR__.'/core.php';

function peerStudent(PDO $pdo): array {
    $u=kullaniciDogrula();ubRequireRole($pdo,$u,'student');
    if(in_array($_SERVER['REQUEST_METHOD']??'GET',['POST','PUT','DELETE'],true)){
        $key=hash('sha256','peer_write|'.$u['id']);$window=intdiv(time(),900)*900;
        peerExec($pdo,'INSERT INTO auth_rate_limits(scope_key,window_start,attempts) VALUES(?,?,1) ON DUPLICATE KEY UPDATE attempts=attempts+1',[$key,$window]);
        $r=peerOne($pdo,'SELECT attempts FROM auth_rate_limits WHERE scope_key=? AND window_start=?',[$key,$window]);
        if((int)$r['attempts']>80){header('Retry-After: '.($window+900-time()));hataYanit('Çok fazla istek.',429,'rate_limited');}
    }
    return $u;
}

function peerQuery(PDO $pdo,string $sql,array $params=[]): array {
    $q=$pdo->prepare($sql);$q->execute($params);return $q->fetchAll();
}
function peerOne(PDO $pdo,string $sql,array $params=[]): ?array {
    $q=$pdo->prepare($sql);$q->execute($params);return $q->fetch() ?: null;
}
function peerExec(PDO $pdo,string $sql,array $params=[]): int {
    $q=$pdo->prepare($sql);$q->execute($params);return $q->rowCount();
}
function peerPage(PDO $pdo,string $sql,array $params=[],int $size=20): array {
    $page=sayfaAl();$q=$pdo->prepare($sql.' LIMIT ? OFFSET ?');
    foreach(array_values($params) as $i=>$p) $q->bindValue($i+1,$p,is_int($p)?PDO::PARAM_INT:PDO::PARAM_STR);
    $q->bindValue(count($params)+1,$size+1,PDO::PARAM_INT);$q->bindValue(count($params)+2,($page-1)*$size,PDO::PARAM_INT);
    $q->execute();$rows=$q->fetchAll();$more=count($rows)>$size;
    if($more)array_pop($rows);
    return ['items'=>$rows,'page'=>$page,'has_more'=>$more];
}
function peerCourse(PDO $pdo,int $id,bool $lock=false): array {
    $row=peerOne($pdo,"SELECT k.id,k.ders_adi,k.ders_kodu,k.durum,k.bolum_id,k.fakulte_id,k.universite_id,k.ekleyen_id
        FROM kurslar k WHERE k.id=? AND k.durum='onaylandi'".($lock?' FOR UPDATE':''),[$id]);
    if(!$row)hataYanit('Kurs bulunamadı.',404,'not_found');return $row;
}
function peerOffering(PDO $pdo,int $id): array {
    $row=peerOne($pdo,"SELECT o.*,i.name AS instructor_name FROM course_offerings o
        JOIN kurslar k ON k.id=o.course_id AND k.durum='onaylandi' JOIN instructors i ON i.id=o.instructor_id WHERE o.id=?",[$id]);
    if(!$row)hataYanit('Ders dönemi bulunamadı.',404,'not_found');return $row;
}
function peerCanAnswer(PDO $pdo,int $user,int $course): bool {
    return (bool)peerOne($pdo,"SELECT e.id FROM course_experiences e JOIN course_offerings o ON o.id=e.offering_id
        WHERE e.author_id=? AND o.course_id=? AND e.status='approved' LIMIT 1",[$user,$course]);
}
function peerEnum(mixed $v,array $allowed,string $field): string {
    if(!is_string($v) || !in_array($v,$allowed,true))hataYanit("Geçersiz alan: $field",400,'invalid_field');
    return $v;
}
function peerNumber(mixed $v,int $min,int $max,string $field): int {
    $n=guvenliInt($v);if($n<$min||$n>$max||(!is_int($v)&&!is_string($v)))hataYanit("Geçersiz alan: $field",400,'invalid_field');
    if($min===0 && !preg_match('/^[0-9]+$/D',(string)$v))hataYanit("Geçersiz alan: $field",400,'invalid_field');
    return $n;
}
function peerConflict(PDOException $e): never {
    if((int)($e->errorInfo[1]??0)===1062)hataYanit('Bu kayıt zaten mevcut.',409,'duplicate');
    throw $e;
}
function peerInsert(PDO $pdo,string $sql,array $values): int {
    try{peerExec($pdo,$sql,$values);return (int)$pdo->lastInsertId();}catch(PDOException $e){peerConflict($e);}
}
function peerOwn(PDO $pdo,string $table,int $id,int $user): array {
    // $table is selected only from a hardcoded allowlist, never caller input.
    if(!in_array($table,['course_experiences','course_questions','course_answers','community_posts','post_comments'],true))throw new LogicException('Invalid table');
    $row=peerOne($pdo,"SELECT * FROM $table WHERE id=? AND author_id=?",[$id,$user]);
    if(!$row)hataYanit('Kayıt bulunamadı.',404,'not_found');
    if($row['status']==='hidden')hataYanit('Gizlenen içerik düzenlenemez.',409,'hidden_content');
    return $row;
}
function peerUpdateOwn(PDO $pdo,string $table,int $id,int $user,int $revision,array $fields): void {
    // Called only with field and table names fixed in application source.
    $sets=[];$args=[];foreach($fields as $column=>$value){$sets[]="$column=?";$args[]=$value;}
    $sets[]="status='pending'";$sets[]='revision=revision+1';
    array_push($args,$id,$user,$revision);
    if(peerExec($pdo,"UPDATE $table SET ".implode(',',$sets)." WHERE id=? AND author_id=? AND revision=? AND status<>'hidden'",$args)!==1)
        hataYanit('Kayıt değişti. Yeniden yükleyin.',409,'stale_content');
}
function peerResourceKind(string $kind): string {return $kind==='video'?'Media':'Article';}
function peerResourceMetadata(PDO $pdo,int $id,string $kind,string $title): void {
    peerExec($pdo,'INSERT INTO peer_resource_details(resource_id,kind,title) VALUES(?,?,?)',[$id,$kind,$title]);
}
function peerVisibleQuestion(PDO $pdo,int $id): array {
    $r=peerOne($pdo,"SELECT q.id,q.course_id,q.author_id FROM course_questions q JOIN kurslar k ON k.id=q.course_id
        WHERE q.id=? AND q.status='approved' AND k.durum='onaylandi'",[$id]);
    if(!$r)hataYanit('Soru bulunamadı.',404,'not_found');return $r;
}
function peerVisiblePost(PDO $pdo,int $id): array {
    $r=peerOne($pdo,"SELECT id,author_id FROM community_posts WHERE id=? AND status='approved'",[$id]);
    if(!$r)hataYanit('Gönderi bulunamadı.',404,'not_found');return $r;
}
function peerTarget(string $type): array {
    // Every SQL identifier is chosen from this static map.
    return match($type) {
        'experience'=>['course_experiences','id','author_id','general_experience'],
        'resource'=>['peer_resource_details','resource_id',null,'title'],
        'description'=>['peer_description_reviews','description_id',null,'description'],
        'question'=>['course_questions','id','author_id','title'],
        'answer'=>['course_answers','id','author_id','body'],
        'post'=>['community_posts','id','author_id','title'],
        'comment'=>['post_comments','id','author_id','body'],
        default=>hataYanit('Geçersiz içerik türü.',400,'invalid_type')
    };
}
function peerVisibleTarget(PDO $pdo,string $type,int $id): ?array {
    $sql=match($type){
        'experience'=>"SELECT e.id FROM course_experiences e JOIN course_offerings o ON o.id=e.offering_id JOIN kurslar k ON k.id=o.course_id WHERE e.id=? AND e.status='approved' AND k.durum='onaylandi'",
        'resource'=>"SELECT r.id FROM kaynaklar r JOIN kurslar k ON k.id=r.kurs_id LEFT JOIN peer_resource_details d ON d.resource_id=r.id WHERE r.id=? AND k.durum='onaylandi' AND COALESCE(d.status,'approved')='approved'",
        'description'=>"SELECT da.id FROM ders_aciklamalari da JOIN kurslar k ON k.id=da.kurs_id LEFT JOIN peer_description_reviews d ON d.description_id=da.id WHERE da.id=? AND k.durum='onaylandi' AND COALESCE(d.status,'approved')='approved'",
        'question'=>"SELECT q.id FROM course_questions q JOIN kurslar k ON k.id=q.course_id WHERE q.id=? AND q.status='approved' AND k.durum='onaylandi'",
        'answer'=>"SELECT a.id FROM course_answers a JOIN course_questions q ON q.id=a.question_id JOIN kurslar k ON k.id=q.course_id WHERE a.id=? AND a.status='approved' AND q.status='approved' AND k.durum='onaylandi'",
        'post'=>"SELECT id FROM community_posts WHERE id=? AND status='approved'",
        'comment'=>"SELECT c.id FROM post_comments c JOIN community_posts p ON p.id=c.post_id WHERE c.id=? AND c.status='approved' AND p.status='approved'",
        default=>hataYanit('Geçersiz içerik türü.',400,'invalid_type')
    };
    return peerOne($pdo,$sql,[$id]);
}
function peerEnsureResourceMeta(PDO $pdo,int $id): void {
    // Materialize metadata for an old resource only when moderating it. Do not relabel legacy data.
    peerExec($pdo,"INSERT IGNORE INTO peer_resource_details(resource_id,kind,title,status)
        SELECT r.id,IF(r.tur='Media','video','article'),LEFT(COALESCE(NULLIF(r.aciklama,''),r.link),200),'approved' FROM kaynaklar r WHERE r.id=?",[$id]);
}
function peerToggle(PDO $pdo,string $kind,int $id,int $user): array {
    [$table,$key,$parent,$pk]=match($kind){
        'answer'=>['course_answer_votes','answer_id','course_answers','id'],
        'post'=>['post_reactions','post_id','community_posts','id'],
        default=>throw new LogicException('Invalid vote')
    };
    $pdo->beginTransaction();
    try{
        $entry=peerOne($pdo,"SELECT $pk FROM $parent WHERE $pk=? FOR UPDATE",[$id]);
        if(!$entry||!peerVisibleTarget($pdo,$kind,$id)){$pdo->rollBack();hataYanit('İçerik bulunamadı.',404,'not_found');}
        $deleted=peerExec($pdo,"DELETE FROM $table WHERE $key=? AND user_id=?",[$id,$user]);
        if(!$deleted)peerExec($pdo,"INSERT INTO $table($key,user_id) VALUES(?,?)",[$id,$user]);
        $count=peerOne($pdo,"SELECT COUNT(*) AS n FROM $table WHERE $key=?",[$id]);
        $pdo->commit();return ['active'=>!$deleted,'count'=>(int)$count['n']];
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

function mb_substr_safe(string $text,int $length): string {
    if(function_exists('mb_substr'))return mb_substr($text,0,$length,'UTF-8');
    preg_match('/^.{0,'.max(0,$length).'}/us',$text,$m);return $m[0]??'';
}

// All callers hold a transaction. Serialize writes even when the course has no links yet.
function peerCheckLink(PDO $pdo,int $course,string $url,int $except=0): void {
    if (!peerOne($pdo,'SELECT id FROM kurslar WHERE id=? FOR UPDATE',[$course])) {
        $pdo->rollBack(); hataYanit('Kurs bulunamadı.',404,'not_found');
    }
    if (peerOne($pdo,'SELECT id FROM kaynaklar WHERE kurs_id=? AND BINARY link=BINARY ? AND id<>? LIMIT 1 FOR UPDATE',[$course,$url,$except])) {
        $pdo->rollBack(); hataYanit('Bu bağlantı derse zaten eklenmiş.',409,'duplicate_link');
    }
}
