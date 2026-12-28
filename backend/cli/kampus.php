<?php
if(PHP_SAPI!=='cli'||!isset($users)){http_response_code(404);exit;}
$requests=[
 [8,'Merkez Kütüphane girişi','Rampanın önündeki kar geçişi zorlaştırıyor','Sabah saatlerinde rampanın girişinde biriken kar tekerlekli sandalye geçişini daraltıyor. İlk dersten önce bu güzergâh da temizlenebilir mi?','working',3,12,'Yapı İşleri','Rampa sabah temizlik güzergâhına eklendi. Ekip bugün zemini kontrol ediyor.','Yan girişteki buzlanmayı da kontrol edebilir misiniz?'],
 [1,'Merkezi Yemekhane','Öğle arasında tepsi kuyruğu uzuyor','12.15 ile 12.45 arasında iki sıra tek tepsi noktasında birleşiyor. İkinci noktayı sadece yoğun saatlerde açabilir miyiz?','review',2,13,'Yemek Hizmetleri','İki günlük sıra ölçümü planlandı.','13.00 dersine yetişmek özellikle salı günleri zor oluyor.'],
 [2,'Merkez Kütüphane · 2. kat','Sessiz salonda prizler çalışmıyor','Pencere kenarındaki üç masada bilgisayarımı şarj edemedim. Prizlerin kontrol edilmesini rica ediyorum.','solved',2,9,'Teknik Servis','Bağlantılar yenilendi ve üç masa kontrol edildi.','Bugün cam kenarındaki masada şarj edebildim.'],
 [3,'Kampüs ana durağı','Akşam ring seferlerinin ders saatlerine uyarlanması','Son ders çıkışında ringi birkaç dakika ile kaçırıyoruz. 17.10 civarında ek sefer talep ediyoruz.','new',1,11,'','','Özellikle laboratuvardan çıkan gruplar için faydalı olur.'],
 [5,'Mühendislik Fakültesi · B blok','Derslik değiştirince kablosuz bağlantı kopuyor','Koridordan ikinci kattaki dersliklere geçince tekrar oturum açmak gerekiyor. Erişim noktalarının ayarları kontrol edilebilir mi?','working',2,10,'Bilgi İşlem','İkinci katta sinyal ölçümü başladı.','B blok merdivenlerinde de aynı durum var.'],
 [7,'Makine laboratuvarı','Askılık ve kilitli dolap önerisi','Laboratuvar sırasında mont ve çantaları güvenli bırakabileceğimiz küçük dolaplar eklenebilir mi?','review',1,6,'Fakülte Sekreterliği','Giriş alanındaki uygun yerler inceleniyor.','Dolapların numaralı olması iyi olur.'],
 [6,'Spor salonu','Rezervasyon iptalinde bekleme listesi','İptal edilen saatler boş kalıyor. Sıradaki öğrenciye bildirim gönderilmesini öneriyorum.','new',1,5,'','','İptalden sonra kısa bir onay süresi eklenebilir.'],
 [1,'Yemekhane · giriş','Menüde alerjen bilgisinin gösterilmesi','Süt, yumurta ve gluten içeren yemeklerin yanında küçük simgeler kullanılabilir mi?','solved',2,8,'Yemek Hizmetleri','Giriş panosuna içerik çizelgesi eklendi.','İçerik listesini sıraya girmeden okuyabiliyoruz.'],
 [9,'Edebiyat Fakültesi önü','Bisiklet parkı için giriş kapısı önerisi','Bisikletleri yağıştan korumak için ana kapı önüne kapalı park alanı kurulabilir mi?','rejected',1,4,'Yapı İşleri','Kapı önü tahliye yolunu daraltacağı için önerilen yer uygun değil. Yan bahçe için ayrı talep açılabilir.','Yan bahçedeki boş alan da değerlendirilebilir.'],
 [10,'Merkez Kütüphane · okuma salonu','Akşam temizlik saatlerinin düzenlenmesi','Sessiz çalışma saatinde süpürge sesi yoğunlaşıyor. Temizlik kapanıştan sonraya alınabilir mi?','new',1,7,'','','Sınav haftasında özellikle önemli.']
];
foreach($requests as $i=>[$sid,$place,$title,$body,$stage,$priority,$votes,$unit,$reply,$comment]){
    $owner=$users[$i];$start=time()-(11-$i)*86400;
    $date=fn($hour)=>gmdate('Y-m-d H:i:s',$start+3600*$hour);
    $kind=in_array($i,[3,5,6,7,8])?'idea':'issue';
    addRow($pdo,'INSERT INTO campus_places(name) VALUES(?)',[$place]);
    $rid=addRow($pdo,'INSERT INTO campus_requests(owner_id,service_id,title,place,body,kind,anonymous,stage,priority,unit,created,updated) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)',[$owner,$sid,$title,$place,$body,$kind,(int)($i%3===0),$stage,$priority,$unit,$date(0),$date($reply?20:0)]);
    for($j=1;$j<=$votes;$j++)addRow($pdo,'INSERT INTO campus_actions(request_id,user_id,support,confirmed) VALUES(?,?,1,?)',[$rid,$users[($i+$j)%count($users)],$stage==='solved'&&$j<8?(int)($j!==6):null]);
    if($reply)addRow($pdo,'INSERT INTO campus_events(request_id,user_id,stage,body,created) VALUES(?,?,?,?,?)',[$rid,$admin,$stage,$unit.' · '.$reply,$date(20)]);
    addRow($pdo,'INSERT INTO campus_events(request_id,user_id,body,created) VALUES(?,?,?,?)',[$rid,$users[$i+1],$comment,$date(22)]);
}
$month=(new DateTimeImmutable('now',new DateTimeZone('Europe/Istanbul')))->modify('first day of this month');
$notes=['Çorba sıcak, sıra biraz uzun.','Sessiz bölümde aydınlatma çok iyi.','Akşam seferleri daha sık olabilir.','Ortak alanlar düzenli.','Ders aralarında bağlantı yavaşlıyor.','Ekipmanlar temiz.','Alt kattaki sınıflar geç ısınıyor.','Rampa işaretleri daha görünür olabilir.','Yürüyüş yolları geniş.','Sabah saatleri oldukça temiz.'];
foreach($pdo->query('SELECT id,criteria FROM campus_services WHERE id<=10')->fetchAll() as $s){
    $sid=(int)$s['id'];
    foreach([0,1] as $back)foreach(array_slice($users,0,12-$sid%5-$back) as $i=>$u){
        $scores=[];
        foreach(explode('|',$s['criteria']) as $k=>$criterion)$scores[]=min(5,[0,2,3,2,3,2,3,3,2,3,3][$sid]+($i+$k+$sid+$back)%3+($back&&$sid===3?1:0));
        addRow($pdo,'INSERT INTO campus_reviews(service_id,user_id,period,scores,rating,body) VALUES(?,?,?,?,?,?)',[$sid,$u,$month->modify("-$back month")->format('Y-m'),json_encode($scores),array_sum($scores)/count($scores),$i===0?$notes[$sid-1]:null]);
    }
}
