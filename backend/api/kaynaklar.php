<?php
// Kaynaklar ve Oylama API'si
// GET    /api/kaynaklar.php?kurs_id=X          → Kursun kaynaklarını getir
// POST   /api/kaynaklar.php                     → Yeni kaynak ekle (giriş gerekli)
// PUT    /api/kaynaklar.php?id=X                → Kaynağı güncelle (admin)
// DELETE /api/kaynaklar.php?id=X               → Kaynağı sil (admin)
// POST   /api/kaynaklar.php?islem=oy&id=X      → Kaynak oyla (giriş gerekli)

require_once __DIR__ . '/../services/peer.php';

baslikAyarla();

$islem  = $_GET['islem'] ?? '';
$id     = guvenliInt($_GET['id'] ?? 0);
$yontem = $_SERVER['REQUEST_METHOD'];

// Restoring a hidden resource always returns it to review.
if ($id>0 && ($yontem==='DELETE' || ($yontem==='PUT' && $islem==='restore'))) {
    adminKontrol();
    $restore=$yontem==='PUT';
    $revision=ubId(istekVerisiAl()['revision']??null);
    $pdo=baglan();
    $pdo->beginTransaction();
    try {
        if (!peerOne($pdo,'SELECT id FROM kaynaklar WHERE id=? FOR UPDATE',[$id])) {
            $pdo->rollBack(); hataYanit('Kaynak bulunamadı.',404,'not_found');
        }
        peerEnsureResourceMeta($pdo,$id);
        $condition=$restore?"status='hidden'":"status<>'hidden'";
        if (!peerExec($pdo,"UPDATE peer_resource_details SET status=?,revision=revision+1 WHERE resource_id=? AND revision=? AND $condition",[$restore?'pending':'hidden',$id,$revision])) {
            $pdo->rollBack(); hataYanit('Kaynak değişti.',409,'stale_content');
        }
        $pdo->commit();
    } catch(Throwable $e) { if($pdo->inTransaction())$pdo->rollBack(); throw $e; }
    basariYanit(null);
}

