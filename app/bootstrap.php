<?php
declare(strict_types=1);
// Configuration and uploaded media must live outside the publicly served directory.
function config(): array {
    static $config;
    if (isset($config)) return $config;
    $path = getenv('NLF_CONFIG_PATH') ?: dirname(__DIR__, 2) . '/nlf-private/config.php';
    if (!is_file($path)) throw new RuntimeException('Site configuration is missing.');
    $config = require $path;
    if (!is_array($config) || strlen($config['app_key'] ?? '') < 32) throw new RuntimeException('Invalid configuration.');
    $root = realpath(__DIR__ . '/..');
    $private = realpath($config['storage_path'] ?? '');
    if (!$private || $private === $root || str_starts_with($private, $root . DIRECTORY_SEPARATOR)) throw new RuntimeException('Storage must be outside the website.');
    return $config;
}
function db(): PDO {
    static $db;
    if (isset($db)) return $db;
    $c = config();
    $db = new PDO($c['db_dsn'], $c['db_user'] ?? null, $c['db_password'] ?? null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
    if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') $db->exec('PRAGMA busy_timeout = 5000');
    return $db;
}
function query(string $sql, array $params=[]): PDOStatement { $s=db()->prepare($sql); $s->execute($params); return $s; }
function e(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function base_url(string $path=''): string { return rtrim(config()['base_path'] ?? '', '/') . '/' . ltrim($path, '/'); }
function security_headers(): void {
    header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: DENY'); header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; media-src 'self'; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
}
function session_boot(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $c=config(); $https=isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    if (!$https && !($c['development'] ?? false)) throw new RuntimeException('HTTPS is required.');
    security_headers(); header('Cache-Control: no-store');
    ini_set('session.use_strict_mode', '1'); ini_set('session.use_only_cookies', '1');
    session_name('nlf_session');
    session_set_cookie_params(['lifetime'=>0, 'path'=>base_url(), 'secure'=>$https, 'httponly'=>true, 'samesite'=>'Lax']);
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">'; }
function check_csrf(): void {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'])) throw new DomainException('Your session expired. Refresh and try again.');
}
function require_admin(): void {
    session_boot();
    if (!isset($_SESSION['admin_id']) || time()-($_SESSION['last_seen'] ?? 0)>1800 || time()-($_SESSION['login_at'] ?? 0)>28800) {
        unset($_SESSION['admin_id']); header('Location: '.base_url('admin/login.php')); exit;
    }
    $a=query('SELECT id, password_hash FROM admins WHERE id=?', [$_SESSION['admin_id']])->fetch();
    if (!$a || !hash_equals(hash('sha256',$a['password_hash']), $_SESSION['auth_version'] ?? '')) { session_destroy(); header('Location: '.base_url('admin/login.php')); exit; }
    $_SESSION['last_seen']=time();
}
function text_input(string $key, int $max, bool $required=true): string {
    $v=$_POST[$key] ?? ''; if (!is_string($v)) throw new DomainException('Invalid field.');
    $v=trim($v); if (($required && $v==='') || strlen($v)>$max || !preg_match('//u',$v) || str_contains($v,"\0")) throw new DomainException('Please check the '.$key.' field.'); return $v;
}
function email_valid(string $email): bool { return strlen($email)<=254 && !preg_match('/[\r\n]/',$email) && filter_var($email,FILTER_VALIDATE_EMAIL)!==false; }
function setting(string $name, string $default=''): string { $v=query('SELECT value FROM settings WHERE name=?',[$name])->fetchColumn(); return $v===false?$default:(string)$v; }
function save_setting(string $name,string $value): void {
    if(query('SELECT name FROM settings WHERE name=?',[$name])->fetchColumn()===false) query('INSERT INTO settings(name,value) VALUES(?,?)',[$name,$value]);
    else query('UPDATE settings SET value=? WHERE name=?',[$value,$name]);
}
function cc_emails(string $raw): array {
    $parts=preg_split('/[\s,;]+/',trim($raw),-1,PREG_SPLIT_NO_EMPTY); $emails=[];
    foreach($parts as $email){ if(!email_valid($email)) throw new DomainException('Please enter valid CC email addresses.'); $emails[]=strtolower($email); }
    $emails=array_values(array_unique($emails)); if(count($emails)>10) throw new DomainException('Use up to 10 CC addresses.'); return $emails;
}
function rate_limit(string $scope,int $max,int $seconds): bool {
    $bucket=intdiv(time(),$seconds); $ip=$_SERVER['REMOTE_ADDR'] ?? 'cli';
    $key=hash_hmac('sha256',$scope.'|'.$ip.'|'.$bucket,config()['app_key']);
    try { query('INSERT INTO rate_limits (id,hits,expires_at) VALUES (?,0,?)',[$key,($bucket+1)*$seconds]); }
    catch(PDOException $ex){ if(!in_array((string)$ex->getCode(),['23000','23505'],true)) throw $ex; }
    query('UPDATE rate_limits SET hits=hits+1 WHERE id=?',[$key]);
    $hits=(int)query('SELECT hits FROM rate_limits WHERE id=?',[$key])->fetchColumn();
    query('DELETE FROM rate_limits WHERE expires_at < ?', [time()-3600]); return $hits<=$max;
}
function flash(string $message): void { $_SESSION['flash']=$message; }
function redirect(string $path): never { header('Location: '.base_url($path),true,303); exit; }
function api_error(string $message,int $status=400): never { http_response_code($status); header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok'=>false,'message'=>$message]); exit; }
function post_only(): void { if($_SERVER['REQUEST_METHOD']!=='POST'){header('Allow: POST');http_response_code(405);exit;} }
function report_failure(Throwable $ex): void {
    $knownSetupErrors = [
        'Site configuration is missing.',
        'Invalid configuration.',
        'Storage must be outside the website.',
        'HTTPS is required.',
    ];
    $detail = match (true) {
        $ex instanceof ParseError => 'PHP syntax error.',
        $ex instanceof PDOException => 'Database error (SQLSTATE ' .
            (preg_match('/^[A-Z0-9]{5}$/D', (string)$ex->getCode()) ? $ex->getCode() : 'unknown') . ').',
        get_class($ex) === RuntimeException::class && in_array($ex->getMessage(), $knownSetupErrors, true) => $ex->getMessage(),
        default => get_class($ex),
    };
    error_log('NLF operation failed: ' . $detail);
}
