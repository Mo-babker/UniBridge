<?php
require_once __DIR__.'/../services/peer.php';
baslikAyarla();$pdo=baglan();$action=$_GET['islem']??'feed';$method=$_SERVER['REQUEST_METHOD'];
$actor=istegeBagliKullanici();$uid=(int)($actor['id']??0);

function peerTags(mixed $tags): array {
    if(!is_array($tags)||count($tags)>5)hataYanit('En fazla 5 etiket.',400,'invalid_tags');
    $out=[];foreach($tags as $tag){
        if(!is_string($tag)||!preg_match('/^[\p{L}\p{N}][\p{L}\p{N} _-]{0,49}$/uD',trim($tag)))hataYanit('Geçersiz etiket.',400,'invalid_tags');
        $out[]=trim($tag);
    }return array_values(array_unique($out));
}

switch($action){
case 'categories':
    ubMethod('GET');basariYanit(peerQuery($pdo,'SELECT * FROM post_categories ORDER BY id'));

case 'feed':
    ubMethod('GET');
    $sql="SELECT p.id,p.title,p.body,p.link,p.created_at,p.category_id,c.label_en,c.label_tr,u.ad_soyad AS author_name,
        un.ad AS university_name,b.ad AS department_name,
        (SELECT COUNT(*) FROM post_comments a WHERE a.post_id=p.id AND a.status='approved') AS comment_count,
        (SELECT COUNT(*) FROM post_reactions r WHERE r.post_id=p.id) AS reaction_count,
        EXISTS(SELECT 1 FROM post_reactions r WHERE r.post_id=p.id AND r.user_id=?) AS my_reaction
        FROM community_posts p JOIN post_categories c ON c.id=p.category_id JOIN kullanicilar u ON u.id=p.author_id JOIN universiteler un ON un.id=p.university_id LEFT JOIN bolumler b ON b.id=p.department_id
        WHERE p.status='approved'";
    $args=[$uid];
    if(isset($_GET['post_id'])&&$_GET['post_id']!==''){$sql.=' AND p.id=?';$args[]=ubId($_GET['post_id']);}
    foreach(['category_id','university_id','department_id'] as $key)if(!empty($_GET[$key])){$sql.=" AND p.$key=?";$args[]=ubId($_GET[$key]);}
    if(!empty($_GET['q'])){
        $like='%'.ubText($_GET,'q',150).'%';$sql.=' AND (p.title LIKE ? OR p.body LIKE ? OR EXISTS(SELECT 1 FROM post_tags t WHERE t.post_id=p.id AND t.tag LIKE ?))';array_push($args,$like,$like,$like);
    }
    $page=peerPage($pdo,$sql.' ORDER BY p.created_at DESC,p.id DESC',$args);
    $ids=array_column($page['items'],'id');$tags=[];
    if($ids){
        $marks=implode(',',array_fill(0,count($ids),'?'));
        foreach(peerQuery($pdo,"SELECT post_id,tag FROM post_tags WHERE post_id IN ($marks) ORDER BY post_id,tag",$ids) as $tag)
            $tags[$tag['post_id']][]=$tag['tag'];
    }
    foreach($page['items'] as &$row)$row['tags']=$tags[$row['id']]??[];
    unset($row);basariYanit($page);

case 'post':
    $u=peerStudent($pdo);$d=istekVerisiAl();
    $category=ubId($d['category_id']??null);$university=ubId($d['university_id']??null);$department=empty($d['department_id'])?null:ubId($d['department_id']);
    if(!peerOne($pdo,'SELECT id FROM post_categories WHERE id=?',[$category])||!peerOne($pdo,'SELECT id FROM universiteler WHERE id=?',[$university]))hataYanit('Kategori veya üniversite bulunamadı.',404,'not_found');
    if($department&&(int)ubDepartment($pdo,$department)['university_id']!==$university)hataYanit('Bölüm üniversiteyle eşleşmiyor.',400,'invalid_hierarchy');
    $title=ubText($d,'title',180);$body=ubText($d,'body',6000);$link=ubUrl($d,'link',false);$tags=peerTags($d['tags']??[]);
    if(!in_array($method,['POST','PUT'],true))hataYanit('Geçersiz yöntem.',405,'method_not_allowed');
    $pdo->beginTransaction();
    try{
        if($method==='POST'){
            peerExec($pdo,'INSERT INTO community_posts(author_id,category_id,university_id,department_id,title,body,link) VALUES(?,?,?,?,?,?,?)',[$u['id'],$category,$university,$department,$title,$body,$link]);
            $id=(int)$pdo->lastInsertId();
        } else {
            $id=ubId($d['id']??null);peerOwn($pdo,'community_posts',$id,$u['id']);
            peerUpdateOwn($pdo,'community_posts',$id,$u['id'],ubId($d['revision']??null),['category_id'=>$category,'university_id'=>$university,'department_id'=>$department,'title'=>$title,'body'=>$body,'link'=>$link]);
            peerExec($pdo,'DELETE FROM post_tags WHERE post_id=?',[$id]);
        }
        foreach($tags as $tag)peerExec($pdo,'INSERT INTO post_tags(post_id,tag) VALUES(?,?)',[$id,$tag]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    basariYanit(['id'=>$id,'status'=>'pending'],'Gönderi incelemeye gönderildi.',$method==='POST'?201:200);

case 'comments':
    ubMethod('GET');$id=ubId($_GET['post_id']??null);peerVisiblePost($pdo,$id);
    basariYanit(peerPage($pdo,"SELECT c.id,c.body,c.created_at,u.ad_soyad AS author_name FROM post_comments c JOIN kullanicilar u ON u.id=c.author_id WHERE c.post_id=? AND c.status='approved' ORDER BY c.created_at,c.id",[$id]));

case 'comment':
    ubMethod('POST');$u=peerStudent($pdo);$d=istekVerisiAl();$id=ubId($d['post_id']??null);peerVisiblePost($pdo,$id);
    $new=peerInsert($pdo,'INSERT INTO post_comments(post_id,author_id,body) VALUES(?,?,?)',[$id,$u['id'],ubText($d,'body',2500)]);
    basariYanit(['id'=>$new,'status'=>'pending'],'Yorum incelemeye gönderildi.',201);

case 'reaction':
    ubMethod('POST');$u=peerStudent($pdo);$d=istekVerisiAl();basariYanit(peerToggle($pdo,'post',ubId($d['post_id']??null),$u['id']));

default:hataYanit('Geçersiz işlem.',404,'not_found');
}
