<?php
require_once __DIR__ . '/../config/veritabani.php';

function baslikAyarla(): void {
    ini_set('display_errors','0');
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    header('Vary: Origin');
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (IZIN_VERILEN_DOMAIN !== '' && IZIN_VERILEN_DOMAIN !== '*' && $origin === IZIN_VERILEN_DOMAIN) {
        header('Access-Control-Allow-Origin: ' . IZIN_VERILEN_DOMAIN);
        header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Auth-Token');
    }
    set_exception_handler(function (Throwable $e): void {
        error_log('UniBridge API error: ' . get_class($e) . ' code=' . $e->getCode());
        hataYanit('Sunucu hatası. Lütfen tekrar deneyin.', 500, 'server_error');
    });
    // Uploads are outside the JSON API contract. Resources and evidence use links.
    $mediaType=strtolower(trim(explode(';',$_SERVER['CONTENT_TYPE']??'')[0]));
    if ($mediaType==='multipart/form-data') hataYanit('Dosya yükleme desteklenmiyor.',415,'unsupported_media_type');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

function basariYanit(mixed $veri = null, string $mesaj = 'İşlem başarılı', int $kod = 200): never {
    http_response_code($kod);
    echo json_encode(['basari'=>true,'mesaj'=>$mesaj,'veri'=>$veri], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function hataYanit(string $mesaj, int $kod = 400, string $error = 'invalid_request'): never {
    http_response_code($kod);
    echo json_encode(['basari'=>false,'mesaj'=>$mesaj,'veri'=>null,'error'=>$error], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function istekVerisiAl(): array {
    $govde = file_get_contents('php://input', false, null, 0, 65537);
    if ($govde === false || strlen($govde) > 65536) hataYanit('İstek çok büyük.', 413, 'body_too_large');
    if ($govde === '') return [];
    try {
        $obj = json_decode($govde, false, 32, JSON_THROW_ON_ERROR);
        if (!$obj instanceof stdClass) hataYanit('JSON nesnesi gerekli.', 400, 'invalid_json');
        return (array)$obj;
    } catch (JsonException $e) {
        hataYanit('Geçersiz JSON.', 400, 'invalid_json');
    }
}

function tokenAl(): ?string {
    $headers = function_exists('getallheaders') ? array_change_key_case(getallheaders() ?: [], CASE_LOWER) : [];
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? $headers['authorization'] ?? '';
    $token = null;
    if (preg_match('/^Bearer ([a-f0-9]{64})$/iD', $auth, $m)) $token = $m[1];
    elseif ($auth === '') $token = $_SERVER['HTTP_X_AUTH_TOKEN'] ?? $headers['x-auth-token'] ?? null;
    return is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token) ? $token : null;
}

function tokenHash(string $token): string {
    return 'sha256:' . hash('sha256', $token);
}

function yeniOturum(PDO $pdo, int $id): string {
    $token = bin2hex(random_bytes(32));
    $pdo->prepare('INSERT INTO oturumlar (kullanici_id,token,son_kullanim) VALUES (?,?,?)')
        ->execute([$id,tokenHash($token),gmdate('Y-m-d H:i:s', time()+TOKEN_GECERLILIK)]);
    return $token;
}

// Unauthenticated public routes can call this without turning stale tokens into a 401.
function istegeBagliKullanici(): ?array {
    $token = tokenAl();
    if (!$token) return null;
    $pdo = baglan();
    $hashed = tokenHash($token);
    $s = $pdo->prepare('SELECT o.id AS session_id,o.token AS stored_token,o.olusturma_tarihi,k.id,k.ad_soyad,k.email,k.rol,k.ogrenci_no,k.sifre
        FROM oturumlar o JOIN kullanicilar k ON k.id=o.kullanici_id
        WHERE (o.token=? OR o.token=?) AND o.son_kullanim>UTC_TIMESTAMP() AND o.olusturma_tarihi>?
        LIMIT 1');
    $s->execute([$hashed,$token,gmdate('Y-m-d H:i:s',time()-TOKEN_MAX_AGE)]);
    $u = $s->fetch();
    if (!$u) return null;
    // Never authorize old sessions belonging to the distributed default admin credentials.
    if ($u['rol']==='admin' && hash_equals('$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',$u['sifre'])) return null;
    unset($u['sifre']);
    $expires = min(time()+TOKEN_GECERLILIK, strtotime($u['olusturma_tarihi'] . ' UTC') + TOKEN_MAX_AGE);
    // Upgrade legacy plaintext token on first valid use, with no mass deletion.
    $pdo->prepare('UPDATE oturumlar SET token=?,son_kullanim=? WHERE id=? AND (token=? OR token=?)')
        ->execute([$hashed,gmdate('Y-m-d H:i:s',$expires),$u['session_id'],$u['stored_token'],$hashed]);
    unset($u['session_id'],$u['stored_token'],$u['olusturma_tarihi']);
    $u['id'] = (int)$u['id'];
    return $u;
}

function kullaniciDogrula(): array {
    $u = istegeBagliKullanici();
    if (!$u) hataYanit('Kimlik doğrulama gerekli. Lütfen giriş yapın.',401,'unauthenticated');
    return $u;
}

function adminKontrol(): array {
    $kullanici = kullaniciDogrula();
    if ($kullanici['rol'] !== 'admin') hataYanit('Yönetici yetkisi gereklidir.',403,'forbidden');
    return $kullanici;
}

function sayfaAl(): int { return max(1,min(10000,guvenliInt($_GET['sayfa'] ?? 1))); }

function guvenliInt(mixed $deger): int {
    if (!is_int($deger) && !is_string($deger)) return 0;
    if (!preg_match('/^[0-9]+$/D',(string)$deger)) return 0;
    $id = filter_var($deger,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>2147483647]]);
    return $id === false ? 0 : $id;
}

function bosKontrol(array $veri, array $alanlar): void {
    foreach ($alanlar as $alan) {
        if (!isset($veri[$alan]) || (!is_string($veri[$alan]) && !is_int($veri[$alan])) || trim((string)$veri[$alan]) === '')
            hataYanit("'$alan' alanı boş veya geçersiz.",400,'invalid_field');
    }
}
