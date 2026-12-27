<?php
// Fictional local demo only. Never run against a live or production database.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../config/veritabani.php';
function demoId(PDO $pdo,string $sql,array $args): int {
    $pdo->prepare($sql)->execute($args);return (int)$pdo->lastInsertId();
}
try {
    if(($argv[1]??'')!=='--confirm-disposable' || !str_contains(strtolower(DB_NAME),'demo'))
        throw new RuntimeException('Requires a disposable database name containing demo and --confirm-disposable.');
    $full=($argv[2]??'')==='--full';
    if($argc>3||($argc===3&&!$full))throw new RuntimeException('Usage: demo-peer.php --confirm-disposable [--full]');
    if(!in_array(ubEnv('APP_ENV','local'),['local','test','demo'],true))throw new RuntimeException('Demo must run in local, demo or test mode.');
    $pdo=baglan();
    $lock=$pdo->prepare('SELECT GET_LOCK(?,10)');$key='unibridge_demo_'.substr(hash('sha256',DB_NAME),0,32);$lock->execute([$key]);
    if((int)$lock->fetchColumn()!==1)throw new RuntimeException('Could not acquire demo lock.');
    try {
        $pdo->beginTransaction();
        $existing=$pdo->prepare('SELECT id FROM universiteler WHERE ad=?');$existing->execute(['UniBridge DEMO University (fictional)']);
        if($existing->fetchColumn())throw new RuntimeException('Demo dataset already exists. Do not duplicate it.');
        $uni=demoId($pdo,'INSERT INTO universiteler(ad,sehir) VALUES(?,?)',['UniBridge DEMO University (fictional)','DEMO']);
        $lit=demoId($pdo,'INSERT INTO fakulteler(ad,universite_id) VALUES(?,?)',['Faculty of Literature',$uni]);
        $eng=demoId($pdo,'INSERT INTO fakulteler(ad,universite_id) VALUES(?,?)',['Faculty of Engineering',$uni]);
        $ld=demoId($pdo,'INSERT INTO bolumler(ad,fakulte_id) VALUES(?,?)',['English Literature',$lit]);
        $ed=demoId($pdo,'INSERT INTO bolumler(ad,fakulte_id) VALUES(?,?)',['Software Engineering',$eng]);
        $credentials=[];$ids=[];
        foreach([['reader','DEMO Literature Reader',$ld],['contributor','DEMO Literature Contributor',$ld],['engineer','DEMO Engineering Student',$ed]] as [$keyName,$name,$department]){
            $email='demo.'.$keyName.'@unibridge.example.test';$password=bin2hex(random_bytes(14));
            $id=demoId($pdo,"INSERT INTO kullanicilar(ad_soyad,email,sifre,rol,ogrenci_no) VALUES(?,?,?,'ogrenci',?)",[$name,$email,password_hash($password,PASSWORD_DEFAULT),'DEMO-'.$keyName]);
            $pdo->prepare('INSERT INTO student_profiles(user_id,department_id,academic_year) VALUES(?,?,3)')->execute([$id,$department]);
            $ids[$keyName]=$id;$credentials[]=[$email,$password];
        }
        $myth=demoId($pdo,"INSERT INTO kurslar(universite_id,fakulte_id,bolum_id,ders_adi,ders_kodu,sinif,tur,ders_aciklamasi,durum,ekleyen_id) VALUES(?,?,?,?,?,2,'zorunlu',?,'onaylandi',?)",[$uni,$lit,$ld,'Mythology','DEMO-LIT204','DEMO: fictional course about comparative myths and interpretation.',$ids['contributor']]);
        $data=demoId($pdo,"INSERT INTO kurslar(universite_id,fakulte_id,bolum_id,ders_adi,ders_kodu,sinif,tur,ders_aciklamasi,durum,ekleyen_id) VALUES(?,?,?,?,?,2,'zorunlu',?,'onaylandi',?)",[$uni,$eng,$ed,'Data Structures','DEMO-CS202','DEMO: fictional course about arrays, graphs and algorithmic reasoning.',$ids['engineer']]);
        $year=(int)gmdate('Y')-2;
        $i1=demoId($pdo,'INSERT INTO instructors(university_id,name) VALUES(?,?)',[$uni,'DEMO Instructor A (fictional)']);
        $i2=demoId($pdo,'INSERT INTO instructors(university_id,name) VALUES(?,?)',[$uni,'DEMO Instructor B (fictional)']);
        $o1=demoId($pdo,"INSERT INTO course_offerings(course_id,instructor_id,academic_year,semester) VALUES(?,?,?,'fall')",[$myth,$i1,$year]);
        $o2=demoId($pdo,"INSERT INTO course_offerings(course_id,instructor_id,academic_year,semester) VALUES(?,?,?,'spring')",[$myth,$i2,$year]);
        $o3=demoId($pdo,"INSERT INTO course_offerings(course_id,instructor_id,academic_year,semester) VALUES(?,?,?,'fall')",[$data,$i2,$year]);
        $experience="INSERT INTO course_experiences(offering_id,author_id,difficulty,general_experience,exam_experience,recommended_resources,advice,completion_verified,status) VALUES(?,?,?,?,?,?,?,0,'approved')";
        demoId($pdo,$experience,[$o1,$ids['contributor'],3,'DEMO: comparing multiple interpretations in reading groups helped.','DEMO: practiced brief essays and comparisons.','DEMO: course reading list and a library catalog.','DEMO: take notes on recurring themes.']);
        demoId($pdo,$experience,[$o2,$ids['contributor'],4,'DEMO: this term focused more on analysis.','DEMO: prepare arguments with textual evidence.','DEMO: reference books and instructor notes.','DEMO: plan the reading across the semester.']);
        demoId($pdo,$experience,[$o3,$ids['engineer'],4,'DEMO: visualizing data structures helped.','DEMO: practice simple tracing exercises.','DEMO: course notes and practice problems.','DEMO: implement each structure yourself.']);
        $resource=demoId($pdo,"INSERT INTO kaynaklar(kurs_id,tur,link,aciklama,ekleyen_id) VALUES(?,'Article',?,?,?)",[$myth,'https://www.gutenberg.org/','DEMO resource: public ebook catalog for exploring primary texts.',$ids['contributor']]);
        $pdo->prepare("INSERT INTO peer_resource_details(resource_id,kind,title,status) VALUES(?,'website',?,'approved')")->execute([$resource,'DEMO Public ebook catalog']);
        $q=demoId($pdo,"INSERT INTO course_questions(course_id,author_id,title,body,status) VALUES(?,?,?,?,'approved')",[$myth,$ids['reader'],'DEMO: How can I prepare for the final?','DEMO question: what study strategy helps with comparative essays?']);
        demoId($pdo,"INSERT INTO course_answers(question_id,author_id,body,status) VALUES(?,?,?,'approved')",[$q,$ids['contributor'],'DEMO: outline major themes, review your class notes and practice comparing two texts.']);
        $category=(int)$pdo->query("SELECT id FROM post_categories WHERE slug='study-strategies'")->fetchColumn();
        $post=demoId($pdo,"INSERT INTO community_posts(author_id,category_id,university_id,department_id,title,body,status) VALUES(?,?,?,?,?,?,'approved')",[$ids['contributor'],$category,$uni,$ld,'DEMO: Build a reading group','DEMO: share summaries and compare interpretations before final exams.']);
        $pdo->prepare('INSERT INTO post_tags(post_id,tag) VALUES(?,?)')->execute([$post,'demo']);
        if($full){
            require_once __DIR__.'/demo-program.php';
            demoProgram($pdo,$ed,$ids,$credentials);
        }
        $pdo->commit();
        echo "Created fictional demonstration data. All demo approvals are simulated.\n";
        foreach($credentials as [$email,$password])echo "$email | $password\n";
        echo "Save generated credentials securely. Do not share publicly.\n";
    }finally{
        if($pdo->inTransaction())$pdo->rollBack();
        $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$key]);
    }
}catch(Throwable $e){fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1);}