// ============================================================
// KAYNAKLARI LİSTELE
// ============================================================
if ($yontem === 'GET') {
    $kursId = guvenliInt($_GET['kurs_id'] ?? 0);
    if (!$kursId) hataYanit('kurs_id parametresi gereklidir.');

    $pdo = baglan();

    $actor = istegeBagliKullanici();
    $guard=$pdo->prepare('SELECT durum,ekleyen_id FROM kurslar WHERE id=?');
    $guard->execute([$kursId]);$course=$guard->fetch();
    if (!$course || ($course['durum']!=='onaylandi' && (!$actor || ($actor['rol']!=='admin' && (int)$course['ekleyen_id']!==$actor['id']))))
        hataYanit('Kurs bulunamadı.',404,'not_found');

    $sorgu = $pdo->prepare(
        'SELECT ka.id, ka.tur, ka.link, ka.aciklama, ka.begeni, ka.begenmeme,
                ka.ekleyen_id, kul.ad_soyad AS ekleyen_adi
         FROM kaynaklar ka
         LEFT JOIN kullanicilar kul ON kul.id = ka.ekleyen_id
         LEFT JOIN peer_resource_details d ON d.resource_id=ka.id
         WHERE ka.kurs_id = ? AND COALESCE(d.status,\'approved\')=\'approved\'
         ORDER BY ka.begeni DESC, ka.olusturma_tarihi DESC'
    );
    $sorgu->execute([$kursId]);
    $kaynaklar = $sorgu->fetchAll();

    // Only authenticated identity can read its own vote.
    $oyMap = [];
    $oylayan = $actor ? 'user_' . $actor['id'] : null;

    if ($oylayan) {
        $kaynak_idler = array_column($kaynaklar, 'id');
        if (!empty($kaynak_idler)) {
            $yerpaylasimlari = implode(',', array_fill(0, count($kaynak_idler), '?'));
            $oylarSorgu = $pdo->prepare(
                "SELECT kaynak_id, oy_turu FROM kaynak_oylari
                 WHERE oylayan_kimlik = ? AND kaynak_id IN ($yerpaylasimlari)"
            );
            $oylarSorgu->execute(array_merge([$oylayan], $kaynak_idler));
            foreach ($oylarSorgu->fetchAll() as $oy) {
                $oyMap[$oy['kaynak_id']] = $oy['oy_turu'];
            }
        }
    }

    // Her kaynağa kullanıcı oyunu ekle
    foreach ($kaynaklar as &$kaynak) {
        $kaynak['kullanici_oyu'] = $oyMap[$kaynak['id']] ?? null;
    }

    basariYanit($kaynaklar);
}

// ============================================================
// OY VER (Beğen / Beğenme)
// ============================================================
elseif ($yontem === 'POST' && $islem === 'oy' && $id > 0) {
    $veri = istekVerisiAl();

    if (!isset($veri['oy_turu']) || !in_array($veri['oy_turu'], ['like', 'dislike'])) {
        hataYanit('Geçersiz oy türü. "like" veya "dislike" olmalıdır.');
    }

    $oyTuru = $veri['oy_turu'];

    $kullanici = kullaniciDogrula();
    $oylayanKimlik = 'user_' . $kullanici['id'];
    $pdo = baglan();
    $pdo->beginTransaction();
    try {
        // Serialize all mutations on the resource before reading the previous vote.
        $kaynakSorgu = $pdo->prepare('SELECT ka.id FROM kaynaklar ka JOIN kurslar k ON k.id=ka.kurs_id LEFT JOIN peer_resource_details d ON d.resource_id=ka.id WHERE ka.id=? AND k.durum="onaylandi" AND COALESCE(d.status,"approved")="approved" FOR UPDATE');
        $kaynakSorgu->execute([$id]);
        if (!$kaynakSorgu->fetch()) {
            $pdo->rollBack();
            hataYanit('Kaynak bulunamadı.', 404, 'not_found');
        }
        $mevcutOySorgu = $pdo->prepare('SELECT id,oy_turu FROM kaynak_oylari WHERE kaynak_id=? AND oylayan_kimlik=? FOR UPDATE');
        $mevcutOySorgu->execute([$id,$oylayanKimlik]);
        $mevcutOy = $mevcutOySorgu->fetch();
        if ($mevcutOy) {
            if ($mevcutOy['oy_turu'] === $oyTuru) {
                // Aynı oya tekrar basıldı → oyu kaldır
                $pdo->prepare('DELETE FROM kaynak_oylari WHERE id = ?')
                    ->execute([$mevcutOy['id']]);

                if ($oyTuru === 'like') {
                    $pdo->prepare('UPDATE kaynaklar SET begeni = GREATEST(begeni - 1, 0) WHERE id = ?')
                        ->execute([$id]);
                } else {
                    $pdo->prepare('UPDATE kaynaklar SET begenmeme = GREATEST(begenmeme - 1, 0) WHERE id = ?')
                        ->execute([$id]);
                }
                $sonucOy = null;
            } else {
                // Farklı oy türüne geçiş
                $pdo->prepare('UPDATE kaynak_oylari SET oy_turu = ? WHERE id = ?')
                    ->execute([$oyTuru, $mevcutOy['id']]);

                if ($oyTuru === 'like') {
                    $pdo->prepare('UPDATE kaynaklar SET begeni = begeni + 1, begenmeme = GREATEST(begenmeme - 1, 0) WHERE id = ?')
                        ->execute([$id]);
                } else {
                    $pdo->prepare('UPDATE kaynaklar SET begenmeme = begenmeme + 1, begeni = GREATEST(begeni - 1, 0) WHERE id = ?')
                        ->execute([$id]);
                }
                $sonucOy = $oyTuru;
            }
        } else {
            // İlk kez oy veriliyor
            $pdo->prepare('INSERT INTO kaynak_oylari (kaynak_id, oylayan_kimlik, oy_turu) VALUES (?, ?, ?)')
                ->execute([$id, $oylayanKimlik, $oyTuru]);

            if ($oyTuru === 'like') {
                $pdo->prepare('UPDATE kaynaklar SET begeni = begeni + 1 WHERE id = ?')->execute([$id]);
            } else {
                $pdo->prepare('UPDATE kaynaklar SET begenmeme = begenmeme + 1 WHERE id = ?')->execute([$id]);
            }
            $sonucOy = $oyTuru;
        }

        // Güncel sayıları getir
        $guncelSorgu = $pdo->prepare('SELECT begeni, begenmeme FROM kaynaklar WHERE id = ?');
        $guncelSorgu->execute([$id]);
        $guncel = $guncelSorgu->fetch();

        $pdo->commit();

        basariYanit([
            'kaynak_id'      => $id,
            'begeni'         => (int)$guncel['begeni'],
            'begenmeme'      => (int)$guncel['begenmeme'],
            'kullanici_oyu'  => $sonucOy,
        ], 'Oy kaydedildi.');

    } catch (Exception $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// ============================================================
// YENİ KAYNAK EKLE
// ============================================================
elseif ($yontem === 'POST') {
    $kullanici = kullaniciDogrula();

    $veri = istekVerisiAl();
    bosKontrol($veri, ['kurs_id', 'tur', 'link']);

    $kursId = guvenliInt($veri['kurs_id']);
    $tur    = in_array($veri['tur'], ['Media', 'Article']) ? $veri['tur'] : null;
    $link   = ubUrl($veri,'link');
    $aciklama = ubText($veri,'aciklama',3500,false) ?? '';

    if (!$tur) hataYanit('Geçersiz kaynak türü. "Media" veya "Article" olmalıdır.');

    $pdo = baglan();

    // Kursun var olup olmadığını kontrol et
    $kontrolSorgu = $pdo->prepare('SELECT id FROM kurslar WHERE id = ? AND durum = "onaylandi"');
    $kontrolSorgu->execute([$kursId]);
    if (!$kontrolSorgu->fetch()) hataYanit('Kurs bulunamadı.', 404);

    $pdo->beginTransaction();
    try {
        peerCheckLink($pdo,$kursId,$link);
        $ekle=$pdo->prepare('INSERT INTO kaynaklar(kurs_id,tur,link,aciklama,ekleyen_id) VALUES(?,?,?,?,?)');
        $ekle->execute([$kursId,$tur,$link,$aciklama,$kullanici['id']]);
        $id=(int)$pdo->lastInsertId();
        peerResourceMetadata($pdo,$id,$tur==='Media'?'video':'article',mb_substr_safe($aciklama ?: $link,200));
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    basariYanit(['id'=>$id,'status'=>'pending'],'Kaynak incelemeye gönderildi.',201);
}

// ============================================================
// KAYNAK GÜNCELLE (Admin)
// ============================================================
elseif ($yontem === 'PUT' && $id > 0) {
    adminKontrol();

    $veri = istekVerisiAl();
    $pdo = baglan();

    $alanlar = [];
    $params = [];

    if (isset($veri['tur']) && in_array($veri['tur'], ['Media', 'Article'])) {
        $alanlar[] = 'tur = ?';
        $params[] = $veri['tur'];
    }
    if (isset($veri['link'])) {
        $alanlar[] = 'link = ?';
        $params[] = ubUrl($veri,'link');
    }
    if (isset($veri['aciklama'])) {
        $alanlar[] = 'aciklama = ?';
        $params[] = trim($veri['aciklama']);
    }

    if (empty($alanlar)) hataYanit('Güncellenecek alan yok.');

    $params[] = $id;
    $pdo->beginTransaction();
    try {
        if (isset($veri['link'])) {
            $row=peerOne($pdo,'SELECT kurs_id FROM kaynaklar WHERE id=?',[$id]);
            if (!$row) { $pdo->rollBack(); hataYanit('Kaynak bulunamadı.',404); }
            peerCheckLink($pdo,(int)$row['kurs_id'],ubUrl($veri,'link'),$id);
        }
        peerEnsureResourceMeta($pdo,$id);
        $pdo->prepare('UPDATE kaynaklar SET ' . implode(', ', $alanlar) . ' WHERE id = ?')->execute($params);
        // Editing published content requires a new approval. Hidden items remain hidden.
        peerExec($pdo,"UPDATE peer_resource_details SET kind=COALESCE(?,kind),
            status=IF(status='hidden','hidden','pending'),revision=revision+1 WHERE resource_id=?",
            [isset($veri['tur'])?($veri['tur']==='Media'?'video':'article'):null,$id]);
        $pdo->commit();
    }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}

    basariYanit(null, 'Kaynak güncellendi.');
}

// ============================================================
// KAYNAK SİL (Admin)
// ============================================================
else {
    hataYanit('Geçersiz istek.', 400);
}
