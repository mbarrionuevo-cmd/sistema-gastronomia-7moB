<?php

declare(strict_types=1);
define('ROOT', dirname(__DIR__));
mb_internal_encoding('UTF-8');
function env(string $key, ?string $default = null): ?string
{
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        $file = ROOT . '/.env';
        if (is_readable($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                    continue;
                }
                [$k, $v] = explode('=', $line, 2);
                $v = trim($v);
                if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) {
                    $v = substr($v, 1, -1);
                } else {
                    $v = trim(explode(' #', $v, 2)[0]);
                }
                $vars[trim($k)] = $v;
            }
        }
    }
    if (array_key_exists($key, $vars)) {
        return $vars[$key];
    }
    $fromServer = getenv($key);
    return $fromServer !== false ? $fromServer : $default;
}
date_default_timezone_set(env('APP_TZ', 'America/Argentina/Buenos_Aires'));
function db_params(): array
{
    return [
        'host' => env('DB_HOST', '127.0.0.1'),
        'port' => env('DB_PORT', '3306'),
        'name' => env('DB_DATABASE', 'OUTREBLANC'),
        'user' => env('DB_USERNAME', 'root'),
        'pass' => env('DB_PASSWORD', ''),
    ];
}
function prefijos_telefono(): array
{
    return [
        '+54' => ['pais' => 'Argentina', 'digitos' => [10]],
        '+55' => ['pais' => 'Brasil', 'digitos' => [10, 11]],
        '+56' => ['pais' => 'Chile', 'digitos' => [9]],
        '+57' => ['pais' => 'Colombia', 'digitos' => [10]],
        '+51' => ['pais' => 'Perú', 'digitos' => [9]],
        '+591' => ['pais' => 'Bolivia', 'digitos' => [8]],
        '+595' => ['pais' => 'Paraguay', 'digitos' => [9]],
        '+598' => ['pais' => 'Uruguay', 'digitos' => [8, 9]],
        '+1' => ['pais' => 'EE. UU. / Canadá', 'digitos' => [10]],
        '+34' => ['pais' => 'España', 'digitos' => [9]],
    ];
}
function opciones_prefijo_telefono(string $seleccionado = '+54'): string
{
    $html = '';
    foreach (prefijos_telefono() as $prefijo => $dato) {
        $sel = $prefijo === $seleccionado ? ' selected' : '';
        $html .= '<option value="' . e($prefijo) . '"' . $sel . '>' . e($dato['pais'] . ' ' . $prefijo) . '</option>';
    }
    return $html;
}
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $c = db_params();
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $c['host'], $c['port'], $c['name']);
    $pdo = new PDO($dsn, $c['user'], $c['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec("SET time_zone = '" . (new DateTime('now'))->format('P') . "'");
    return $pdo;
}
function db_listo(): array
{
    try {
        $pdo = db();
    } catch (Throwable $e) {
        return ['ok' => false, 'etapa' => 'conexion', 'mensaje' => $e->getMessage()];
    }
    try {
        $n = (int) $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name IN ('platos','pedidos','clientes','usuarios','cadetes')")->fetchColumn();
        if ($n < 5) {
            return ['ok' => false, 'etapa' => 'tablas', 'mensaje' => 'La base existe pero faltan tablas. Ejecutá instalar.php.'];
        }
        $p = (int) $pdo->query('SELECT COUNT(*) FROM platos')->fetchColumn();
        return ['ok' => true, 'etapa' => 'ok', 'mensaje' => 'Conectado', 'platos' => $p];
    } catch (Throwable $e) {
        return ['ok' => false, 'etapa' => 'consulta', 'mensaje' => $e->getMessage()];
    }
}
function out(array $body, int $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
    exit;
}
function fail(string $message, int $status = 400, array $extra = [])
{
    out(['ok' => false, 'message' => $message] + $extra, $status);
}
function json_in(): array
{
    static $data = null;
    if ($data === null) {
        $raw = file_get_contents('php://input') ?: '';
        $d = json_decode($raw, true);
        $data = is_array($d) ? $d : [];
    }
    return $data;
}
function start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('outreblanc');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        session_start();
    }
}
function user(): ?array
{
    start_session();
    return $_SESSION['user'] ?? null;
}
function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}
function check_csrf(): void
{
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sent) || $sent === '' || !hash_equals(csrf_token(), $sent)) {
        fail('Sesión vencida o petición no válida. Recargá la página.', 419);
    }
}
function has_role(array $roles): bool
{
    $u = user();
    if (!$u) {
        return false;
    }
    $mine = $u['roles'] ?? [];
    if (in_array('Dueño', $mine, true)) {
        return true;
    }
    return count(array_intersect($roles, $mine)) > 0;
}
function require_role(array $roles): void
{
    if (!user()) {
        fail('Iniciá sesión para continuar.', 401);
    }
    if (!has_role($roles)) {
        fail('Tu rol no tiene permiso para esta acción.', 403);
    }
}
function rate_limit(string $key, int $max, int $seconds): void
{
    start_session();
    $now = time();
    $hits = array_filter($_SESSION['rl'][$key] ?? [], fn($t) => $t > $now - $seconds);
    if (count($hits) >= $max) {
        fail('Demasiados intentos. Esperá unos minutos y volvé a probar.', 429);
    }
    $hits[] = $now;
    $_SESSION['rl'][$key] = $hits;
}
function app_key(): string
{
    return hash('sha256', (string) env('APP_KEY', 'outreblanc-cambiar-esta-clave'), true);
}
function cifrar(?string $valor): ?string
{
    if ($valor === null || $valor === '' || str_starts_with($valor, 'enc:v1:')) {
        return $valor;
    }
    if (!function_exists('openssl_encrypt')) {
        throw new RuntimeException('Falta la extensión openssl de PHP para cifrar datos.');
    }
    $iv  = random_bytes(12);
    $tag = '';
    $ct  = openssl_encrypt($valor, 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($ct === false) {
        throw new RuntimeException('No se pudo cifrar el dato.');
    }
    return 'enc:v1:' . base64_encode($iv . $tag . $ct);
}
function descifrar(?string $valor): ?string
{
    if ($valor === null || !str_starts_with($valor, 'enc:v1:')) {
        return $valor;
    }
    $raw = base64_decode(substr($valor, 7), true);
    if ($raw === false || strlen($raw) < 29) {
        return null;
    }
    $pt = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', app_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $pt === false ? null : $pt;
}
function config_val(string $clave, string $default = ''): string
{
    $map = ['costo_envio' => 'COSTO_ENVIO'];
    $fallback = ['costo_envio' => '1500'][$clave] ?? $default;
    return env($map[$clave] ?? $clave, $fallback) ?? $fallback;
}
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}
function money(float|int|string|null $n): string
{
    return '$ ' . number_format((float) $n, 0, ',', '.');
}
