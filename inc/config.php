<?php

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

error_reporting(E_ALL);

define('SITE_NAME', 'Student Library');

define(
    'BASE_URL',
    'https://mi-linux.wlv.ac.uk/~2414740/student_library_project/'
);

// Load private database configuration
$private = getenv('LIBRARY_CONFIG')
    ?: '/home/stud/0/2414740/library-private.php';

$settings = is_readable($private)
    ? require $private
    : [];

define('DB_HOST', $settings['host'] ?? 'localhost');
define('DB_NAME', $settings['database'] ?? 'db2414740');
define('DB_USER', $settings['username'] ?? '2414740');
define('DB_PASS', $settings['password'] ?? '');

header('X-Content-Type-Options: nosniff');

header('X-Frame-Options: DENY');

header('Referrer-Policy: strict-origin-when-cross-origin');

header(
    "Content-Security-Policy: default-src 'self'; "
    . "style-src 'self'; "
    . "script-src 'self'; "
    . "img-src 'self' data:; "
    . "object-src 'none'; "
    . "base-uri 'none'; "
    . "frame-ancestors 'none'; "
    . "form-action 'self'"
);
