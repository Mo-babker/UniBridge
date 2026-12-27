<?php
require_once __DIR__.'/../services/program.php';
require_once __DIR__ . '/../middleware/yardimci.php';

function ubText(array $data,string $key,int $max,bool $required=true): ?string {
    $value = $data[$key] ?? null;
    if (!$required && ($value===null || $value==='')) return null;
    if (!is_string($value) || trim($value)==='' || strlen($value)>$max*4 ||
        (function_exists('mb_strlen') ? mb_strlen($value,'UTF-8') : strlen($value))>$max)
        hataYanit("Geçersiz alan: $key",400,'invalid_field');
    return trim($value);
}

function ubId(mixed $value): int {
    $id = guvenliInt($value);
    if ($id<1) hataYanit('Geçersiz ID.',400,'invalid_id');
    return $id;
}

function ubBool(mixed $value): int {
    if (!in_array($value,[0,1,true,false],true)) hataYanit('Geçersiz boolean.',400,'invalid_field');
    return (int)$value;
}

function ubUrl(array $data,string $key,bool $required=true): ?string {
    $url = ubText($data,$key,2000,$required);
    if ($url===null) return null;
    $parts = parse_url($url);
    if (!filter_var($url,FILTER_VALIDATE_URL) || !is_array($parts) ||
        !in_array(strtolower($parts['scheme'] ?? ''),['https','http'],true) ||
        empty($parts['host']) || isset($parts['user']) || isset($parts['pass']))
        hataYanit('Geçerli HTTP(S) bağlantısı gerekli.',400,'invalid_url');
    return $url;
}

function ubMethod(string $method): void {
    if ($_SERVER['REQUEST_METHOD']!==$method) {
        header('Allow: ' . $method);
        hataYanit('Desteklenmeyen HTTP yöntemi.',405,'method_not_allowed');
    }
}

function ubDepartment(PDO $pdo,int $id): array {
    $s=$pdo->prepare('SELECT b.id AS department_id,b.ad AS department_name,f.id AS faculty_id,f.ad AS faculty_name,u.id AS university_id,u.ad AS university_name
        FROM bolumler b JOIN fakulteler f ON f.id=b.fakulte_id JOIN universiteler u ON u.id=f.universite_id WHERE b.id=?');
    $s->execute([$id]);
    $row=$s->fetch();
    if (!$row) hataYanit('Bölüm bulunamadı.',404,'not_found');
    return $row;
}

function ubAcademicProfile(PDO $pdo,int $userId): ?array {
    $s=$pdo->prepare('SELECT p.user_id,p.department_id,p.academic_year,p.revision,p.review_status,p.reviewed_at,
        b.ad AS department_name,f.id AS faculty_id,f.ad AS faculty_name,u.id AS university_id,u.ad AS university_name,
        COALESCE(e.enabled,0) AS department_eligible
        FROM student_profiles p JOIN bolumler b ON b.id=p.department_id
        JOIN fakulteler f ON f.id=b.fakulte_id JOIN universiteler u ON u.id=f.universite_id
        LEFT JOIN mentorship_eligibility e ON e.department_id=p.department_id WHERE p.user_id=?');
    $s->execute([$userId]); $row=$s->fetch();
    if (!$row) return null;
    $row['mentorship_eligible']=$row['review_status']==='approved' && (int)$row['department_eligible']===1;
    return $row;
}

function ubRoles(PDO $pdo,array $user): array {
    // Existing rol remains the source for legacy administrator and student capabilities.
    $roles=[$user['rol']==='admin'?'admin':'student'];
    $s=$pdo->prepare('SELECT role FROM user_roles WHERE user_id=? ORDER BY role');
    $s->execute([$user['id']]);
    return array_merge($roles,$s->fetchAll(PDO::FETCH_COLUMN));
}

function ubRequireRole(PDO $pdo,array $user,string $role): void {
    if (!in_array($role,ubRoles($pdo,$user),true)) hataYanit('Yetkiniz yok.',403,'forbidden');
}

function ubRequireEligible(PDO $pdo,array $user): array {
    ubRequireRole($pdo,$user,'student');
    $p=ubAcademicProfile($pdo,(int)$user['id']);
    if (!$p || !$p['mentorship_eligible']) hataYanit('Mentorluk için onaylı ve uygun akademik profil gerekli.',403,'not_eligible');
    return $p;
}

function ubNotify(PDO $pdo,int $userId,string $event,array $payload=[]): void {
    $pdo->prepare('INSERT INTO notifications(user_id,event_type,payload) VALUES(?,?,?)')
        ->execute([$userId,$event,json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
}

function ubMentorApproved(PDO $pdo,int $userId): bool {
    $q=$pdo->prepare("SELECT 1 FROM mentor_profiles p JOIN user_roles r ON r.user_id=p.user_id
        WHERE p.user_id=? AND p.verification_status='approved' AND
        ((p.alumni=1 AND r.role='alumni_mentor') OR (p.professional=1 AND r.role='professional_mentor')) LIMIT 1");
    $q->execute([$userId]);return (bool)$q->fetchColumn();
}

// Fixed 15-minute windows, atomic update and per-IP plus per-IP/account budgets.
function ubRateLimit(PDO $pdo,string $action,string $identity): void {
    $ip=$_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $window=intdiv(time(),900)*900;
    foreach ([[$action.'|'.$ip,30],[$action.'|'.$ip.'|'.strtolower($identity),8]] as [$scope,$limit]) {
        $key=hash('sha256',$scope);
        $pdo->prepare('INSERT INTO auth_rate_limits(scope_key,window_start,attempts) VALUES(?,?,1)
            ON DUPLICATE KEY UPDATE attempts=attempts+1')->execute([$key,$window]);
        $q=$pdo->prepare('SELECT attempts FROM auth_rate_limits WHERE scope_key=? AND window_start=?');
        $q->execute([$key,$window]);
        if ((int)$q->fetchColumn()>$limit) {
            header('Retry-After: '.($window+900-time()));
            hataYanit('Çok fazla deneme. Daha sonra tekrar deneyin.',429,'rate_limited');
        }
    }
}

// Preserve old clients' user shape, adding server-authoritative fields.
function ubUserView(PDO $pdo,array $user): array {
    unset($user['sifre']);
    $user['id']=(int)$user['id'];
    $user['roles']=ubRoles($pdo,$user);
    $user['academic_profile']=ubAcademicProfile($pdo,$user['id']);
    $user['mentor_approved']=ubMentorApproved($pdo,$user['id']);
    return $user;
}
