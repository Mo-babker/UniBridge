<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
function addRow(PDO $p,string $sql,array $args):int{
    $p->prepare($sql)->execute($args);
    return (int)$p->lastInsertId();
}
try{
    $file=dirname(__DIR__).'/.env';
    if(!is_file($file)&&!getenv('DB_NAME')){
        $port=(int)(getenv('UB_PORT')?:3306);
        $root=new PDO("mysql:host=127.0.0.1;port=$port;charset=utf8mb4",'root',getenv('UB_INSTALL_PASSWORD')?:'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
        $suffix=bin2hex(random_bytes(4));
        $dbName='ata_sunum_'.$suffix;
        $login='ata_'.$suffix;
        $pw=bin2hex(random_bytes(20));
        $root->exec("CREATE DATABASE `$dbName` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        foreach(['localhost','127.0.0.1'] as $host){
            $root->exec("CREATE USER '$login'@'$host' IDENTIFIED BY '$pw'");
            $scope=str_replace('_','\\_',$dbName);
            $root->exec("GRANT ALL PRIVILEGES ON `$scope`.* TO '$login'@'$host'");
        }
        $root=null;
        $handle=fopen($file,'x');
        if(!$handle)throw new RuntimeException('Cannot save .env');
        fwrite($handle,"DB_HOST=127.0.0.1\nDB_PORT=$port\nDB_NAME=$dbName\nDB_USER=$login\nDB_PASS=$pw\nAPP_ENV=local\n");
        fclose($handle);
    }
    require_once __DIR__.'/../config/veritabani.php';
    if(!preg_match('/^ata_sunum_[a-z0-9]+$/D',DB_NAME))throw new RuntimeException('Use a new folder without your old .env. Existing database untouched.');
    require __DIR__.'/migrate.php';
    $pdo=baglan();
    if(!$pdo->query("SELECT GET_LOCK('ata_sunum_install',5)")->fetchColumn())throw new RuntimeException('Setup busy');
    if($pdo->query('SELECT COUNT(*) FROM kullanicilar')->fetchColumn()||$pdo->query('SELECT COUNT(*) FROM universiteler')->fetchColumn()){
        echo "Already installed or not empty. No records changed.\n";exit;
    }
    $pdo->beginTransaction();
        $uni=addRow($pdo,'INSERT INTO universiteler(ad,sehir) VALUES(?,?)',['Atatürk Üniversitesi','Erzurum']);
        $lit=addRow($pdo,'INSERT INTO fakulteler(ad,universite_id) VALUES(?,?)',['Edebiyat Fakültesi',$uni]);
        $eng=addRow($pdo,'INSERT INTO fakulteler(ad,universite_id) VALUES(?,?)',['Mühendislik Fakültesi',$uni]);
        $ld=addRow($pdo,'INSERT INTO bolumler(ad,fakulte_id) VALUES(?,?)',['İngiliz Dili ve Edebiyatı',$lit]);
        $ed=addRow($pdo,'INSERT INTO bolumler(ad,fakulte_id) VALUES(?,?)',['Yazılım Mühendisliği',$eng]);
        $credentials=[];$ids=[];
        foreach([['reader','Derya Aksoy',$ld],['contributor','Zeynep Aydın',$ld],['engineer','Can Yıldız',$ed]] as [$keyName,$name,$department]){
            $email=''.$keyName.'@unibridge.example.test';$password=bin2hex(random_bytes(14));
            $id=addRow($pdo,"INSERT INTO kullanicilar(ad_soyad,email,sifre,rol,ogrenci_no) VALUES(?,?,?,'ogrenci',?)",[$name,$email,password_hash($password,PASSWORD_DEFAULT),'ATA-'.$keyName]);
            $pdo->prepare('INSERT INTO student_profiles(user_id,department_id,academic_year) VALUES(?,?,3)')->execute([$id,$department]);
            $ids[$keyName]=$id;$credentials[]=[$email,$password];
        }
        $myth=addRow($pdo,"INSERT INTO kurslar(universite_id,fakulte_id,bolum_id,ders_adi,ders_kodu,sinif,tur,ders_aciklamasi,durum,ekleyen_id) VALUES(?,?,?,?,?,1,'zorunlu',?,'onaylandi',?)",[$uni,$lit,$ld,'Mitoloji','ENG105','Antik mitlerin edebiyattaki izleri ve karşılaştırmalı metin incelemeleri.',$ids['contributor']]);
        $data=addRow($pdo,"INSERT INTO kurslar(universite_id,fakulte_id,bolum_id,ders_adi,ders_kodu,sinif,tur,ders_aciklamasi,durum,ekleyen_id) VALUES(?,?,?,?,?,2,'zorunlu',?,'onaylandi',?)",[$uni,$eng,$ed,'Veri Yapıları','YZM202','Diziler, bağlı listeler, ağaçlar ve çizgeler.',$ids['engineer']]);
        $year=(int)gmdate('Y')-2;
        $i1=addRow($pdo,'INSERT INTO instructors(university_id,name) VALUES(?,?)',[$uni,'Ders Ekibi A']);
        $i2=addRow($pdo,'INSERT INTO instructors(university_id,name) VALUES(?,?)',[$uni,'Ders Ekibi B']);
        $o1=addRow($pdo,"INSERT INTO course_offerings(course_id,instructor_id,academic_year,semester) VALUES(?,?,?,'fall')",[$myth,$i1,$year]);
        $o2=addRow($pdo,"INSERT INTO course_offerings(course_id,instructor_id,academic_year,semester) VALUES(?,?,?,'spring')",[$myth,$i2,$year]);
        $o3=addRow($pdo,"INSERT INTO course_offerings(course_id,instructor_id,academic_year,semester) VALUES(?,?,?,'fall')",[$data,$i2,$year]);
        $resource=addRow($pdo,"INSERT INTO kaynaklar(kurs_id,tur,link,aciklama,ekleyen_id) VALUES(?,'Article',?,?,?)",[$myth,'https://www.gutenberg.org/','Birincil metinler için açık kitap arşivi.',$ids['contributor']]);
        $pdo->prepare("INSERT INTO peer_resource_details(resource_id,kind,title,status) VALUES(?,'website',?,'approved')")->execute([$resource,'Project Gutenberg']);
        $category=(int)$pdo->query("SELECT id FROM post_categories WHERE slug='study-strategies'")->fetchColumn();
        $post=addRow($pdo,"INSERT INTO community_posts(author_id,category_id,university_id,department_id,title,body,status) VALUES(?,?,?,?,?,?,'approved')",[$ids['contributor'],$category,$uni,$ld,'Mitoloji okuma grubu','Cuma günü dersten sonra kütüphanede mitlerin farklı anlatımlarını karşılaştırmak isteyen var mı?']);
    require __DIR__.'/program.php';
    seedProgram($pdo,$ed,$ids,$credentials);
    $admin=(int)$pdo->query("SELECT id FROM kullanicilar WHERE rol='admin'")->fetchColumn();
    $md=addRow($pdo,'INSERT INTO bolumler(ad,fakulte_id) VALUES(?,?)',['Makine Mühendisliği',$eng]);
    addRow($pdo,'INSERT INTO mentorship_eligibility(department_id,enabled,updated_by) VALUES(?,1,?)',[$md,$admin]);
    foreach([['Termodinamik I','MAK201',2],['Akışkanlar Mekaniği I','MAK301',3],['Makine Elemanları','MAK303',3]] as [$title,$code,$level]){
        addRow($pdo,"INSERT INTO kurslar(universite_id,fakulte_id,bolum_id,ders_adi,ders_kodu,sinif,tur,durum,ekleyen_id) VALUES(?,?,?,?,?,?,'zorunlu','onaylandi',?)",[$uni,$eng,$md,$title,$code,$level,$admin]);
    }
    $experience="INSERT INTO course_experiences(offering_id,author_id,difficulty,general_experience,exam_experience,recommended_resources,advice,completion_verified,status) VALUES(?,?,?,?,?,?,?,0,'approved')";
    addRow($pdo,$experience,[$o1,$ids['contributor'],3,'Karakterleri bir soy ağacında toplamak anlatıları takip etmeyi kolaylaştırdı.','Karşılaştırma soruları için iki metinden örnekler seçtim.','Dersin okuma listesi','Her hafta bir tema belirleyin.']);
    addRow($pdo,$experience,[$o3,$ids['engineer'],4,'Bağlı listeleri önce kâğıtta çizdim.','Kodun adımlarını tek tek izlemek faydalı oldu.','Ders notları','Her yapıyı küçük bir örnekle kodlayın.']);
    $q=addRow($pdo,"INSERT INTO course_questions(course_id,author_id,title,body,status) VALUES(?,?,?,?,'approved')",[$myth,$ids['reader'],'İki miti nasıl karşılaştırabilirim?','Karakterlere mi yoksa temalara mı odaklanmalıyım?']);
    addRow($pdo,"INSERT INTO course_answers(question_id,author_id,body,status) VALUES(?,?,?,'approved')",[$q,$ids['contributor'],'Ortak bir tema seçip iki metinde bu temanın karakterlerin kararlarını nasıl etkilediğine bakabilirsin.']);
    $users=array_values($ids);
    foreach(['İrem Güneş','Mert Acar','Ayşe Koç','Kerem Eren','Aslı Deniz','Selin Aydın','Eren Demir','Ali Çelik','Gizem Tuna','Ece Akın','Emre Kılıç','Burak Aras'] as $i=>$name){
        $u=addRow($pdo,"INSERT INTO kullanicilar(ad_soyad,email,sifre,rol) VALUES(?,?,?,'ogrenci')",[$name,"ogrenci$i@unibridge.example.test",password_hash(bin2hex(random_bytes(24)),PASSWORD_DEFAULT)]);
        addRow($pdo,"INSERT INTO student_profiles(user_id,department_id,academic_year) VALUES(?,?,?)",[$u,[$ed,$ld,$md][$i%3],1+$i%4]);
        $users[]=$u;
    }
    require __DIR__.'/kampus.php';
    $pdo->commit();
    echo "Database: ".DB_NAME."\nSave these private credentials now:\n";
    foreach($credentials as [$email,$pass])echo "$email | $pass\n";
}catch(Throwable $e){
    if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();
    fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);
}
