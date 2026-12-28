<?php
require_once __DIR__.'/../services/peer.php';
baslikAyarla();
$db=baglan();
$user=istegeBagliKullanici();
$uid=(int)($user['id']??0);
$admin=($user['rol']??'')==='admin';
$staff=peerOne($db,'SELECT * FROM campus_staff WHERE user_id=?',[$uid]);
$mod=$admin||($staff && !$staff['service_id']);
$scope=(int)($staff['service_id']??0);
$action=$_GET['islem']??'list';
$month=(new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->modify('first day of this month');
$now=$month->format('Y-m');
$prev=$month->modify('-1 month')->format('Y-m');
function permitCampus($allowed){
    if(!$allowed) hataYanit('Bu işlem için yetkiniz yok.',403,'forbidden');
}
function campusItem($db,$sql,$params){
    $row=peerOne($db,$sql,$params);
    if(!$row) hataYanit('Kayıt bulunamadı.',404,'not_found');
    return $row;
}
$targets=['request'=>'campus_requests','comment'=>'campus_events','review'=>'campus_reviews'];
if($_SERVER['REQUEST_METHOD']==='GET'){
    if($action==='services'){
        $services=peerQuery($db,"SELECT s.*, AVG(IF(period=?,rating,NULL)) average,
          COUNT(IF(period=?,1,NULL)) total,AVG(IF(period=?,rating,NULL)) previous,
          MAX(IF(period=? AND user_id=?,scores,NULL)) mine, MAX(IF(period=? AND user_id=?,body,NULL)) mytext
          FROM campus_services s LEFT JOIN campus_reviews v ON v.service_id=s.id AND v.hidden=0 AND period IN (?,?)
          GROUP BY s.id,s.tr,s.en,s.criteria,s.active ORDER BY s.id",[$now,$now,$prev,$now,$uid,$now,$uid,$now,$prev]);
        $stats=peerOne($db,"SELECT COUNT(*) total,COUNT(IF(stage='solved',1,NULL)) solved,
         AVG(IF(stage='solved',TIMESTAMPDIFF(HOUR,created,updated),NULL)) hours FROM campus_requests WHERE hidden=0");
        $stats+=peerOne($db,"SELECT AVG(a.confirmed)*100 success,COUNT(a.confirmed) responses FROM campus_actions a JOIN campus_requests r ON r.id=a.request_id WHERE r.hidden=0 AND r.stage='solved'");
        $stats+=peerOne($db,"SELECT (SELECT COUNT(*) FROM kullanicilar WHERE rol='ogrenci') students,(SELECT COUNT(*) FROM kaynaklar) resources,(SELECT COUNT(*) FROM mentor_profiles WHERE verification_status='approved') mentors,(SELECT COUNT(*) FROM companies WHERE partnership_status='approved') companies");
        $cycles=peerQuery($db,"SELECT name,start_date,end_date FROM mentorship_cycles WHERE status='open' AND end_date>=UTC_DATE() ORDER BY start_date LIMIT 3");
        $activity=peerQuery($db,"SELECT title,id FROM community_posts WHERE status='approved' ORDER BY id DESC LIMIT 3");
        $categories=peerQuery($db,"SELECT service_id,COUNT(*) total,SUM(stage NOT IN ('solved','rejected')) pending FROM campus_requests WHERE hidden=0 GROUP BY service_id ORDER BY total DESC");
        $places=peerQuery($db,'SELECT id,name,active FROM campus_places '.($admin?'':'WHERE active=1').' ORDER BY name');
        basariYanit(compact('places','cycles','activity','categories','services','stats','admin','mod','scope','now','uid'));
    }
    if($action==='reviews' || $action==='mine'){
        $where=$action==='mine'?'user_id=?':'service_id=? AND period=?';
        if($action==='mine')permitCampus($uid);
        basariYanit(peerPage($db,"SELECT id,service_id,period,rating,scores,body FROM campus_reviews WHERE hidden=0 AND $where ORDER BY period DESC,id DESC",
          $action==='mine'?[$uid]:[ubId($_GET['id']??null),$now]));
    }
    if($action==='reports'){
        permitCampus($mod);
        $reports=peerQuery($db,'SELECT id,target,item,reason FROM campus_reports WHERE done=0 ORDER BY id LIMIT 50');
        foreach($reports as &$v){
            $t=$targets[$v['target']];
            $v['content']=peerOne($db,"SELECT body FROM $t WHERE id=?",[$v['item']])['body']??'';
        }
        unset($v);
        basariYanit($reports);
    }
    $sql="SELECT r.id,r.service_id,r.title,r.body,r.place,r.kind,r.stage,r.priority,r.unit,r.created,r.updated,r.revision,
        IF(r.anonymous=1,NULL,k.ad_soyad) author,r.owner_id=$uid own,
        COALESCE(a.support,0) supported, COALESCE(a.following,0) following,a.confirmed,
        (SELECT COUNT(*) FROM campus_actions WHERE request_id=r.id AND support=1) votes,
        (SELECT COUNT(*) FROM campus_events WHERE request_id=r.id AND stage IS NULL AND hidden=0) comments
        FROM campus_requests r LEFT JOIN kullanicilar k ON k.id=r.owner_id
        LEFT JOIN campus_actions a ON a.request_id=r.id AND a.user_id=$uid WHERE r.hidden=0";
    if($action==='detail'){
        $id=ubId($_GET['id']??null);
        $r=campusItem($db,$sql.' AND r.id=?',[$id]);
        $r+=peerOne($db,'SELECT photo FROM campus_requests WHERE id=?',[$id]);
        $r+=peerOne($db,'SELECT COUNT(confirmed) responses,SUM(confirmed) positive FROM campus_actions WHERE request_id=?',[$id]);
        if($admin || $scope===(int)$r['service_id']){
            $r['requester']=peerOne($db,'SELECT k.ad_soyad FROM campus_requests r JOIN kullanicilar k ON k.id=r.owner_id WHERE r.id=?',[$id])['ad_soyad']??null;
        }
        $r['events']=peerQuery($db,"SELECT e.id,e.stage,e.body,e.created,IF(r.anonymous AND e.user_id=r.owner_id,NULL,k.ad_soyad) author
          FROM campus_events e JOIN campus_requests r ON r.id=e.request_id LEFT JOIN kullanicilar k ON k.id=e.user_id WHERE e.request_id=? AND e.hidden=0 ORDER BY e.id",[$id]);
        basariYanit($r);
    }
    $params=[];
    foreach(['service_id','kind','stage','place'] as $key){
        if(empty($_GET[$key]))continue;
        if($key==='stage' && $_GET[$key]==='open'){$sql.=" AND r.stage NOT IN ('solved','rejected')";continue;}
        $sql.=" AND r.$key".($key==='place'?' LIKE ?':'=?');
        $params[]=$key==='place'?'%'.ubText($_GET,$key,120).'%':ubText($_GET,$key,30);
    }
    if(!empty($_GET['q'])){
        $like='%'.ubText($_GET,'q',150).'%';
        $sql.=' AND (r.title LIKE ? OR r.body LIKE ? OR r.place LIKE ?)';
        array_push($params,$like,$like,$like);
    }
    $sql.=match($_GET['mine']??''){
        'own'=>" AND r.owner_id=$uid",'support'=>' AND a.support=1','follow'=>' AND a.following=1',default=>''};
    $sql.=match($_GET['sort']??''){
        'new'=>' ORDER BY r.id DESC','urgent'=>' ORDER BY r.priority DESC,r.id DESC',default=>' ORDER BY votes DESC,r.id DESC'};
    basariYanit(peerPage($db,$sql,$params));
}
ubMethod('POST');
if(!$uid)kullaniciDogrula();
$d=istekVerisiAl();
$id=ubId($d['id']??1);
if($action==='staff'){
    permitCampus($admin);
    $person=campusItem($db,'SELECT id FROM kullanicilar WHERE email=?',[ubText($d,'email',200)]);
    if(($d['access']??null)==='remove')peerExec($db,'DELETE FROM campus_staff WHERE user_id=?',[$person['id']]);
    else {
        $sid=($d['access']??null)==='moderator'?null:ubId($d['access']??null);
        if($sid)campusItem($db,'SELECT id FROM campus_services WHERE id=?',[$sid]);
        peerExec($db,'INSERT INTO campus_staff VALUES(?,?) ON DUPLICATE KEY UPDATE service_id=VALUES(service_id)',[$person['id'],$sid]);
    }
    basariYanit();
}
if($action==='place'){
    permitCampus($admin);
    $place=ubText($d,'name',120);
    if(isset($d['id']))peerExec($db,'UPDATE campus_places SET name=?,active=? WHERE id=?',[$place,!empty($d['active'])?1:0,$id]);
    else peerInsert($db,'INSERT INTO campus_places(name) VALUES(?)',[$place]);
    basariYanit();
}
if($action==='service'){
    permitCampus($admin);
    $tr=ubText($d,'tr',100);$en=ubText($d,'en',100);
    if(isset($d['id']))peerExec($db,'UPDATE campus_services SET tr=?,en=?,active=? WHERE id=?',[$tr,$en,!empty($d['active'])?1:0,$id]);
    else peerInsert($db,'INSERT INTO campus_services(tr,en,criteria) VALUES(?,?,?)',[$tr,$en,'Genel/Overall']);
    basariYanit();
}
if(in_array($action,['moderate','report'],true)){
    $target=peerEnum($d['target']??null,array_keys($targets),'target');
    $table=$targets[$target];
    campusItem($db,"SELECT id FROM $table WHERE id=?".($target==='comment'?' AND stage IS NULL':''),[$id]);
    if($action==='moderate'){
        permitCampus($mod);
        $db->beginTransaction();
        if(!empty($d['hide']))peerExec($db,"UPDATE $table SET hidden=1 WHERE id=?",[$id]);
        peerExec($db,'UPDATE campus_reports SET done=1 WHERE target=? AND item=?',[$target,$id]);
        $db->commit();
    }else{
        peerExec($db,'INSERT INTO campus_reports(user_id,target,item,reason) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE reason=VALUES(reason),done=0',[$uid,$target,$id,ubText($d,'reason',300)]);
    }
    basariYanit();
}
if($action!=='status')peerStudent($db);
if($action==='create'||$action==='rate'){
    $sid=ubId($d['service_id']??null);
    $service=campusItem($db,'SELECT * FROM campus_services WHERE id=? AND active=1',[$sid]);
    if($action==='rate'){
        $scores=$d['scores']??null;
        if(!is_array($scores)||count($scores)!==count(explode('|',$service['criteria'])))hataYanit('Geçersiz puanlar.',400);
        foreach($scores as $s)peerNumber($s,1,5,'score');
        peerExec($db,'INSERT INTO campus_reviews(user_id,service_id,period,scores,rating,body) VALUES(?,?,?,?,?,?)
          ON DUPLICATE KEY UPDATE scores=VALUES(scores),rating=VALUES(rating),body=VALUES(body)',
          [$uid,$sid,$now,json_encode($scores),array_sum($scores)/count($scores),ubText($d,'body',400,false)]);
        basariYanit();
    }
    $photo=ubText($d,'photo',45000,false);
    if($photo){
        $img=base64_decode($photo,true);
        $meta=$img?@getimagesizefromstring($img):false;
        if(!$meta||$meta[2]!==IMAGETYPE_JPEG||max($meta[0],$meta[1])>1200)hataYanit('Geçersiz fotoğraf.',400);
    }
    $rid=peerInsert($db,'INSERT INTO campus_requests(owner_id,service_id,title,place,body,kind,anonymous,photo,created,updated) VALUES(?,?,?,?,?,?,?,?,UTC_TIMESTAMP(),UTC_TIMESTAMP())',
     [$uid,$sid,ubText($d,'title',150),ubText($d,'place',120),ubText($d,'body',2000),peerEnum($d['kind']??null,['issue','idea'],'kind'),(int)!empty($d['anonymous']),$photo]);
    basariYanit(['id'=>$rid]);
}
$id=ubId($d['id']??null);
$db->beginTransaction();
$r=campusItem($db,'SELECT * FROM campus_requests WHERE id=? AND hidden=0 FOR UPDATE',[$id]);
$owner=(int)$r['owner_id'];
if($action==='status'){
    permitCampus($admin||$scope===(int)$r['service_id']);
    if((int)($d['revision']??-1)!==(int)$r['revision'])hataYanit('Sayfayı yenileyin.',409);
    $next=peerEnum($d['stage']??null,['review','working','solved','rejected'],'stage');
    $reply=ubText($d,'body',1000);
    $unit=ubText($d,'unit',120);
    $priority=peerNumber($d['priority']??null,1,3,'priority');
    peerExec($db,'UPDATE campus_requests SET stage=?,unit=?,priority=?,revision=revision+1,updated=UTC_TIMESTAMP() WHERE id=?',[$next,$unit,$priority,$id]);
    if($next!=$r['stage'])peerExec($db,'UPDATE campus_actions SET confirmed=NULL WHERE request_id=?',[$id]);
    peerExec($db,'INSERT INTO campus_events(request_id,user_id,stage,body,created) VALUES(?,?,?,?,UTC_TIMESTAMP())',[$id,$uid,$next,$unit.' · '.$reply]);
    $recipients=peerQuery($db,'SELECT user_id FROM campus_actions WHERE request_id=? AND (support=1 OR following=1) UNION SELECT ? AS user_id',[$id,$owner]);
    foreach($recipients as $who)ubNotify($db,(int)$who['user_id'],$next==='solved'?'campus_solved':'campus_update',['request_id'=>$id]);
}elseif($action==='comment'){
    peerExec($db,'INSERT INTO campus_events(request_id,user_id,body,created) VALUES(?,?,?,UTC_TIMESTAMP())',[$id,$uid,ubText($d,'body',700)]);
    if($owner!==$uid)ubNotify($db,$owner,'campus_comment',['request_id'=>$id]);
}elseif(in_array($action,['support','follow','confirm'],true)){
    $col=['support'=>'support','follow'=>'following','confirm'=>'confirmed'][$action];
    if($action==='support')permitCampus($uid!==$owner&&!in_array($r['stage'],['solved','rejected']));
    if($action==='confirm')permitCampus($r['stage']==='solved' && ($uid===$owner || peerOne($db,'SELECT 1 FROM campus_actions WHERE request_id=? AND user_id=? AND support=1',[$id,$uid])));
    $flag=peerNumber($d['value']??null,0,1,'value');
    peerExec($db,"INSERT INTO campus_actions(request_id,user_id,$col) VALUES(?,?,?) ON DUPLICATE KEY UPDATE $col=VALUES($col)",[$id,$uid,$flag]);
}else hataYanit('Geçersiz işlem.',400);
$db->commit();
basariYanit();
