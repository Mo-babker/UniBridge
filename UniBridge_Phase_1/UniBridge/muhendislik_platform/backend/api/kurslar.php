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

require_once __DIR__ . '/../services/core.php';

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
        'SELECT k.*, u.ad AS universite_adi, f.ad AS fakulte_adi, b.ad AS bolum_adi,
                kul.ad_soyad AS ekleyen_adi
            FROM kurslar k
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

    // Kaynakları getir (beğeni sayısına göre sıralı)
    $kaynaklarSorgu = $pdo->prepare(
        'SELECT id, tur, link, aciklama, ekleyen_id, begeni, begenmeme
         FROM kaynaklar
         WHERE kurs_id = ?
         ORDER BY begeni DESC'
    );
    $kaynaklarSorgu->execute([$id]);
    $kurs['kaynaklar'] = $kaynaklarSorgu->fetchAll();

    // Öğrenci açıklamalarını getir
    $aciklamalarSorgu = $pdo->prepare(
        'SELECT da.id, da.ogrenci_id, da.aciklama, da.olusturma_tarihi, kul.ad_soyad
         FROM ders_aciklamalari da
         JOIN kullanicilar kul ON kul.id = da.ogrenci_id
         WHERE da.kurs_id = ?
         ORDER BY da.olusturma_tarihi DESC'
    );
    $aciklamalarSorgu->execute([$id]);
    $kurs['ogrenci_aciklamalari'] = $aciklamalarSorgu->fetchAll();

    // Mevcut kullanıcının oylarını ekle
    if ($actor) {
        $q=$pdo->prepare('SELECT kaynak_id,oy_turu FROM kaynak_oylari WHERE oylayan_kimlik=? AND kaynak_id IN (SELECT id FROM kaynaklar WHERE kurs_id=?)');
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
        'SELECT k.id, k.ders_adi, k.ders_kodu, k.sinif, k.tur, k.durum, k.olusturma_tarihi,
                u.ad AS universite_adi, f.ad AS fakulte_adi, b.ad AS bolum_adi,
                kul.ad_soyad AS ekleyen_adi,
                (SELECT COUNT(*) FROM kaynaklar WHERE kurs_id = k.id) AS kaynak_sayisi
         FROM kurslar k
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

    $sql = 'SELECT k.id, k.ders_adi, k.ders_kodu, k.sinif, k.tur, k.durum, k.olusturma_tarihi,
                   u.ad AS universite_adi, f.ad AS fakulte_adi, b.ad AS bolum_adi,
                   kul.ad_soyad AS ekleyen_adi,
                   (SELECT COUNT(*) FROM kaynaklar WHERE kurs_id = k.id) AS kaynak_sayisi
            FROM kurslar k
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
        'SELECT DISTINCT k.id, k.ekleyen_id, k.ders_adi, k.ders_kodu, k.sinif, k.tur, k.durum,
                u.ad AS universite_adi, f.ad AS fakulte_adi, b.ad AS bolum_adi,
                (SELECT COUNT(*) FROM kaynaklar WHERE kurs_id = k.id AND ekleyen_id = ?) AS benim_kaynak_sayisi
         FROM kurslar k
         JOIN universiteler u ON u.id = k.universite_id
         JOIN fakulteler f ON f.id = k.fakulte_id
         JOIN bolumler b ON b.id = k.bolum_id
         WHERE k.ekleyen_id=? OR EXISTS (SELECT 1 FROM kaynaklar ka WHERE ka.kurs_id=k.id AND ka.ekleyen_id=?) OR EXISTS (SELECT 1 FROM ders_aciklamalari da WHERE da.kurs_id=k.id AND da.ogrenci_id=?)
         ORDER BY k.olusturma_tarihi DESC'
    );
    $sorgu->execute(array_fill(0,4,$kullanici['id']));
    basariYanit($sorgu->fetchAll());
}

