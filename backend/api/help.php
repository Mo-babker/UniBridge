<?php
declare(strict_types=1);
require_once __DIR__.'/../services/core.php';
baslikAyarla();
$p=baglan();
$action=$_GET['action']??'list';
function helpQuery(string $sql,array $args=[]): PDOStatement {
    global $p;
    $q=$p->prepare($sql);
    $q->execute($args);
    return $q;
}
if ($action==='list') {
    ubMethod('GET');
    $user=istegeBagliKullanici();
    $admin=($user['rol']??'')==='admin';
    $stats=$admin?',(SELECT COUNT(*) FROM help_votes v WHERE v.article_id=a.id AND useful=1) positives,
        (SELECT COUNT(*) FROM help_votes v WHERE v.article_id=a.id AND useful=0) negatives':'';
    $articles=helpQuery("SELECT a.id,category,q_tr,q_en,a_tr,a_en,link,
        (SELECT useful FROM help_votes WHERE article_id=a.id AND user_id=?) vote $stats
        FROM help_articles a ORDER BY a.id",[$user['id']??0])->fetchAll();
    $tickets=[];
    if ($user) {
        $sql='SELECT q.id,q.category,q.question,q.answer,q.created_at,a.id AS published
              FROM help_questions q LEFT JOIN help_articles a ON a.source_id=q.id';
        $tickets=helpQuery($sql.($admin?'':' WHERE q.author_id=?').' ORDER BY q.answered_at IS NULL DESC,q.id DESC',
            $admin?[]:[$user['id']])->fetchAll();
    }
    basariYanit(['items'=>$articles,'questions'=>$tickets,'admin'=>$admin,'signed'=>!!$user]);
}
ubMethod('POST');
$user=in_array($action,['reply','publish','withdraw'],true)?adminKontrol():kullaniciDogrula();
$uid=$user['id'];
$d=istekVerisiAl();
if ($action==='ask') {
    $topic=ubText($d,'category',20);
    if(!in_array($topic,['campus','academic','voice','peer','mentor'],true))hataYanit('Geçersiz kategori.');
    $text=ubText($d,'question',1200);
    ubRateLimit($p,'help_ask',(string)$uid);
    $p->beginTransaction();
    helpQuery('INSERT INTO help_questions(author_id,category,question) VALUES(?,?,?)',[$uid,$topic,$text]);
    $id=(int)$p->lastInsertId();
    foreach(helpQuery("SELECT id FROM kullanicilar WHERE rol='admin'")->fetchAll() as $a)
        ubNotify($p,(int)$a['id'],'help_asked',['id'=>$id]);
    $p->commit();
    basariYanit(['id'=>$id]);
}
$id=ubId($d['id']??null);
if ($action==='vote') {
    $vote=ubBool($d['useful']??null);
    if(!helpQuery('SELECT id FROM help_articles WHERE id=?',[$id])->fetchColumn())hataYanit('Bulunamadı.',404);
    helpQuery('INSERT INTO help_votes(article_id,user_id,useful) VALUES(?,?,?) ON DUPLICATE KEY UPDATE useful=VALUES(useful)',[$id,$uid,$vote]);
    basariYanit();
}
if($action==='reply'){
    $answer=ubText($d,'answer',3000);
    $p->beginTransaction();
    if(!helpQuery('UPDATE help_questions SET answer=?,answered_by=?,answered_at=UTC_TIMESTAMP() WHERE id=? AND answer IS NULL',[$answer,$uid,$id])->rowCount()){
        $p->rollBack();hataYanit('Soru değişti.',409,'stale_content');
    }
    $to=helpQuery('SELECT author_id FROM help_questions WHERE id=?',[$id])->fetchColumn();
    ubNotify($p,(int)$to,'help_answered',['id'=>$id]);
    $p->commit();
    basariYanit();
}
if($action==='publish'){
    $fields=[];
    foreach(['q_tr','q_en','a_tr','a_en'] as $key)$fields[]=ubText($d,$key,$key[0]==='q'?300:3000);
    $fields[]=$id;
    $q=helpQuery('INSERT INTO help_articles(source_id,category,q_tr,q_en,a_tr,a_en)
        SELECT id,category,?,?,?,? FROM help_questions WHERE id=? AND answer IS NOT NULL
        ON DUPLICATE KEY UPDATE source_id=VALUES(source_id)',$fields);
    if(!$q->rowCount())hataYanit('Soru değişti.',409,'stale_content');
    basariYanit();
}
if($action==='withdraw'){
    helpQuery('DELETE FROM help_articles WHERE source_id=?',[$id]);
    basariYanit();
}
hataYanit('Geçersiz işlem.',400);
