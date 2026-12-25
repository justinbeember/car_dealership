<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/csrf.php';

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function format_lkr(int|float $amount): string
{
    return 'LKR ' . number_format((float)$amount, 0, '.', ',');
}

function format_km(int|float $km): string
{
    return number_format((float)$km, 0, '.', ',') . ' km';
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'vehicle-' . bin2hex(random_bytes(3));
}

function old(string $key, mixed $default = ''): mixed
{
    return $_POST[$key] ?? $default;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function get_json_input(): array
{
    $raw = file_get_contents('php://input');
    if (!$raw) return [];
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function request_wants_json(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $xhr = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    return str_contains($accept, 'application/json')
        || strtolower($xhr) === 'xmlhttprequest'
        || str_contains($contentType, 'application/json');
}

function validate_csrf_or_fail(): void
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!csrf_validate(is_string($token) ? $token : null)) {
        if (request_wants_json()) {
            json_response(['ok' => false, 'error' => 'Invalid or expired security token. Please refresh and try again.'], 419);
        }
        http_response_code(419);
        exit('Invalid CSRF token.');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) ? $flash : null;
}

function vehicle_status_badge_class(string $status): string
{
    return match ($status) {
        'Available' => 'badge-available',
        'Reserved' => 'badge-reserved',
        'Sold' => 'badge-sold',
        default => 'badge-neutral',
    };
}

function sanitize_int(mixed $value, ?int $min = null, ?int $max = null): ?int
{
    if ($value === '' || $value === null) return null;
    if (!is_numeric($value)) return null;
    $int = (int)$value;
    if ($min !== null && $int < $min) return $min;
    if ($max !== null && $int > $max) return $max;
    return $int;
}

function sanitize_enum(mixed $value, array $allowed, ?string $default = null): ?string
{
    if (!is_string($value)) return $default;
    return in_array($value, $allowed, true) ? $value : $default;
}

function safe_filename(string $original, string $ext): string
{
    $base = slugify(pathinfo($original, PATHINFO_FILENAME));
    $base = substr($base, 0, 40);
    return $base . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
}

function ensure_upload_dir(): void
{
    if (!is_dir(UPLOAD_VEHICLE_DIR)) {
        mkdir(UPLOAD_VEHICLE_DIR, 0777, true);
    }
}

function store_uploaded_image(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Image upload failed.'];
    }
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > MAX_UPLOAD_BYTES) {
        return ['ok' => false, 'error' => 'Image must be between 1 byte and 5MB.'];
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['ok' => false, 'error' => 'Invalid upload source.'];
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp) ?: '';
    $ext = ALLOWED_IMAGE_MIMES[$mime] ?? null;
    if ($ext === null) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, WEBP, or GIF images are allowed.'];
    }
    ensure_upload_dir();
    $name = safe_filename((string)($file['name'] ?? 'upload'), $ext);
    $dest = UPLOAD_VEHICLE_DIR . '/' . $name;
    if (!move_uploaded_file($tmp, $dest)) {
        return ['ok' => false, 'error' => 'Could not save uploaded image.'];
    }
    return ['ok' => true, 'path' => UPLOAD_VEHICLE_URL . '/' . $name, 'filename' => $name];
}

function is_valid_phone(string $phone): bool
{
    return (bool)preg_match('/^[0-9+()\-\s]{7,20}$/', $phone);
}

function is_valid_email(?string $email): bool
{
    if ($email === null || $email === '') return true;
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function normalize_date(?string $date): ?string
{
    if ($date === null || trim($date) === '') return null;
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if ($d && $d->format('Y-m-d') === $date) return $date;
    return null;
}

function app_url(string $path = ''): string
{
    $base = defined('BASE_URL') ? BASE_URL : '';
    $path = '/' . ltrim($path, '/');
    if ($path === '/') {
        return $base !== '' ? $base . '/' : '/';
    }
    return $base . $path;
}

function u(string $path = ''): string
{
    return app_url($path);
}

function image_url(string $path): string
{
    if ($path === '') return '';
    if (preg_match('#^https?://#i', $path)) return $path;
    return u($path);
}

function get_vehicle_primary_image(PDO $pdo, int $vehicleId): ?string
{
    $stmt = $pdo->prepare('SELECT file_path FROM vehicle_images WHERE vehicle_id = ? ORDER BY is_primary DESC, sort_order ASC, id ASC LIMIT 1');
    $stmt->execute([$vehicleId]);
    $row = $stmt->fetch();
    return $row['file_path'] ?? null;
}

function get_vehicle_images(PDO $pdo, int $vehicleId): array
{
    $stmt = $pdo->prepare('SELECT id, file_path, is_primary, sort_order FROM vehicle_images WHERE vehicle_id = ? ORDER BY is_primary DESC, sort_order ASC, id ASC');
    $stmt->execute([$vehicleId]);
    return $stmt->fetchAll();
}
