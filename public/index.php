<?php

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

function jsonResponse(int $status, array $data): void
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

function getJsonBody(): array
{
    $raw = file_get_contents('php://input');

    if ($raw === '') {
        return [];
    }

    $data = json_decode($raw, true);

    if (!is_array($data)) {
        jsonResponse(400, [
            'success' => false,
            'message' => 'Corps JSON invalide.'
        ]);
    }

    return $data;
}

// Autoriser les requêtes OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// Routes disponibles
$routes = [
    '/api/register' => __DIR__ . '/endpoints/register.php',
    '/api/login'    => __DIR__ . '/endpoints/login.php',
    '/api/user'     => __DIR__ . '/endpoints/user.php',
    '/api/sync'     => __DIR__ . '/endpoints/sync.php',
    '/api/chat' => __DIR__ . '/endpoints/chat.php',
    '/api/comment' => __DIR__ . '/endpoints/comment.php'

];

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Route de vérification du serveur
if ($path === '/') {
    jsonResponse(200, [
        'success' => true,
        'message' => 'AbiAssist Backend opérationnel.'
    ]);
}

if (!isset($routes[$path])) {
    jsonResponse(404, [
        'success' => false,
        'message' => 'Endpoint introuvable.'
    ]);
}

require_once __DIR__ . '/../src/services/FirestoreService.php';
require_once __DIR__ . '/../src/middleware/AuthMiddleware.php';

require $routes[$path];
