<?php
// API Bootstrap: enforce JSON responses, buffering, error handling, and JSON input parsing

// Prevent displaying errors to output
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
@ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

// Start output buffering early
if (function_exists('ob_start') && !ob_get_level()) {
    ob_start();
}

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Always return JSON from APIs
header('Content-Type: application/json');

// Shutdown handler: catch fatal errors and return JSON instead of HTML
register_shutdown_function(function () {
    $err = error_get_last();
    if ($err) {
        http_response_code(500);
        $buffer = '';
        if (function_exists('ob_get_length') && ob_get_length() !== false) {
            $buffer = ob_get_clean();
        }
        $resp = [
            'error' => 'Internal Server Error',
            '_php_error' => $err,
            '_debug_output' => is_string($buffer) ? substr($buffer, 0, 2000) : ''
        ];
        echo json_encode($resp);
    } else {
        // Clean any accidental output before normal output is sent
        if (function_exists('ob_get_length') && ob_get_length() !== false) {
            ob_end_clean();
        }
    }
});

// Exception handler
set_exception_handler(function ($e) {
    http_response_code(500);
    $buffer = '';
    if (function_exists('ob_get_length') && ob_get_length() !== false) {
        $buffer = ob_get_clean();
    }
    $resp = [
        'error' => $e->getMessage(),
        '_debug_output' => is_string($buffer) ? substr($buffer, 0, 2000) : ''
    ];
    echo json_encode($resp);
    exit;
});

// If request body is JSON, decode into $_POST for backward compatibility
$contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
if (stripos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($data)) {
        // Merge without overwriting existing POST entries
        foreach ($data as $k => $v) {
            if (!isset($_POST[$k])) {
                $_POST[$k] = $v;
            }
        }
    }
}

// Support CSRF token passed via GET or X-CSRF-Token header by copying into POST for legacy checks
if (empty($_POST['csrf_token'])) {
    if (!empty($_GET['csrf_token'])) {
        $_POST['csrf_token'] = $_GET['csrf_token'];
    } else {
        $hdr = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_SERVER['HTTP_X_REQUESTED_TOKEN'] ?? $_SERVER['HTTP_X_CSRF'] ?? null;
        if (!empty($hdr)) {
            $_POST['csrf_token'] = $hdr;
        }
    }
}

// Provide a helper to immediately return JSON and exit
function api_json($data, $status = 200) {
    // Clean all output buffers
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Override sendErrorResponse and sendSuccessResponse to use api_json
function sendErrorResponse($message, $statusCode = 400) {
    api_json(['error' => $message], $statusCode);
}

function sendSuccessResponse($data = [], $message = 'Success') {
    api_json(['success' => true, 'message' => $message, 'data' => $data], 200);
}
