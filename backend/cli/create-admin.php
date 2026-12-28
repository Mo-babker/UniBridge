<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require_once __DIR__.'/../config/veritabani.php';
try {
    if ($argc<3 || $argc>4 || !filter_var($argv[1],FILTER_VALIDATE_EMAIL) || strlen($argv[1])>150 || trim($argv[2])==='' || strlen($argv[2])>100 ||
        ($argc===4 && $argv[3]!=='--rotate-existing-admin')) {
        throw new RuntimeException('Usage: php create-admin.php email "Full Name" [--rotate-existing-admin]');
    }
    $email=strtolower($argv[1]);$name=trim($argv[2]);$rotate=$argc===4;
    $password=bin2hex(random_bytes(18));
    $pdo=baglan();$pdo->beginTransaction();
    $s=$pdo->prepare('SELECT id,rol FROM kullanicilar WHERE email=? FOR UPDATE');$s->execute([$email]);$u=$s->fetch();
    if ($u) {
        if (!$rotate || $u['rol']!=='admin') throw new RuntimeException('Account already exists; only an existing admin can be explicitly rotated.');
        $pdo->prepare('UPDATE kullanicilar SET sifre=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$u['id']]);
        $pdo->prepare('DELETE FROM oturumlar WHERE kullanici_id=?')->execute([$u['id']]);
    } else {
        if ($rotate) throw new RuntimeException('No existing administrator to rotate.');
        $pdo->prepare("INSERT INTO kullanicilar(ad_soyad,email,sifre,rol) VALUES(?,?,?,'admin')")
            ->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
    }
    $pdo->commit();
    echo "Administrator ready: $email\nGenerated password (shown once): $password\nStore securely. Do not commit or share it.\n";
} catch(Throwable $e) {
    if(isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    fwrite(STDERR,$e->getMessage()."\n");exit(1);
}
