<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
session_name('CHAT_DEMO');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_THROW_ON_ERROR);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    respond(405, ['error' => 'Method not allowed.']);
}

if ($method === 'POST') {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        respond(403, ['error' => 'Invalid session token. Reload the page and try again.']);
    }
    $body = file_get_contents('php://input', false, null, 0, 8193);
    if ($body === false || strlen($body) > 8192) {
        respond(413, ['error' => 'Request is too large.']);
    }
    try {
        $input = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        respond(400, ['error' => 'Invalid JSON request.']);
    }
    if (!is_array($input)) {
        respond(400, ['error' => 'Expected a JSON object.']);
    }
    $action = $input['action'] ?? '';
    if ($action === 'join') {
        $name = $input['name'] ?? null;
        if (!is_string($name) || !preg_match('/\A[^\x00-\x1f\x7f]{1,50}\z/u', trim($name))) {
            respond(400, ['error' => 'Enter a display name of 1 to 50 characters.']);
        }
        session_regenerate_id(true);
        $_SESSION['display_name'] = trim($name);
        respond(200, ['name' => $_SESSION['display_name']]);
    }
    if ($action === 'leave') {
        unset($_SESSION['display_name']);
        respond(200, ['message' => 'Display name cleared.']);
    }
    if ($action !== 'send') {
        respond(400, ['error' => 'Invalid action.']);
    }
    if (!isset($_SESSION['display_name'])) {
        respond(401, ['error' => 'Choose a display name first.']);
    }
    $message = $input['message'] ?? null;
    if (!is_string($message)) {
        respond(400, ['error' => 'Enter a message of 1 to 1000 characters.']);
    }
    $message = trim(str_replace(["\r\n", "\r"], "\n", $message));
    if (!preg_match('/\A[^\x00-\x08\x0B\x0C\x0E-\x1F\x7F]{1,1000}\z/u', $message)) {
        respond(400, ['error' => 'Enter a message of 1 to 1000 characters.']);
    }
}

$name = $_SESSION['display_name'] ?? null;
if ($method === 'GET' && $name === null) {
    respond(200, ['name' => null, 'messages' => []]);
}

try {
    $db = openDatabase();
    if ($method === 'POST') {
        $statement = $db->prepare('INSERT INTO chat_messages (display_name, message) VALUES (?, ?)');
        $statement->execute([$name, $message]);
        respond(201, ['message' => 'Message sent.']);
    }
    $messages = $db->query('SELECT id, display_name, message, created_at FROM chat_messages ORDER BY id DESC LIMIT 100')
        ->fetchAll(PDO::FETCH_ASSOC);
    respond(200, ['name' => $name, 'messages' => array_reverse($messages)]);
} catch (PDOException | RuntimeException $exception) {
    error_log('Chat database error: ' . $exception->getMessage());
    respond(500, ['error' => 'Database operation failed. Check the server configuration and logs.']);
}
