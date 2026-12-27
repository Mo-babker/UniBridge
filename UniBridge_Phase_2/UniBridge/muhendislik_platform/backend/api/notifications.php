<?php
require_once __DIR__ . '/../services/core.php';
baslikAyarla();$u=kullaniciDogrula();$pdo=baglan();
if ($_SERVER['REQUEST_METHOD']==='GET') {
    $page=sayfaAl();
    $q=$pdo->prepare('SELECT id,event_type,payload,created_at,read_at FROM notifications WHERE user_id=? ORDER BY id DESC LIMIT 50 OFFSET ?');
    $q->bindValue(1,$u['id'],PDO::PARAM_INT);$q->bindValue(2,($page-1)*50,PDO::PARAM_INT);$q->execute();
    $items=$q->fetchAll();
    foreach ($items as &$item) $item['payload']=json_decode($item['payload'],true);
    unset($item);
    basariYanit($items);
}
ubMethod('PUT');
$id=ubId(istekVerisiAl()['id'] ?? null);
$q=$pdo->prepare('SELECT id FROM notifications WHERE id=? AND user_id=?');$q->execute([$id,$u['id']]);
if (!$q->fetch()) hataYanit('Bildirim bulunamadı.',404,'not_found');
$pdo->prepare('UPDATE notifications SET read_at=COALESCE(read_at,UTC_TIMESTAMP()) WHERE id=? AND user_id=?')
    ->execute([$id,$u['id']]);
basariYanit();
