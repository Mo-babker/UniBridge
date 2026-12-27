<?php
require_once __DIR__ . '/../services/core.php';
baslikAyarla();
$islem=$_GET['islem'] ?? '';
switch ($islem) {
case 'giris':
    ubMethod('POST');
    $data=istekVerisiAl();
    $identity=ubText($data,'email',150);
    $password=ubText($data,'sifre',255);
    if (str_contains($data['sifre'],chr(0))) hataYanit('Geçersiz şifre.',400,'invalid_password');
    // Preserve password whitespace exactly; ubText is only used to validate above.
    $password=$data['sifre'];
    $pdo=baglan();
    ubRateLimit($pdo,'login',$identity);
    // Prefer exact email; student IDs remain a fallback if no account uses that email.
    $s=$pdo->prepare('SELECT id,ad_soyad,email,sifre,rol,ogrenci_no FROM kullanicilar WHERE email=? OR ogrenci_no=? ORDER BY (email=?) DESC LIMIT 1');
    $s->execute([$identity,$identity,$identity]); $u=$s->fetch();
    if (!$u || !password_verify($password,$u['sifre'])) hataYanit('E-posta veya şifre hatalı!',401,'invalid_credentials');
    // Known distributed legacy admin seed is never accepted for administrative login.
    if ($u['rol']==='admin' && in_array($password,['password','admin123'],true))
        hataYanit('Yönetici şifresi güvenli şekilde yenilenmelidir.',403,'admin_reset_required');
    $pdo->beginTransaction();
    try {
        $lock=$pdo->prepare('SELECT sifre FROM kullanicilar WHERE id=? FOR UPDATE');$lock->execute([$u['id']]);
        $currentHash=$lock->fetchColumn();
        if (!$currentHash || !password_verify($password,$currentHash)) { $pdo->rollBack();hataYanit('E-posta veya şifre hatalı!',401,'invalid_credentials'); }
        $u['sifre']=$currentHash;
        if (password_needs_rehash($u['sifre'],PASSWORD_DEFAULT))
            $pdo->prepare('UPDATE kullanicilar SET sifre=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$u['id']]);
        // Keep existing single-session behavior.
        $pdo->prepare('DELETE FROM oturumlar WHERE kullanici_id=?')->execute([$u['id']]);
        $token=yeniOturum($pdo,(int)$u['id']);
        $view=ubUserView($pdo,$u);
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    basariYanit(['token'=>$token,'kullanici'=>$view],'Giriş başarılı!');

case 'kayit':
    ubMethod('POST'); $data=istekVerisiAl();
    $name=ubText($data,'ad_soyad',100);
    $email=strtolower(ubText($data,'email',150));
    ubText($data,'sifre',255); $password=$data['sifre'];
    $studentNo=ubText($data,'ogrenci_no',50,false);
    if (!filter_var($email,FILTER_VALIDATE_EMAIL)) hataYanit('Geçersiz e-posta.',400,'invalid_email');
    // bcrypt-compatible limit avoids silent truncation on PHP 8.x defaults.
    if (strlen($password)<10 || strlen($password)>72 || str_contains($password,chr(0))) hataYanit('Şifre 10–72 bayt olmalıdır.',400,'invalid_password');
    $pdo=baglan(); ubRateLimit($pdo,'register',$email);
    $pdo->beginTransaction();
    try {
        $pdo->prepare("INSERT INTO kullanicilar(ad_soyad,email,sifre,rol,ogrenci_no) VALUES(?,?,?,'ogrenci',?)")
            ->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$studentNo]);
        $id=(int)$pdo->lastInsertId(); $token=yeniOturum($pdo,$id);
        $view=ubUserView($pdo,['id'=>$id,'ad_soyad'=>$name,'email'=>$email,'rol'=>'ogrenci','ogrenci_no'=>$studentNo]);
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if ((int)($e->errorInfo[1] ?? 0)===1062) hataYanit('E-posta veya öğrenci numarası zaten kayıtlı.',409,'duplicate_account');
        throw $e;
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    basariYanit(['token'=>$token,'kullanici'=>$view],'Kayıt başarılı!',201);

case 'cikis':
    ubMethod('POST'); $token=tokenAl();
    if ($token) baglan()->prepare('DELETE FROM oturumlar WHERE token=? OR token=?')->execute([tokenHash($token),$token]);
    basariYanit(null,'Çıkış başarılı.');

case 'profil':
    ubMethod('GET');$u=kullaniciDogrula();basariYanit(ubUserView(baglan(),$u));

default:
    hataYanit('Geçersiz işlem parametresi.',404,'not_found');
}
