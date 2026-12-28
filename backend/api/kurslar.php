<?php
// Kurslar API'si
// GET    /api/kurslar.php                         → Onaylı kursları listele (filtreli)
// GET    /api/kurslar.php?id=X                    → Tek kurs detayı
// GET    /api/kurslar.php?islem=bekleyen           → Bekleyen kurslar (admin)
// GET    /api/kurslar.php?islem=tumü               → Tüm kurslar (admin)
// GET    /api/kurslar.php?islem=benim              → Giriş yapan kullanıcının kursları
// POST   /api/kurslar.php                          → Yeni kurs ekle (giriş gerekli)
// PUT    /api/kurslar.php?id=X                     → Kursu güncelle (admin)
// PUT    /api/kurslar.php?id=X&islem=durum         → Kurs durumu güncelle (admin)
// DELETE /api/kurslar.php?id=X                     → Kurs sil (admin)

require_once __DIR__ . '/../services/peer.php';

baslikAyarla();

$islem  = $_GET['islem'] ?? '';
$id     = guvenliInt($_GET['id'] ?? 0);
$yontem = $_SERVER['REQUEST_METHOD'];

// ============================================================
// TEK KURS DETAYI
// ============================================================
if ($yontem === 'GET' && $id > 0 && $islem === '') {
    $pdo = baglan();

    $sorgu = $pdo->prepare(
        'SELECT k.id,k.universite_id,k.fakulte_id,k.bolum_id,k.ders_adi,k.ders_kodu,k.tur,k.ders_aciklamasi,k.durum,k.ekleyen_id,k.olusturma_tarihi,k.guncelleme_tarihi,COALESCE(l.academic_level,k.sinif) AS sinif,u.ad AS universite_adi, f.ad AS fakulte_adi, b.ad AS bolum_adi,
                kul.ad_soyad AS ekleyen_adi
            FROM kurslar k LEFT JOIN course_levels l ON l.course_id=k.id
            JOIN universiteler u ON u.id = k.universite_id
            JOIN fakulteler f ON f.id = k.fakulte_id
            JOIN bolumler b ON b.id = k.bolum_id
            LEFT JOIN kullanicilar kul ON kul.id = k.ekleyen_id
            WHERE k.id = ?'
    );
    $sorgu->execute([$id]);
    $kurs = $sorgu->fetch();

    $actor=istegeBagliKullanici();
    if (!$kurs || ($kurs['durum']!=='onaylandi' && (!$actor || ($actor['rol']!=='admin' && (int)$kurs['ekleyen_id']!==$actor['id']))))
        hataYanit('Kurs bulunamadı.',404,'not_found');

    $kurs['program_years']=ubProgramYears($kurs['bolum_adi'],(int)$kurs['bolum_id']);
    // Kaynakları getir (beğeni sayısına göre sıralı)
    $kaynaklarSorgu = $pdo->prepare("SELECT r.id,r.tur,r.link,r.aciklama,r.ekleyen_id,r.begeni,r.begenmeme,
         COALESCE(d.status,'approved') AS moderation_status,COALESCE(d.revision,1) AS revision,author.ad_soyad AS author_name FROM kaynaklar r LEFT JOIN kullanicilar author ON author.id=r.ekleyen_id LEFT JOIN peer_resource_details d ON d.resource_id=r.id
         WHERE r.kurs_id=? AND (COALESCE(d.status,'approved')='approved' OR ?=1 OR r.ekleyen_id=?) ORDER BY r.begeni DESC");
    $kaynaklarSorgu->execute([$id,$actor && $actor['rol']==='admin'?1:0,$actor['id']??0]);
    $kurs['kaynaklar'] = $kaynaklarSorgu->fetchAll();

    // Öğrenci açıklamalarını getir
    $aciklamalarSorgu = $pdo->prepare("SELECT da.id,da.ogrenci_id,da.aciklama,da.olusturma_tarihi,kul.ad_soyad,
        COALESCE(pr.status,'approved') AS moderation_status FROM ders_aciklamalari da JOIN kullanicilar kul ON kul.id=da.ogrenci_id
        LEFT JOIN peer_description_reviews pr ON pr.description_id=da.id
        WHERE da.kurs_id=? AND (COALESCE(pr.status,'approved')='approved' OR ?=1 OR da.ogrenci_id=?) ORDER BY da.olusturma_tarihi DESC");
    $aciklamalarSorgu->execute([$id,$actor && $actor['rol']==='admin'?1:0,$actor['id']??0]);
    $kurs['ogrenci_aciklamalari'] = $aciklamalarSorgu->fetchAll();

    // Mevcut kullanıcının oylarını ekle
    if ($actor) {
        $q=$pdo->prepare('SELECT kaynak_id,oy_turu FROM kaynak_oylari WHERE oylayan_kimlik=? AND kaynak_id IN (SELECT id FROM kaynaklar r LEFT JOIN peer_resource_details d ON d.resource_id=r.id WHERE r.kurs_id=? AND COALESCE(d.status,\'approved\')=\'approved\')');
        $q->execute(['user_'.$actor['id'],$id]);
        $kurs['kullanici_oylari'] = $q->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    basariYanit($kurs);
}

// ============================================================
// ONAY BEKLEYEN KURSLAR (Admin)
// ============================================================
elseif ($yontem === 'GET' && $islem === 'bekleyen') {
    adminKontrol();

    $pdo = baglan();
    $sorgu = $pdo->query(
        'SELECT k.id, k.ders_adi, k.ders_kodu, COALESCE(l.academic_level,k.sinif) AS sinif, k.tur, k.durum, k.olusturma_tarihi,
                u.ad AS universite_adi, f.ad AS fakulte_adi, b.ad AS bolum_adi,
                kul.ad_soyad AS ekleyen_adi,
                (SELECT COUNT(*) FROM kaynaklar r LEFT JOIN peer_resource_details d ON d.resource_id=r.id WHERE r.kurs_id=k.id AND COALESCE(d.status, \'approved\')=\'approved\') AS kaynak_sayisi,
                (SELECT COUNT(*) FROM kaynaklar r JOIN peer_resource_details d ON d.resource_id=r.id WHERE r.kurs_id=k.id AND d.status=\'pending\') AS pending_count
         FROM kurslar k LEFT JOIN course_levels l ON l.course_id=k.id
         JOIN universiteler u ON u.id = k.universite_id
         JOIN fakulteler f ON f.id = k.fakulte_id
         JOIN bolumler b ON b.id = k.bolum_id
         LEFT JOIN kullanicilar kul ON kul.id = k.ekleyen_id
         WHERE k.durum = "beklemede"
         ORDER BY k.olusturma_tarihi ASC'
    );

    basariYanit($sorgu->fetchAll());
}

// ============================================================
// TÜM KURSLAR (Admin - filtreli)
// ============================================================
elseif ($yontem === 'GET' && $islem === 'tumu') {
    adminKontrol();

    $pdo = baglan();
    $filtreDurum = $_GET['durum'] ?? '';

    $sql = 'SELECT k.id, k.ders_adi, k.ders_kodu, COALESCE(l.academic_level,k.sinif) AS sinif, k.tur, k.durum, k.olusturma_tarihi,
                   u.ad AS universite_adi, f.ad AS fakulte_adi, b.ad AS bolum_adi,
                   kul.ad_soyad AS ekleyen_adi,
                   (SELECT COUNT(*) FROM kaynaklar r LEFT JOIN peer_resource_details d ON d.resource_id=r.id WHERE r.kurs_id=k.id AND COALESCE(d.status, \'approved\')=\'approved\') AS kaynak_sayisi,
                (SELECT COUNT(*) FROM kaynaklar r JOIN peer_resource_details d ON d.resource_id=r.id WHERE r.kurs_id=k.id AND d.status=\'pending\') AS pending_count
            FROM kurslar k LEFT JOIN course_levels l ON l.course_id=k.id
            JOIN universiteler u ON u.id = k.universite_id
            JOIN fakulteler f ON f.id = k.fakulte_id
            JOIN bolumler b ON b.id = k.bolum_id
            LEFT JOIN kullanicilar kul ON kul.id = k.ekleyen_id';

    $params = [];
    if (in_array($filtreDurum, ['beklemede', 'onaylandi', 'reddedildi'])) {
        $sql .= ' WHERE k.durum = ?';
        $params[] = $filtreDurum;
    }
    $sql .= ' ORDER BY k.olusturma_tarihi DESC';

    $sorgu = $pdo->prepare($sql);
    $sorgu->execute($params);
    basariYanit($sorgu->fetchAll());
}

// ============================================================
// KULLANICININ KENDİ KURSLARI
// ============================================================
elseif ($yontem === 'GET' && $islem === 'benim') {
    $kullanici = kullaniciDogrula();

    $pdo = baglan();
    // Kullanıcının kaynak eklediği kursları getir
    $sorgu = $pdo->prepare(
        'SELECT DISTINCT k.id, k.olusturma_tarihi, k.ekleyen_id, k.ders_adi, k.ders_kodu, COALESCE(l.academic_level,k.sinif) AS sinif, k.tur, k.durum,
                u.ad AS universite_adi, f.ad AS fakulte_adi, b.ad AS bolum_adi,
                (SELECT COUNT(*) FROM kaynaklar WHERE kurs_id = k.id AND ekleyen_id = ?) AS benim_kaynak_sayisi
         FROM kurslar k LEFT JOIN course_levels l ON l.course_id=k.id
         JOIN universiteler u ON u.id = k.universite_id
         JOIN fakulteler f ON f.id = k.fakulte_id
         JOIN bolumler b ON b.id = k.bolum_id
         WHERE k.ekleyen_id=? OR EXISTS (SELECT 1 FROM kaynaklar ka WHERE ka.kurs_id=k.id AND ka.ekleyen_id=?) OR EXISTS (SELECT 1 FROM ders_aciklamalari da WHERE da.kurs_id=k.id AND da.ogrenci_id=?) OR EXISTS (SELECT 1 FROM course_experiences e JOIN course_offerings o ON o.id=e.offering_id WHERE o.course_id=k.id AND e.author_id=?) OR EXISTS (SELECT 1 FROM course_questions q WHERE q.course_id=k.id AND q.author_id=?)
         ORDER BY k.olusturma_tarihi DESC'
    );
    $sorgu->execute(array_fill(0,6,$kullanici['id']));
    basariYanit($sorgu->fetchAll());
}

// ============================================================
// KURS LİSTESİ (Filtreleme ile)
// ============================================================
elseif ($yontem === 'GET' && !in_array($islem,['pendingTotal','deletePreview'],true)) {
    $pdo = baglan();

    $sql = 'SELECT k.id, k.ders_adi, k.ders_kodu, COALESCE(l.academic_level,k.sinif) AS sinif, k.tur,
                   u.ad AS universite_adi, f.ad AS fakulte_adi, b.ad AS bolum_adi,
                   k.universite_id, k.fakulte_id, k.bolum_id,
                   (SELECT COUNT(*) FROM kaynaklar r LEFT JOIN peer_resource_details d ON d.resource_id=r.id WHERE r.kurs_id=k.id AND COALESCE(d.status, \'approved\')=\'approved\') AS kaynak_sayisi
            FROM kurslar k LEFT JOIN course_levels l ON l.course_id=k.id
            JOIN universiteler u ON u.id = k.universite_id
            JOIN fakulteler f ON f.id = k.fakulte_id
            JOIN bolumler b ON b.id = k.bolum_id
            WHERE k.durum = "onaylandi"';

    $params = [];

    // Üniversite filtresi
    if (!empty($_GET['universite_id'])) {
        $sql .= ' AND k.universite_id = ?';
        $params[] = guvenliInt($_GET['universite_id']);
    }

    // Fakülte filtresi
    if (!empty($_GET['fakulte_id'])) {
        $sql .= ' AND k.fakulte_id = ?';
        $params[] = guvenliInt($_GET['fakulte_id']);
    }

    // Bölüm filtresi
    if (!empty($_GET['bolum_id'])) {
        $sql .= ' AND k.bolum_id = ?';
        $params[] = guvenliInt($_GET['bolum_id']);
    }

    // Sınıf filtresi
    if (!empty($_GET['sinif'])) {
        $sql .= ' AND COALESCE(l.academic_level,k.sinif) = ?';
        $params[] = guvenliInt($_GET['sinif']);
    }

    // Tür filtresi
    if (!empty($_GET['tur']) && in_array($_GET['tur'], ['zorunlu', 'secmeli'])) {
        $sql .= ' AND k.tur = ?';
        $params[] = $_GET['tur'];
    }

    // Metin arama
    if (!empty($_GET['ara'])) {
        $sql .= ' AND (k.ders_adi LIKE ? OR k.ders_kodu LIKE ?)';
        $aramaMetni = '%' . $_GET['ara'] . '%';
        $params[] = $aramaMetni;
        $params[] = $aramaMetni;
    }

    $sql .= ' ORDER BY k.ders_adi ASC';

    $sorgu = $pdo->prepare($sql);
    $sorgu->execute($params);
    basariYanit($sorgu->fetchAll());
}

// ============================================================
// YENİ KURS EKLE
// ============================================================
elseif ($yontem === 'POST') {
    $kullanici = kullaniciDogrula();

    $veri = istekVerisiAl();
    bosKontrol($veri, ['universite_id', 'fakulte_id', 'bolum_id', 'ders_adi', 'ders_kodu', 'sinif', 'tur']);

    $universiteId = guvenliInt($veri['universite_id']);
    $fakulteId    = guvenliInt($veri['fakulte_id']);
    $bolumId      = guvenliInt($veri['bolum_id']);
    $dersAdi      = ubText($veri,'ders_adi',200);
    $dersKodu     = ubText($veri,'ders_kodu',50);
    $sinif        = guvenliInt($veri['sinif']);
    $tur          = in_array($veri['tur'], ['zorunlu', 'secmeli']) ? $veri['tur'] : 'zorunlu';
    $dersAciklama = ubText($veri,'ders_aciklamasi',10000,false) ?? '';

    // Kaynak bilgileri (opsiyonel)
    $kaynakTur    = $veri['kaynak_turu'] ?? '';
    if(is_string($veri['kaynak_link']??null)) $veri['kaynak_link']=trim($veri['kaynak_link']);
    $kaynakLink   = ubUrl($veri,'kaynak_link',false);
    $kaynakAcik   = ubText($veri,'kaynak_aciklamasi',3500,false) ?? '';
    if (!$kaynakLink && ($kaynakTur!=='' || $kaynakAcik!=='')) hataYanit('Kaynak bağlantısı gerekli.',400,'missing_link');
    if ($kaynakLink && $kaynakTur==='') hataYanit('İçerik türünü seçin.',400,'missing_type');
    if ($kaynakLink && !in_array($kaynakTur,['Media','Article'],true)) hataYanit('Geçersiz kaynak türü.',400,'invalid_type');

    $pdo = baglan();

    $hierarchy=ubDepartment($pdo,$bolumId);
    if ((int)$hierarchy['university_id']!==$universiteId || (int)$hierarchy['faculty_id']!==$fakulteId)
        hataYanit('Üniversite, fakülte ve bölüm eşleşmiyor.',400,'invalid_hierarchy');
    ubCheckYear($hierarchy,$sinif);

    $pdo->beginTransaction();
    try {
        // Use stable department/code identity, serialize concurrent submissions in same department.
        peerOne($pdo,'SELECT id FROM bolumler WHERE id=? FOR UPDATE',[$bolumId]);
        $matches=peerQuery($pdo,'SELECT id,durum,ekleyen_id FROM kurslar WHERE bolum_id=? AND ders_kodu=? ORDER BY id LIMIT 2 FOR UPDATE',[$bolumId,$dersKodu]);
        if(count($matches)>1){$pdo->rollBack();hataYanit('Mükerrer ders kodu yönetici incelemesi gerektiriyor.',409,'duplicate_course_code');}
        $mevcutKurs=$matches[0]??null;
        if ($mevcutKurs) {
            if ($mevcutKurs['durum']!=='onaylandi' && (int)$mevcutKurs['ekleyen_id']!==$kullanici['id'] && $kullanici['rol']!=='admin') {
                $pdo->rollBack();hataYanit('Bu kurs inceleme aşamasında.',409,'course_pending');
            }
            // Mevcut kursa kaynak ekle
            $kursId = $mevcutKurs['id'];

            // Reddedilmişse tekrar beklemede yap
            if ($mevcutKurs['durum'] === 'reddedildi') {
                $pdo->prepare('UPDATE kurslar SET durum = "beklemede" WHERE id = ?')
                    ->execute([$kursId]);
            }

            $birlestirildi = true;
        } else {
            // Yeni kurs oluştur
            $ekle = $pdo->prepare(
                'INSERT INTO kurslar (universite_id, fakulte_id, bolum_id, ders_adi, ders_kodu,
                                      sinif, tur, ders_aciklamasi, durum, ekleyen_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, "beklemede", ?)'
            );
            $ekle->execute([
                $universiteId, $fakulteId, $bolumId, $dersAdi, $dersKodu,
                min(4,$sinif), $tur, $dersAciklama, $kullanici['id']
            ]);
            $kursId = (int) $pdo->lastInsertId();
            peerExec($pdo,'INSERT INTO course_levels(course_id,academic_level) VALUES(?,?)',[$kursId,$sinif]);
            $birlestirildi = false;
        }

        // Kaynak ekle (varsa)
        if ($kaynakLink && in_array($kaynakTur, ['Media', 'Article'])) {
            peerCheckLink($pdo,(int)$kursId,$kaynakLink);
            $kaynak = $pdo->prepare(
                'INSERT INTO kaynaklar (kurs_id, tur, link, aciklama, ekleyen_id)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $kaynak->execute([$kursId, $kaynakTur, $kaynakLink, $kaynakAcik, $kullanici['id']]);
            peerResourceMetadata($pdo,(int)$pdo->lastInsertId(),($kaynakTur==='Media'?'video':'article'),mb_substr_safe($kaynakAcik ?: $dersAdi,200));
        }

        // Öğrenci açıklaması ekle (varsa)
        if ($dersAciklama && $birlestirildi) {
            // Birleştirme durumunda açıklamayı ayrı tabloya kaydet
            $aciklama = $pdo->prepare(
                'INSERT INTO ders_aciklamalari (kurs_id, ogrenci_id, aciklama) VALUES (?, ?, ?)'
            );
            $aciklama->execute([$kursId, $kullanici['id'], $dersAciklama]);
            peerExec($pdo,'INSERT INTO peer_description_reviews(description_id) VALUES(?)',[(int)$pdo->lastInsertId()]);
        }

        $pdo->commit();

        basariYanit([
            'kurs_id'        => $kursId,
            'birlestirildi'  => $birlestirildi,
        ], $birlestirildi ? 'Mevcut kursa kaynak eklendi, onay bekleniyor.' : 'Yeni kurs gönderildi, onay bekleniyor.', 201);

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// ============================================================
// KURS DURUMU GÜNCELLE (Admin - onayla/reddet)
// ============================================================
elseif ($yontem === 'PUT' && $id > 0 && $islem === 'durum') {
    adminKontrol();

    $veri = istekVerisiAl();
    if (!isset($veri['durum']) || !in_array($veri['durum'], ['onaylandi', 'reddedildi', 'beklemede'])) {
        hataYanit('Geçersiz durum değeri.');
    }

    $pdo = baglan();
    $links = $veri['resources'] ?? [];
    if (!is_array($links) || ($links && $veri['durum'] !== 'onaylandi')) hataYanit('Geçersiz kaynak listesi.',400);
    $pdo->beginTransaction();
    try {
        $course = peerOne($pdo,'SELECT durum,ekleyen_id FROM kurslar WHERE id=? FOR UPDATE',[$id]);
        if (!$course) {
            $pdo->rollBack();
            hataYanit('Kurs bulunamadı.',404);
        }
        foreach ($links as $link) {
            if (!is_object($link)) { $pdo->rollBack(); hataYanit('Geçersiz kaynak.',400); }
            $rid=ubId($link->id??null);
            $revision=ubId($link->revision??null);
            $row=peerOne($pdo,"SELECT r.ekleyen_id FROM kaynaklar r JOIN peer_resource_details d ON d.resource_id=r.id
                WHERE r.id=? AND r.kurs_id=? AND d.status='pending' AND d.revision=? FOR UPDATE",[$rid,$id,$revision]);
            if (!$row) {
                $pdo->rollBack();
                hataYanit('Kaynak değişti. Sayfayı yenileyin.',409,'stale_content');
            }
            peerExec($pdo,"UPDATE peer_resource_details SET status='approved',revision=revision+1 WHERE resource_id=?",[$rid]);
            if ($row['ekleyen_id']) ubNotify($pdo,(int)$row['ekleyen_id'],'peer_content_approved',['type'=>'resource','id'=>$rid]);
        }
        peerExec($pdo,'UPDATE kurslar SET durum=? WHERE id=?',[$veri['durum'],$id]);
        if ($course['ekleyen_id'] && $course['durum']!==$veri['durum'] && $veri['durum']!=='beklemede') {
            ubNotify($pdo,(int)$course['ekleyen_id'],$veri['durum']==='onaylandi'?'peer_content_approved':'peer_content_rejected',['type'=>'course','id'=>$id]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    basariYanit(null, 'Kurs durumu güncellendi.');
}

// Student can edit only their own unpublished course submission.
elseif ($yontem === 'PUT' && $id > 0 && $islem === 'own') {
    $u=kullaniciDogrula();$data=istekVerisiAl();
    $name=ubText($data,'ders_adi',200);$code=ubText($data,'ders_kodu',50);
    $year=ubId($data['sinif'] ?? null);$type=$data['tur'] ?? '';
    $description=ubText($data,'ders_aciklamasi',10000,false);
    if (!in_array($type,['zorunlu','secmeli'],true)) hataYanit('Geçersiz kurs bilgileri.',400,'invalid_field');
    $pdo=baglan();
    $old=peerOne($pdo,"SELECT bolum_id FROM kurslar WHERE id=? AND ekleyen_id=? AND durum IN ('beklemede','reddedildi')",[$id,$u['id']]);
    if(!$old)hataYanit('Bu kursu düzenleme yetkiniz yok.',403,'forbidden');
    ubCheckYear(ubDepartment($pdo,(int)$old['bolum_id']),$year);
    $pdo->beginTransaction();
    try {
        peerOne($pdo,'SELECT id FROM bolumler WHERE id=? FOR UPDATE',[$old['bolum_id']]);
        $locked=peerOne($pdo,"SELECT id FROM kurslar WHERE id=? AND ekleyen_id=? AND bolum_id=? AND durum IN ('beklemede','reddedildi') FOR UPDATE",[$id,$u['id'],$old['bolum_id']]);
        if(!$locked){$pdo->rollBack();hataYanit('Bu kursu düzenleme yetkiniz yok.',403,'forbidden');}
        if(peerOne($pdo,'SELECT id FROM kurslar WHERE bolum_id=? AND ders_kodu=? AND id<>?',[$old['bolum_id'],$code,$id])){$pdo->rollBack();hataYanit('Ders kodu zaten var.',409,'duplicate_course_code');}
        peerExec($pdo,"UPDATE kurslar SET ders_adi=?,ders_kodu=?,sinif=?,tur=?,ders_aciklamasi=?,durum='beklemede' WHERE id=?",[$name,$code,min(4,$year),$type,$description,$id]);
        peerExec($pdo,'INSERT INTO course_levels(course_id,academic_level) VALUES(?,?) ON DUPLICATE KEY UPDATE academic_level=VALUES(academic_level)',[$id,$year]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    basariYanit(null,'Kurs yeniden incelemeye gönderildi.');
}

// ============================================================
// KURS BİLGİLERİ GÜNCELLE (Admin)
// ============================================================
elseif ($yontem === 'PUT' && $id > 0) {
    adminKontrol();

    $veri = istekVerisiAl();
    $pdo = baglan();

    $old=peerOne($pdo,'SELECT k.*,COALESCE(l.academic_level,k.sinif) AS academic_level FROM kurslar k LEFT JOIN course_levels l ON l.course_id=k.id WHERE k.id=?',[$id]);
    if(!$old)hataYanit('Kurs bulunamadı.',404,'not_found');
    $department=ubId($veri['bolum_id']??$old['bolum_id']);$dept=ubDepartment($pdo,$department);
    $university=ubId($veri['universite_id']??$old['universite_id']);$faculty=ubId($veri['fakulte_id']??$old['fakulte_id']);
    if((int)$dept['university_id']!==$university||(int)$dept['faculty_id']!==$faculty)hataYanit('Üniversite, fakülte ve bölüm eşleşmiyor.',400,'invalid_hierarchy');
    $name=isset($veri['ders_adi'])?ubText($veri,'ders_adi',200):$old['ders_adi'];
    $code=isset($veri['ders_kodu'])?ubText($veri,'ders_kodu',50):$old['ders_kodu'];
    $year=peerNumber($veri['sinif']??$old['academic_level'],1,6,'sinif');
    ubCheckYear($dept,$year);
    $type=peerEnum($veri['tur']??$old['tur'],['zorunlu','secmeli'],'tur');
    $description=array_key_exists('ders_aciklamasi',$veri)?ubText($veri,'ders_aciklamasi',10000,false):$old['ders_aciklamasi'];
    $pdo->beginTransaction();
    try{
        $departments=array_unique([(int)$old['bolum_id'],$department]);sort($departments);
        foreach($departments as $dep)peerOne($pdo,'SELECT id FROM bolumler WHERE id=? FOR UPDATE',[$dep]);
        $locked=peerOne($pdo,'SELECT bolum_id,ders_kodu FROM kurslar WHERE id=? FOR UPDATE',[$id]);
        if(!$locked||(int)$locked['bolum_id']!==(int)$old['bolum_id']||$locked['ders_kodu']!==$old['ders_kodu']){$pdo->rollBack();hataYanit('Kurs değişti.',409,'stale_content');}
        if($department!==(int)$old['bolum_id']&&peerOne($pdo,'SELECT id FROM course_offerings WHERE course_id=? LIMIT 1',[$id])){$pdo->rollBack();hataYanit('Geçmiş ders dönemleri olan kurs taşınamaz.',409,'historical_course');}
        if(peerOne($pdo,'SELECT id FROM kurslar WHERE bolum_id=? AND ders_kodu=? AND id<>?',[$department,$code,$id])){$pdo->rollBack();hataYanit('Ders kodu zaten var.',409,'duplicate_course_code');}
        peerExec($pdo,'UPDATE kurslar SET universite_id=?,fakulte_id=?,bolum_id=?,ders_adi=?,ders_kodu=?,sinif=?,tur=?,ders_aciklamasi=? WHERE id=?',[$university,$faculty,$department,$name,$code,min(4,$year),$type,$description,$id]);
        peerExec($pdo,'INSERT INTO course_levels(course_id,academic_level) VALUES(?,?) ON DUPLICATE KEY UPDATE academic_level=VALUES(academic_level)',[$id,$year]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    basariYanit(null, 'Kurs güncellendi.');
}

// ============================================================
// KURS SİL (Admin)
// ============================================================
elseif ($yontem==='GET' && $islem==='pendingTotal') {
    adminKontrol();
    basariYanit((int)baglan()->query("SELECT COUNT(*) FROM peer_resource_details WHERE status='pending'")->fetchColumn());
}
elseif ($id>0 && ($yontem==='DELETE' || ($yontem==='GET' && $islem==='deletePreview'))) {
    adminKontrol();
    $pdo=baglan();
    $pdo->beginTransaction();
    try {
        $course=peerOne($pdo,'SELECT id,ders_adi FROM kurslar WHERE id=? FOR UPDATE',[$id]);
        if (!$course) { $pdo->rollBack(); hataYanit('Kurs bulunamadı.',404); }
        $queries=[
            'offerings'=>'SELECT id FROM course_offerings WHERE course_id=?',
            'experiences'=>'SELECT e.id FROM course_experiences e JOIN course_offerings o ON o.id=e.offering_id WHERE o.course_id=?',
            'questions'=>'SELECT id FROM course_questions WHERE course_id=?',
            'resources'=>'SELECT id FROM kaynaklar WHERE kurs_id=?',
            'votes'=>'SELECT v.id FROM kaynak_oylari v JOIN kaynaklar r ON v.kaynak_id=r.id WHERE r.kurs_id=?',
            'descriptions'=>'SELECT id FROM ders_aciklamalari WHERE kurs_id=?'
        ];
        $snapshot=['course'=>$course];
        $counts=[];
        foreach ($queries as $key=>$query) {
            $snapshot[$key]=peerQuery($pdo,$query.' ORDER BY 1 FOR UPDATE',[$id]);
            $counts[$key]=count($snapshot[$key]);
        }
        $stamp=hash('sha256',json_encode($snapshot,JSON_THROW_ON_ERROR));
        if ($yontem==='GET') {
            $pdo->commit();
            basariYanit(['counts'=>$counts,'stamp'=>$stamp,'name'=>$course['ders_adi']]);
        }
        $reasons=[];
        foreach (['experiences'=>'öğrenci deneyimi','questions'=>'soru','offerings'=>'ders dönemi'] as $key=>$label)
            if ($counts[$key]) $reasons[]=$counts[$key].' '.$label;
        if ($reasons) {
            $pdo->rollBack(); hataYanit('Ders silinemez. '.implode(', ',$reasons).' var.',409,'referenced_record');
        }
        $body=istekVerisiAl();
        if (($body['confirm']??false)!==true || ($body['stamp']??null)!==$stamp) {
            $pdo->rollBack(); hataYanit('Silme önizlemesini yenileyip onaylayın.',409,'confirmation_required');
        }
        // database.sql and 002 cascade resources, votes, descriptions, reviews and levels.
        peerExec($pdo,'DELETE FROM kurslar WHERE id=?',[$id]);
        $pdo->commit();
    } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
    basariYanit(null,'Kurs silindi.');
}

else {
    hataYanit('Geçersiz istek.', 400);
}
