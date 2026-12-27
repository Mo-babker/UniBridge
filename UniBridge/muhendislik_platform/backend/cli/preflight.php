<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require_once __DIR__.'/../config/veritabani.php';
try {
    $pdo=baglan();
    $checks=[
        'inconsistent_course_hierarchy'=>"SELECT COUNT(*) FROM kurslar k JOIN bolumler b ON b.id=k.bolum_id JOIN fakulteler f ON f.id=b.fakulte_id WHERE k.fakulte_id<>f.id OR k.universite_id<>f.universite_id",
        'duplicate_department_course_codes'=>"SELECT COUNT(*) FROM (SELECT bolum_id,ders_kodu FROM kurslar GROUP BY bolum_id,ders_kodu HAVING COUNT(*)>1) duplicates",
        'vote_counter_mismatch'=>"SELECT COUNT(*) FROM kaynaklar r WHERE r.begeni<>(SELECT COUNT(*) FROM kaynak_oylari v WHERE v.kaynak_id=r.id AND v.oy_turu='like') OR r.begenmeme<>(SELECT COUNT(*) FROM kaynak_oylari v WHERE v.kaynak_id=r.id AND v.oy_turu='dislike')",
        'legacy_plaintext_sessions'=>"SELECT COUNT(*) FROM oturumlar WHERE token NOT LIKE 'sha256:%'",
        'default_seed_admins'=>null,
    ];
    foreach($checks as $name=>$sql) {
        // Default-hash check uses a prepared parameter below; avoid PHP dollar interpolation.
        if ($name==='default_seed_admins') {
            $s=$pdo->prepare("SELECT COUNT(*) FROM kullanicilar WHERE rol='admin' AND sifre=?");
            $s->execute(['$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi']);
            echo $name.': '.$s->fetchColumn().PHP_EOL;
        } else echo $name.': '.$pdo->query($sql)->fetchColumn().PHP_EOL;
    }
} catch(Throwable $e) { fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1); }
