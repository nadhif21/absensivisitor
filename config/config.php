<?php

declare(strict_types=1);

/**
 * Konfigurasi koneksi database dan parameter lokasi gedung acuannya.
 * Sesuaikan nilai konstanta di bawah ini dengan lingkungan produksi Anda.
 */

const DB_HOST = '127.0.0.1';
const DB_NAME = 'absensi_visitor';
const DB_USER = 'root';
const DB_PASS = '';
const DB_CHARSET = 'utf8mb4';

/**
 * Mengembalikan base path relatif terhadap document root untuk folder public aplikasi.
 */
function appBasePath(): string
{
    static $cachedBasePath = null;

    if ($cachedBasePath !== null) {
        return $cachedBasePath;
    }

    $publicDir = realpath(__DIR__ . '/../public');
    $documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? null;

    if ($publicDir && $documentRoot) {
        $normalizedPublicDir = rtrim(str_replace('\\', '/', $publicDir), '/');
        $documentRootRealPath = realpath($documentRoot) ?: $documentRoot;
        $normalizedDocumentRoot = rtrim(str_replace('\\', '/', $documentRootRealPath), '/');

        if ($normalizedDocumentRoot !== '' && str_starts_with($normalizedPublicDir, $normalizedDocumentRoot)) {
            $relative = substr($normalizedPublicDir, strlen($normalizedDocumentRoot));
            if ($relative === false || $relative === '') {
                $cachedBasePath = '';
                return $cachedBasePath;
            }

            if ($relative[0] !== '/') {
                $relative = '/' . $relative;
            }

            $cachedBasePath = $relative;
            return $cachedBasePath;
        }
    }

    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
    $scriptDir = str_replace('\\', '/', rtrim(dirname($scriptName), '/'));
    if ($scriptDir === '.' || $scriptDir === '/' || $scriptDir === '\\') {
        $scriptDir = '';
    }

    $publicPosition = strpos($scriptDir, '/public');
    if ($publicPosition !== false) {
        $scriptDir = substr($scriptDir, 0, $publicPosition + strlen('/public'));
    }

    if ($scriptDir !== '' && $scriptDir[0] !== '/') {
        $scriptDir = '/' . $scriptDir;
    }

    $cachedBasePath = $scriptDir;
    return $cachedBasePath;
}

/**
 * Menghasilkan URL relatif yang mempertimbangkan base path aplikasi.
 */
function appUrl(string $path = ''): string
{
    $normalizedPath = '/' . ltrim($path, '/');
    $basePath = rtrim(appBasePath(), '/');

    if ($basePath === '') {
        return $normalizedPath;
    }

    return $basePath . $normalizedPath;
}

/**
 * Menghasilkan URL untuk asset.
 */
function assetUrl(string $path = ''): string
{
    return appUrl('assets/' . ltrim($path, '/'));
}

/**
 * Mendapatkan path permintaan saat ini relatif terhadap aplikasi.
 */
function currentAppPath(): string
{
    $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url($requestUri, PHP_URL_PATH) ?: '/';
    $basePath = appBasePath();

    if ($basePath !== '' && str_starts_with($path, $basePath)) {
        $relativePath = substr($path, strlen($basePath));
        if ($relativePath === false || $relativePath === '') {
            return '/';
        }

        return $relativePath[0] === '/' ? $relativePath : '/' . $relativePath;
    }

    return $path ?: '/';
}

/**
 * Melakukan redirect ke path tertentu dengan mempertimbangkan base path aplikasi.
 */
function redirectTo(string $path): void
{
    header('Location: ' . appUrl($path));
    exit;
}

/**
 * Nilai default koordinat gedung dan radius absensi.
 * Dapat ditimpa melalui tabel settings.
 */
const DEFAULT_REFERENCE_LATITUDE = -6.200000;
const DEFAULT_REFERENCE_LONGITUDE = 106.816666;
const DEFAULT_ALLOWED_RADIUS_IN_METERS = 1000;

/**
 * Membuat koneksi PDO ke database MySQL.
 *
 * @return PDO
 */
function getPDO(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }

    return $pdo;
}

/**
 * Mengambil nilai konfigurasi dari tabel settings dengan fallback.
 */
function getAppSetting(string $key, ?string $default = null): ?string
{
    if (!isset($GLOBALS['app_settings_cache'])) {
        $GLOBALS['app_settings_cache'] = [];
    }

    $cache = &$GLOBALS['app_settings_cache'];

    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    try {
        $pdo = getPDO();
        $stmt = $pdo->prepare('SELECT `value` FROM settings WHERE `key` = :key LIMIT 1');
        $stmt->execute(['key' => $key]);
        $value = $stmt->fetchColumn();
    } catch (PDOException $e) {
        $value = null;
    }

    if ($value === false || $value === null) {
        $cache[$key] = $default;
    } else {
        $cache[$key] = $value;
    }

    return $cache[$key];
}

/**
 * Menyimpan konfigurasi aplikasi ke tabel settings.
 */
function setAppSetting(string $key, string $value): void
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('INSERT INTO settings (`key`, `value`) VALUES (:key, :value)
        ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)');
    $stmt->execute([
        'key'   => $key,
        'value' => $value,
    ]);

    if (!isset($GLOBALS['app_settings_cache'])) {
        $GLOBALS['app_settings_cache'] = [];
    }

    $GLOBALS['app_settings_cache'][$key] = $value;
}

function getReferenceLatitude(): float
{
    return (float) getAppSetting('reference_latitude', (string) DEFAULT_REFERENCE_LATITUDE);
}

function getReferenceLongitude(): float
{
    return (float) getAppSetting('reference_longitude', (string) DEFAULT_REFERENCE_LONGITUDE);
}

function getAllowedRadiusInMeters(): float
{
    return (float) getAppSetting('allowed_radius_in_meters', (string) DEFAULT_ALLOWED_RADIUS_IN_METERS);
}

function getBuildings(bool $onlyActive = true): array
{
    $pdo = getPDO();
    $sql = 'SELECT * FROM buildings';
    if ($onlyActive) {
        $sql .= ' WHERE is_active = 1';
    }
    $sql .= ' ORDER BY name ASC';

    $stmt = $pdo->query($sql);
    return $stmt->fetchAll() ?: [];
}

function findBuilding(int $buildingId): ?array
{
    $pdo = getPDO();
    $stmt = $pdo->prepare('SELECT * FROM buildings WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $buildingId]);
    $building = $stmt->fetch();

    return $building ?: null;
}

function getDefaultBuilding(): ?array
{
    $buildings = getBuildings(true);
    return $buildings[0] ?? null;
}