// ============================================================
// KURS LİSTESİ (Filtreleme ile)
// ============================================================
elseif ($yontem === 'GET') {
    $pdo = baglan();

    $sql = 'SELECT k.id, k.ders_adi, k.ders_kodu, k.sinif, k.tur,
                   u.ad AS universite_adi, f.ad AS fakulte_adi, b.ad AS bolum_adi,
                   k.universite_id, k.fakulte_id, k.bolum_id,
                   (SELECT COUNT(*) FROM kaynaklar WHERE kurs_id = k.id) AS kaynak_sayisi
            FROM kurslar k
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
        $sql .= ' AND k.sinif = ?';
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
    $dersAdi      = trim($veri['ders_adi']);
    $dersKodu     = trim($veri['ders_kodu']);
    $sinif        = guvenliInt($veri['sinif']);
    $tur          = in_array($veri['tur'], ['zorunlu', 'secmeli']) ? $veri['tur'] : 'zorunlu';
    $dersAciklama = trim($veri['ders_aciklamasi'] ?? '');

    // Kaynak bilgileri (opsiyonel)
    $kaynakTur    = $veri['kaynak_turu'] ?? '';
    $kaynakLink   = ubUrl($veri,'kaynak_link',false);
    $kaynakAcik   = trim($veri['kaynak_aciklamasi'] ?? '');

    $pdo = baglan();

    $hierarchy=ubDepartment($pdo,$bolumId);
    if ((int)$hierarchy['university_id']!==$universiteId || (int)$hierarchy['faculty_id']!==$fakulteId)
        hataYanit('Üniversite, fakülte ve bölüm eşleşmiyor.',400,'invalid_hierarchy');
    if ($sinif<1 || $sinif>4) hataYanit('Geçersiz sınıf.',400,'invalid_year');

    // Aynı bölüm/sınıf/kod veya ad var mı? (Birleştirme mantığı)
    $mevcutSorgu = $pdo->prepare(
        'SELECT id, durum, ekleyen_id FROM kurslar
         WHERE bolum_id = ? AND sinif = ? AND (ders_adi = ? OR ders_kodu = ?)
         LIMIT 1'
    );
    $mevcutSorgu->execute([$bolumId, $sinif, $dersAdi, $dersKodu]);
    $mevcutKurs = $mevcutSorgu->fetch();

    $pdo->beginTransaction();

    try {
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
                $sinif, $tur, $dersAciklama, $kullanici['id']
            ]);
            $kursId = (int) $pdo->lastInsertId();
            $birlestirildi = false;
        }

        // Kaynak ekle (varsa)
        if ($kaynakLink && in_array($kaynakTur, ['Media', 'Article'])) {
            $kaynak = $pdo->prepare(
                'INSERT INTO kaynaklar (kurs_id, tur, link, aciklama, ekleyen_id)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $kaynak->execute([$kursId, $kaynakTur, $kaynakLink, $kaynakAcik, $kullanici['id']]);
        }

        // Öğrenci açıklaması ekle (varsa)
        if ($dersAciklama && $birlestirildi) {
            // Birleştirme durumunda açıklamayı ayrı tabloya kaydet
            $aciklama = $pdo->prepare(
                'INSERT INTO ders_aciklamalari (kurs_id, ogrenci_id, aciklama) VALUES (?, ?, ?)'
            );
            $aciklama->execute([$kursId, $kullanici['id'], $dersAciklama]);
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
    $guncelle = $pdo->prepare('UPDATE kurslar SET durum = ? WHERE id = ?');
    $guncelle->execute([$veri['durum'], $id]);

    if ($guncelle->rowCount() === 0) hataYanit('Kurs bulunamadı.', 404);

    basariYanit(null, 'Kurs durumu güncellendi.');
}

// Student can edit only their own unpublished course submission.
elseif ($yontem === 'PUT' && $id > 0 && $islem === 'own') {
    $u=kullaniciDogrula();$data=istekVerisiAl();
    $name=ubText($data,'ders_adi',200);$code=ubText($data,'ders_kodu',50);
    $year=ubId($data['sinif'] ?? null);$type=$data['tur'] ?? '';
    $description=ubText($data,'ders_aciklamasi',10000,false);
    if ($year>4 || !in_array($type,['zorunlu','secmeli'],true)) hataYanit('Geçersiz kurs bilgileri.',400,'invalid_field');
    $pdo=baglan();
    $q=$pdo->prepare("UPDATE kurslar SET ders_adi=?,ders_kodu=?,sinif=?,tur=?,ders_aciklamasi=?,durum='beklemede'
        WHERE id=? AND ekleyen_id=? AND durum IN ('beklemede','reddedildi')");
    $q->execute([$name,$code,$year,$type,$description,$id,$u['id']]);
    if (!$q->rowCount()) {
        $q=$pdo->prepare("SELECT id FROM kurslar WHERE id=? AND ekleyen_id=? AND durum='beklemede'");
        $q->execute([$id,$u['id']]);
        if (!$q->fetch()) hataYanit('Bu kursu düzenleme yetkiniz yok.',403,'forbidden');
    }
    basariYanit(null,'Kurs yeniden incelemeye gönderildi.');
}

// ============================================================
// KURS BİLGİLERİ GÜNCELLE (Admin)
// ============================================================
elseif ($yontem === 'PUT' && $id > 0) {
    adminKontrol();

    $veri = istekVerisiAl();
    $pdo = baglan();

    $q=$pdo->prepare('SELECT universite_id,fakulte_id,bolum_id FROM kurslar WHERE id=?');$q->execute([$id]);$old=$q->fetch();
    if (!$old) hataYanit('Kurs bulunamadı.',404,'not_found');
    $dept=ubDepartment($pdo,ubId($veri['bolum_id'] ?? $old['bolum_id']));
    if ((int)$dept['university_id']!==ubId($veri['universite_id'] ?? $old['universite_id']) ||
        (int)$dept['faculty_id']!==ubId($veri['fakulte_id'] ?? $old['fakulte_id']))
        hataYanit('Üniversite, fakülte ve bölüm eşleşmiyor.',400,'invalid_hierarchy');

    // Güncellenebilir alanlar
    $guncellenmisAlanlar = [];
    $params = [];

    if (isset($veri['ders_adi']) && trim($veri['ders_adi'])) {
        $guncellenmisAlanlar[] = 'ders_adi = ?';
        $params[] = trim($veri['ders_adi']);
    }
    if (isset($veri['ders_kodu']) && trim($veri['ders_kodu'])) {
        $guncellenmisAlanlar[] = 'ders_kodu = ?';
        $params[] = trim($veri['ders_kodu']);
    }
    if (isset($veri['sinif'])) {
        $guncellenmisAlanlar[] = 'sinif = ?';
        $params[] = guvenliInt($veri['sinif']);
    }
    if (isset($veri['tur']) && in_array($veri['tur'], ['zorunlu', 'secmeli'])) {
        $guncellenmisAlanlar[] = 'tur = ?';
        $params[] = $veri['tur'];
    }
    if (isset($veri['ders_aciklamasi'])) {
        $guncellenmisAlanlar[] = 'ders_aciklamasi = ?';
        $params[] = trim($veri['ders_aciklamasi']);
    }
    if (isset($veri['universite_id'])) {
        $guncellenmisAlanlar[] = 'universite_id = ?';
        $params[] = guvenliInt($veri['universite_id']);
    }
    if (isset($veri['fakulte_id'])) {
        $guncellenmisAlanlar[] = 'fakulte_id = ?';
        $params[] = guvenliInt($veri['fakulte_id']);
    }
    if (isset($veri['bolum_id'])) {
        $guncellenmisAlanlar[] = 'bolum_id = ?';
        $params[] = guvenliInt($veri['bolum_id']);
    }

    if (empty($guncellenmisAlanlar)) hataYanit('Güncellenecek alan bulunamadı.');

    $params[] = $id;
    $sql = 'UPDATE kurslar SET ' . implode(', ', $guncellenmisAlanlar) . ' WHERE id = ?';
    $pdo->prepare($sql)->execute($params);

    basariYanit(null, 'Kurs güncellendi.');
}

// ============================================================
// KURS SİL (Admin)
// ============================================================
elseif ($yontem === 'DELETE' && $id > 0) {
    adminKontrol();

    $pdo = baglan();
    $sil = $pdo->prepare('DELETE FROM kurslar WHERE id = ?');
    $sil->execute([$id]);

    if ($sil->rowCount() === 0) hataYanit('Kurs bulunamadı.', 404);

    basariYanit(null, 'Kurs silindi.');
}

else {
    hataYanit('Geçersiz istek.', 400);
}
