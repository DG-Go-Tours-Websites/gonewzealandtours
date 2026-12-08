<?php

/*
 * Production-like router for PHP's built-in server (which sends no compression and no cache headers):
 *   php -S 127.0.0.1:8010 -t public scripts/router.php
 * Static files get long-lived Cache-Control, ETag/304 and gzip for text types; everything else goes to Laravel
 * (public/index.php), with its HTML gzip-compressed. On Apache/Nginx use public/.htaccess / the same rules instead.
 */

$public = dirname(__DIR__).'/public';
$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$file = realpath($public.$path);
$gzip = str_contains($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip');

if ($path !== '/' && $file && str_starts_with($file, realpath($public)) && is_file($file) && ! str_ends_with($file, '.php')) {
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $types = [
        'css' => 'text/css; charset=UTF-8', 'js' => 'application/javascript; charset=UTF-8', 'json' => 'application/json', 'svg' => 'image/svg+xml',
        'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif', 'ico' => 'image/x-icon',
        'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf', 'otf' => 'font/otf', 'eot' => 'application/vnd.ms-fontobject', 'mp4' => 'video/mp4',
        'txt' => 'text/plain; charset=UTF-8', 'map' => 'application/json', 'xml' => 'application/xml',
    ];
    $etag = '"'.md5($file.filemtime($file).filesize($file)).'"';
    header('Content-Type: '.($types[$ext] ?? 'application/octet-stream'));
    header('Cache-Control: public, max-age=31536000, immutable');
    header('ETag: '.$etag);
    header('Vary: Accept-Encoding');
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
        http_response_code(304);

        return true;
    }
    if ($gzip && in_array($ext, ['css', 'js', 'json', 'svg', 'txt', 'xml', 'map', 'eot', 'ttf', 'otf'], true)) {
        $body = gzencode((string) file_get_contents($file), 6);
        header('Content-Encoding: gzip');
        header('Content-Length: '.strlen($body));
        echo $body;

        return true;
    }
    header('Content-Length: '.filesize($file));
    readfile($file);

    return true;
}

// HTML (and everything else) from Laravel, compressed
if ($gzip) {
    ob_start(function ($buffer) {
        if (strlen($buffer) < 1024 || headers_sent()) {
            return $buffer;
        }
        header('Content-Encoding: gzip');
        header('Vary: Accept-Encoding');
        header_remove('Content-Length');

        return gzencode($buffer, 6);
    });
}
chdir($public);
require $public.'/index.php';
