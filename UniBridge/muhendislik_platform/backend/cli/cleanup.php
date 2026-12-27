<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require_once __DIR__.'/../config/veritabani.php';
try {
    $pdo=baglan();
    $s=$pdo->prepare('DELETE FROM auth_rate_limits WHERE window_start<?');$s->execute([time()-86400]);
    echo 'Rate-limit rows removed: '.$s->rowCount().PHP_EOL;
    $s=$pdo->prepare('DELETE FROM oturumlar WHERE son_kullanim<=UTC_TIMESTAMP() OR olusturma_tarihi<=?');
    $s->execute([gmdate('Y-m-d H:i:s',time()-TOKEN_MAX_AGE)]);
    echo 'Expired sessions removed: '.$s->rowCount().PHP_EOL;
} catch(Throwable $e) { fwrite(STDERR,$e->getMessage().PHP_EOL);exit(1); }
