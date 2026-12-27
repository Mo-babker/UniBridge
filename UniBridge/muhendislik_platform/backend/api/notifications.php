<?php
require_once __DIR__.'/../services/core.php';
baslikAyarla();$u=kullaniciDogrula();$pdo=baglan();$action=$_GET['islem']??'legacy';
if ($_SERVER['REQUEST_METHOD']==='GET') {
    if($action==='count'){
        $q=$pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL');$q->execute([$u['id']]);basariYanit(['unread'=>(int)$q->fetchColumn()]);
    }
    if(!in_array($action,['legacy','list'],true))hataYanit('Geçersiz işlem.',404,'not_found');
    $page=sayfaAl();$filter=$_GET['filter']??'all';
    if(!in_array($filter,['all','unread'],true))hataYanit('Geçersiz filtre.',400,'invalid_filter');
    $limit=$action==='legacy'?50:21;$size=$action==='legacy'?50:20;
    $q=$pdo->prepare('SELECT id,event_type,payload,created_at,read_at FROM notifications WHERE user_id=?'.($filter==='unread'?' AND read_at IS NULL':'').' ORDER BY id DESC LIMIT ? OFFSET ?');
    $q->bindValue(1,$u['id'],PDO::PARAM_INT);$q->bindValue(2,$limit,PDO::PARAM_INT);$q->bindValue(3,($page-1)*$size,PDO::PARAM_INT);$q->execute();
    $items=$q->fetchAll();foreach($items as &$item){$item['id']=(string)$item['id'];$item['payload']=json_decode($item['payload'],true);}unset($item);
    if($action==='legacy')basariYanit($items);
    basariYanit(['items'=>array_slice($items,0,$size),'page'=>$page,'has_more'=>count($items)>$size]);
}
ubMethod('PUT');
if($action==='read_all'){
    $pdo->prepare('UPDATE notifications SET read_at=UTC_TIMESTAMP() WHERE user_id=? AND read_at IS NULL')->execute([$u['id']]);basariYanit();
}
if($action!=='legacy')hataYanit('Geçersiz işlem.',404,'not_found');
$raw=istekVerisiAl()['id']??null;
if(!is_int($raw)&&!is_string($raw))hataYanit('Geçersiz kimlik.',400,'invalid_id');
$id=(string)$raw;
if(!preg_match('/^[1-9][0-9]{0,18}$/D',$id)||(strlen($id)===19&&strcmp($id,'9223372036854775807')>0))hataYanit('Geçersiz kimlik.',400,'invalid_id');
$q=$pdo->prepare('SELECT id FROM notifications WHERE id=? AND user_id=?');$q->execute([$id,$u['id']]);
if(!$q->fetch())hataYanit('Bildirim bulunamadı.',404,'not_found');
$pdo->prepare('UPDATE notifications SET read_at=COALESCE(read_at,UTC_TIMESTAMP()) WHERE id=? AND user_id=?')->execute([$id,$u['id']]);
basariYanit();
