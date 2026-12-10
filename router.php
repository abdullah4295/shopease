<?php
/**
 * ShopEase - Development Router for PHP Built-in Web Server
 * Usage: php -S 127.0.0.1:8000 -t . router.php
 * Blocks sensitive files and serves static assets with ETag/304 validation,
 * cache headers, and transparent gzip compression.
 */
$uriPath = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

// Block sensitive files and internal directories
if (preg_match('/(\.(log|env|sql|ini|sh|md|jsonl|bak|example|dbml)$|\.(^|\/)env|\/(classes|config|includes|scratch|sql|storage|tests)(\/|$))/i', $uriPath)) {
    http_response_code(404);
    die('404 Not Found');
}

// Fast cached & gzip-compressed delivery for static assets
$isPublicAsset = str_starts_with($uriPath, '/assets/') || $uriPath === '/manifest.json' || $uriPath === '/sw.js';
if ($isPublicAsset && !str_ends_with(strtolower($uriPath), '.php')) {
    $rootReal = realpath(__DIR__);
    $candidate = realpath(__DIR__ . $uriPath);

    if ($rootReal !== false && $candidate !== false && str_starts_with($candidate, $rootReal . DIRECTORY_SEPARATOR) && is_file($candidate)) {
        $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
        $mimeMap = [
            'css'   => 'text/css; charset=utf-8',
            'js'    => 'application/javascript; charset=utf-8',
            'mjs'   => 'application/javascript; charset=utf-8',
            'json'  => 'application/json; charset=utf-8',
            'svg'   => 'image/svg+xml',
            'jpg'   => 'image/jpeg',
            'jpeg'  => 'image/jpeg',
            'png'   => 'image/png',
            'webp'  => 'image/webp',
            'gif'   => 'image/gif',
            'ico'   => 'image/x-icon',
            'woff2' => 'font/woff2',
            'woff'  => 'font/woff',
            'glb'   => 'model/gltf-binary',
            'gltf'  => 'model/gltf+json',
            'usdz'  => 'model/vnd.usdz+zip',
        ];

        if (isset($mimeMap[$ext])) {
            $mtime = (int)@filemtime($candidate);
            $size = (int)@filesize($candidate);
            $etag = '"' . md5($mtime . ':' . $size) . '"';
            $lastMod = gmdate('D, d M Y H:i:s', $mtime) . ' GMT';

            $isMedia = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'ico', 'woff2', 'woff', 'glb', 'gltf', 'usdz'], true);
            $isVersionedCode = in_array($ext, ['css', 'js', 'mjs'], true)
                && isset($_GET['v'])
                && preg_match('/\A\d+\z/', (string)$_GET['v']);
            header('Content-Type: ' . $mimeMap[$ext]);
            header('ETag: ' . $etag);
            header('Last-Modified: ' . $lastMod);
            $cacheControl = $isMedia
                ? 'public, max-age=604800'
                : ($isVersionedCode ? 'public, max-age=31536000, immutable' : 'public, max-age=0, must-revalidate');
            header('Cache-Control: ' . $cacheControl);

            $ifNoneMatch = trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
            $ifModifiedSince = trim((string)($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? ''));
            if ($ifNoneMatch === $etag || ($ifModifiedSince !== '' && strtotime($ifModifiedSince) >= $mtime)) {
                http_response_code(304);
                exit;
            }

            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
                exit;
            }

            $compressible = in_array($ext, ['css', 'js', 'mjs', 'json', 'svg'], true);
            $acceptEnc = (string)($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '');
            if ($compressible && $size >= 512 && strpos($acceptEnc, 'gzip') !== false && function_exists('gzencode')) {
                $gz = gzencode((string)file_get_contents($candidate), 6);
                if ($gz !== false) {
                    header('Content-Encoding: gzip');
                    header('Vary: Accept-Encoding');
                    header('Content-Length: ' . strlen($gz));
                    echo $gz;
                    exit;
                }
            }

            header('Content-Length: ' . $size);
            readfile($candidate);
            exit;
        }
    }
}

// Fall through so PHP built-in server handles PHP endpoints cleanly
return false;
