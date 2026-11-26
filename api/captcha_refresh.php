<?php

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

require_once __DIR__ . '/../inc/captcha.php';

// Return JSON instead of HTML
header('Content-Type: application/json; charset=UTF-8');

// Prevent caching of CAPTCHA questions
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header('Allow: POST');

    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);

    exit;
}

// Validate CSRF token
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token) ||
    empty($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {

    http_response_code(403);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid security token.'
    ]);

    exit;
}

// Limit repeated refresh requests
$lastRefresh = $_SESSION['captcha_last_refresh'] ?? 0;

if (time() - $lastRefresh < 2) {

    http_response_code(429);

    echo json_encode([
        'success' => false,
        'message' => 'Please wait before refreshing again.'
    ]);

    exit;
}

try {

    // Generate a new CAPTCHA question
    $question = generateCaptcha();

    // Record the refresh time
    $_SESSION['captcha_last_refresh'] = time();

    // Return only the question, never the answer
    echo json_encode([
        'success' => true,
        'question' => $question,
        'message' => 'New CAPTCHA generated successfully.'
    ]);

} catch (Throwable $e) {

    error_log('CAPTCHA error: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to generate CAPTCHA.'
    ]);
}