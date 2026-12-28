<?php
require_once __DIR__.'/../services/program.php';
// Üniversite, Fakülte, Bölüm API'si
// GET    /api/universiteler.php              → Tüm üniversiteleri listele
// POST   /api/universiteler.php              → Yeni üniversite ekle (admin)
// DELETE /api/universiteler.php?id=X        → Üniversite sil (admin)
//
// GET    /api/universiteler.php?islem=fakulteler&universite_id=X → Fakülteleri listele
// POST   /api/universiteler.php?islem=fakulteler               → Fakülte ekle (admin)
// DELETE /api/universiteler.php?islem=fakulteler&id=X          → Fakülte sil (admin)
//
// GET    /api/universiteler.php?islem=bolumler&fakulte_id=X    → Bölümleri listele
// POST   /api/universiteler.php?islem=bolumler                 → Bölüm ekle (admin)
// DELETE /api/universiteler.php?islem=bolumler&id=X            → Bölüm sil (admin)

require_once __DIR__ . '/../middleware/yardimci.php';

baslikAyarla();

$islem  = $_GET['islem'] ?? 'universiteler';
$yontem = $_SERVER['REQUEST_METHOD'];

// ============================================================
// ÜNİVERSİTELER
// ============================================================
if ($islem === 'universiteler' || $islem === '') {

    if ($yontem === 'GET') {
        $pdo = baglan();

        // Her üniversitedeki onaylı kurs sayısı ile birlikte listele
        $sorgu = $pdo->query(
            'SELECT u.id, u.ad, u.sehir,
                    COUNT(DISTINCT k.id) AS kurs_sayisi,
                    COUNT(DISTINCT f.id) AS fakulte_sayisi
             FROM universiteler u
             LEFT JOIN fakulteler f ON f.universite_id = u.id
             LEFT JOIN kurslar k ON k.universite_id = u.id AND k.durum = "onaylandi"
             GROUP BY u.id
             ORDER BY u.ad ASC'
        );

        basariYanit($sorgu->fetchAll());

    } elseif ($yontem === 'POST') {
        // Admin yetkisi gerekli
        adminKontrol();

        $veri = istekVerisiAl();
        bosKontrol($veri, ['ad', 'sehir']);

        $pdo = baglan();
        $pdo->prepare('INSERT INTO universiteler (ad, sehir) VALUES (?, ?)')
            ->execute([trim($veri['ad']), trim($veri['sehir'])]);

        $yeniId = (int) $pdo->lastInsertId();
        basariYanit(['id' => $yeniId, 'ad' => $veri['ad'], 'sehir' => $veri['sehir']], 'Üniversite eklendi.', 201);

    } elseif ($yontem === 'DELETE') {
        adminKontrol();

        $id = guvenliInt($_GET['id'] ?? 0);
        if (!$id) hataYanit('Geçersiz ID.');

        $pdo = baglan();
        // Preserve referenced academic records instead of cascading through catalog content.
        $q=$pdo->prepare('SELECT 1 FROM fakulteler WHERE universite_id=? LIMIT 1');$q->execute([$id]);
        if ($q->fetchColumn()) hataYanit('Bağlı fakülte kaydı nedeniyle silinemez.',409,'referenced_record');
        $q=$pdo->prepare('SELECT 1 FROM kurslar WHERE universite_id=? LIMIT 1');$q->execute([$id]);
        if ($q->fetchColumn()) hataYanit('Bağlı ders kaydı nedeniyle silinemez.',409,'referenced_record');
        $q=$pdo->prepare('SELECT 1 FROM instructors WHERE university_id=? LIMIT 1');$q->execute([$id]);
        if ($q->fetchColumn()) hataYanit('Bağlı öğretim üyesi kaydı nedeniyle silinemez.',409,'referenced_record');
        $q=$pdo->prepare('SELECT 1 FROM community_posts WHERE university_id=? LIMIT 1');$q->execute([$id]);
        if ($q->fetchColumn()) hataYanit('Bağlı topluluk gönderisi kaydı nedeniyle silinemez.',409,'referenced_record');
        $q=$pdo->prepare('DELETE FROM universiteler WHERE id=?');$q->execute([$id]);
        if (!$q->rowCount()) hataYanit('Kayıt bulunamadı.',404,'not_found');
        basariYanit(null, 'Üniversite silindi.');

    } else {
        hataYanit('Desteklenmeyen HTTP yöntemi.', 405);
    }

// ============================================================
// FAKÜLTELER
// ============================================================
} elseif ($islem === 'fakulteler') {

    if ($yontem === 'GET') {
        $pdo = baglan();
        $universiteId = guvenliInt($_GET['universite_id'] ?? 0);

        if ($universiteId) {
            $sorgu = $pdo->prepare(
                'SELECT f.id, f.ad, f.universite_id,
                        COUNT(DISTINCT b.id) AS bolum_sayisi
                 FROM fakulteler f
                 LEFT JOIN bolumler b ON b.fakulte_id = f.id
                 WHERE f.universite_id = ?
                 GROUP BY f.id
                 ORDER BY f.ad ASC'
            );
            $sorgu->execute([$universiteId]);
        } else {
            // Tüm fakülteler (admin paneli için)
            $sorgu = $pdo->query(
                'SELECT f.id, f.ad, f.universite_id, u.ad AS universite_adi
                 FROM fakulteler f
                 JOIN universiteler u ON u.id = f.universite_id
                 ORDER BY u.ad ASC, f.ad ASC'
            );
        }

        basariYanit($sorgu->fetchAll());

    } elseif ($yontem === 'POST') {
        adminKontrol();

        $veri = istekVerisiAl();
        bosKontrol($veri, ['ad', 'universite_id']);

        $pdo = baglan();

        // Üniversite varlık kontrolü
        $kontrol = $pdo->prepare('SELECT id FROM universiteler WHERE id = ?');
        $kontrol->execute([guvenliInt($veri['universite_id'])]);
        if (!$kontrol->fetch()) hataYanit('Belirtilen üniversite bulunamadı.');

        $pdo->prepare('INSERT INTO fakulteler (ad, universite_id) VALUES (?, ?)')
            ->execute([trim($veri['ad']), guvenliInt($veri['universite_id'])]);

        $yeniId = (int) $pdo->lastInsertId();
        basariYanit(['id' => $yeniId], 'Fakülte eklendi.', 201);

    } elseif ($yontem === 'DELETE') {
        adminKontrol();

        $id = guvenliInt($_GET['id'] ?? 0);
        if (!$id) hataYanit('Geçersiz ID.');

        $pdo = baglan();
        // Preserve referenced academic records instead of cascading through catalog content.
        $q=$pdo->prepare('SELECT 1 FROM bolumler WHERE fakulte_id=? LIMIT 1');$q->execute([$id]);
        if ($q->fetchColumn()) hataYanit('Bağlı bölüm kaydı nedeniyle silinemez.',409,'referenced_record');
        $q=$pdo->prepare('SELECT 1 FROM kurslar WHERE fakulte_id=? LIMIT 1');$q->execute([$id]);
        if ($q->fetchColumn()) hataYanit('Bağlı ders kaydı nedeniyle silinemez.',409,'referenced_record');
        $q=$pdo->prepare('DELETE FROM fakulteler WHERE id=?');$q->execute([$id]);
        if (!$q->rowCount()) hataYanit('Kayıt bulunamadı.',404,'not_found');
        basariYanit(null, 'Fakülte silindi.');

    } else {
        hataYanit('Desteklenmeyen HTTP yöntemi.', 405);
    }

// ============================================================
// BÖLÜMLER
// ============================================================
} elseif ($islem === 'bolumler') {

    if ($yontem === 'GET') {
        $pdo = baglan();
        $fakulteId = guvenliInt($_GET['fakulte_id'] ?? 0);

        if ($fakulteId) {
            $sorgu = $pdo->prepare(
                'SELECT b.id, b.ad, b.fakulte_id,
                        COUNT(DISTINCT k.id) AS kurs_sayisi
                 FROM bolumler b
                 LEFT JOIN kurslar k ON k.bolum_id = b.id AND k.durum = "onaylandi"
                 WHERE b.fakulte_id = ?
                 GROUP BY b.id
                 ORDER BY b.ad ASC'
            );
            $sorgu->execute([$fakulteId]);
        } else {
            // Tüm bölümler (admin paneli için)
            $sorgu = $pdo->query(
                'SELECT b.id, b.ad, b.fakulte_id, f.ad AS fakulte_adi, u.ad AS universite_adi
                 FROM bolumler b
                 JOIN fakulteler f ON f.id = b.fakulte_id
                 JOIN universiteler u ON u.id = f.universite_id
                 ORDER BY u.ad ASC, f.ad ASC, b.ad ASC'
            );
        }

        $rows=$sorgu->fetchAll();
        foreach ($rows as $i=>$row) $rows[$i]['program_years']=ubProgramYears($row['ad'],(int)$row['id']);
        basariYanit($rows);

    } elseif ($yontem === 'POST') {
        adminKontrol();

        $veri = istekVerisiAl();
        bosKontrol($veri, ['ad', 'fakulte_id']);

        $pdo = baglan();

        // Fakülte varlık kontrolü
        $kontrol = $pdo->prepare('SELECT id FROM fakulteler WHERE id = ?');
        $kontrol->execute([guvenliInt($veri['fakulte_id'])]);
        if (!$kontrol->fetch()) hataYanit('Belirtilen fakülte bulunamadı.');

        $pdo->prepare('INSERT INTO bolumler (ad, fakulte_id) VALUES (?, ?)')
            ->execute([trim($veri['ad']), guvenliInt($veri['fakulte_id'])]);

        $yeniId = (int) $pdo->lastInsertId();
        basariYanit(['id' => $yeniId], 'Bölüm eklendi.', 201);

    } elseif ($yontem === 'DELETE') {
        adminKontrol();

        $id = guvenliInt($_GET['id'] ?? 0);
        if (!$id) hataYanit('Geçersiz ID.');

        $pdo = baglan();
        // Preserve referenced academic records instead of cascading through catalog content.
        $q=$pdo->prepare('SELECT 1 FROM kurslar WHERE bolum_id=? LIMIT 1');$q->execute([$id]);
        if ($q->fetchColumn()) hataYanit('Bağlı ders kaydı nedeniyle silinemez.',409,'referenced_record');
        $q=$pdo->prepare('SELECT 1 FROM student_profiles WHERE department_id=? LIMIT 1');$q->execute([$id]);
        if ($q->fetchColumn()) hataYanit('Bağlı öğrenci profili kaydı nedeniyle silinemez.',409,'referenced_record');
        $q=$pdo->prepare('SELECT 1 FROM mentor_profiles WHERE alumni_department_id=? LIMIT 1');$q->execute([$id]);
        if ($q->fetchColumn()) hataYanit('Bağlı mentor profili kaydı nedeniyle silinemez.',409,'referenced_record');
        $q=$pdo->prepare('SELECT 1 FROM mentorship_eligibility WHERE department_id=? LIMIT 1');$q->execute([$id]);
        if ($q->fetchColumn()) hataYanit('Bağlı mentorluk kaydı kaydı nedeniyle silinemez.',409,'referenced_record');
        $q=$pdo->prepare('SELECT 1 FROM community_posts WHERE department_id=? LIMIT 1');$q->execute([$id]);
        if ($q->fetchColumn()) hataYanit('Bağlı topluluk gönderisi kaydı nedeniyle silinemez.',409,'referenced_record');
        $q=$pdo->prepare('DELETE FROM bolumler WHERE id=?');$q->execute([$id]);
        if (!$q->rowCount()) hataYanit('Kayıt bulunamadı.',404,'not_found');
        basariYanit(null, 'Bölüm silindi.');

    } else {
        hataYanit('Desteklenmeyen HTTP yöntemi.', 405);
    }

} else {
    hataYanit('Geçersiz işlem.', 404);
}
