<?php

declare(strict_types=1);

date_default_timezone_set('UTC');

const RAW_DIR = __DIR__ . '/raw/';
const OUTPUT_DIR = __DIR__ . '/output/';
const DOMAIN_FILE = __DIR__ . '/domains.json';
const WORKFLOW_FILE = __DIR__ . '/workflows.json';
const MAX_UPLOAD_SIZE = 10485760; // 10 MB
const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'];

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function app_log(string $message): void
{
    error_log('[asset-tool] ' . $message);
}

function ensure_directory(string $path): bool
{
    if (is_dir($path)) {
        return true;
    }

    return mkdir($path, 0750, true);
}

function verify_csrf_token(?string $token): bool
{
    return is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

function require_csrf_for_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        app_log('CSRF validation failed for ' . ($_SERVER['REQUEST_URI'] ?? 'unknown-uri'));
        exit('CSRF Token Validation Failed');
    }
}

function apply_rate_limit(string $key, int $limit, int $windowSeconds): bool
{
    $now = time();
    $bucket = $_SESSION['rate_limit'][$key] ?? ['count' => 0, 'start' => $now];

    if (($now - $bucket['start']) > $windowSeconds) {
        $bucket = ['count' => 0, 'start' => $now];
    }

    $bucket['count']++;
    $_SESSION['rate_limit'][$key] = $bucket;

    return $bucket['count'] <= $limit;
}

function load_json_file(string $path, array $default = []): array
{
    if (!file_exists($path)) {
        return $default;
    }

    $decoded = json_decode((string) file_get_contents($path), true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
        app_log('Invalid JSON in ' . $path . ': ' . json_last_error_msg());
        return $default;
    }

    return $decoded;
}
