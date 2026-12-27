<?php
// Yorumlar ve İstatistikler API'si
// GET    /api/yorumlar.php              → Tüm yorumları getir
// POST   /api/yorumlar.php              → Yorum ekle
// DELETE /api/yorumlar.php?id=X        → Yorum sil (admin)
// GET    /api/yorumlar.php?islem=istatistik → Site istatistikleri

require_once __DIR__ . '/../middleware/yardimci.php';

baslikAyarla();

$islem  = $_GET['islem'] ?? '';
$id     = guvenliInt($_GET['id'] ?? 0);
$yontem = $_SERVER['REQUEST_METHOD'];

// ============================================================
// İSTATİSTİKLER
// ============================================================
if ($yontem === 'GET' && $islem === 'istatistik') {
    $pdo = baglan();

    // Onaylı kurs sayısı
    $kursSayisi = $pdo->query('SELECT COUNT(*) FROM kurslar WHERE durum = "onaylandi"')->fetchColumn();

    // Toplam bölüm sayısı
    $bolumSayisi = $pdo->query('SELECT COUNT(*) FROM bolumler')->fetchColumn();

    // Toplam üniversite sayısı
    $universiteSayisi = $pdo->query('SELECT COUNT(*) FROM universiteler')->fetchColumn();

    // Site puanı (yorumların ortalaması veya ayardan)
    $puan = $pdo->query('SELECT AVG(puan) FROM yorumlar')->fetchColumn();
    if (!$puan) {
        $ayarSorgu = $pdo->prepare('SELECT deger FROM site_ayarlari WHERE anahtar = "site_puani"');
        $ayarSorgu->execute();
        $puan = $ayarSorgu->fetchColumn() ?: '0';
    }

    basariYanit([
        'kurs_sayisi'       => (int) $kursSayisi,
        'bolum_sayisi'      => (int) $bolumSayisi,
        'universite_sayisi' => (int) $universiteSayisi,
        'site_puani'        => round((float) $puan, 1),
        'yorum_sayisi'       => (int) $pdo->query('SELECT COUNT(*) FROM yorumlar')->fetchColumn(),
    ]);
}

// ============================================================
// YORUMLARI LİSTELE
// ============================================================
elseif ($yontem === 'GET') {
    $pdo = baglan();

    $sorgu = $pdo->query(
        'SELECT id, kullanici_adi, puan, yorum, olusturma_tarihi
         FROM yorumlar
         ORDER BY olusturma_tarihi DESC'
    );

    basariYanit($sorgu->fetchAll());
}

// ============================================================
// YORUM EKLE
// ============================================================
elseif ($yontem === 'POST') {
    $veri = istekVerisiAl();
    bosKontrol($veri, ['kullanici_adi', 'puan', 'yorum']);

    $kullaniciAdi = trim($veri['kullanici_adi']);
    $puan = (int) $veri['puan'];
    $yorum = trim($veri['yorum']);

    // Puan aralık kontrolü
    if ($puan < 1 || $puan > 5) {
        hataYanit('Puan 1 ile 5 arasında olmalıdır.');
    }

    if (strlen($yorum) < 5) {
        hataYanit('Yorum en az 5 karakter olmalıdır.');
    }

    $pdo = baglan();
    $pdo->prepare('INSERT INTO yorumlar (kullanici_adi, puan, yorum) VALUES (?, ?, ?)')
        ->execute([$kullaniciAdi, $puan, $yorum]);

    $yeniId = (int) $pdo->lastInsertId();

    basariYanit([
        'id'            => $yeniId,
        'kullanici_adi' => $kullaniciAdi,
        'puan'          => $puan,
        'yorum'         => $yorum,
    ], 'Yorum eklendi.', 201);
}

// ============================================================
// YORUM SİL (Admin)
// ============================================================
elseif ($yontem === 'DELETE' && $id > 0) {
    adminKontrol();

    $pdo = baglan();
    $sil = $pdo->prepare('DELETE FROM yorumlar WHERE id = ?');
    $sil->execute([$id]);

    if ($sil->rowCount() === 0) hataYanit('Yorum bulunamadı.', 404);

    basariYanit(null, 'Yorum silindi.');
}

else {
    hataYanit('Geçersiz istek.', 400);
}
