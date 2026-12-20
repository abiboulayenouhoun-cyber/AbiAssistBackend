
<?php

require_once __DIR__ . '/../../src/services/GeminiService.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'POST') {
    jsonResponse(405, [
        'success' => false,
        'message' => 'Methode non autorisee.'
    ]);
}

try {

    // Vérifier l'utilisateur connecté grâce au JWT.
    $uid = AuthMiddleware::getUserId();

    $body = getJsonBody();

    // Vérifier le message.
    $message = trim($body['message'] ?? '');

    if ($message === '') {
        jsonResponse(422, [
            'success' => false,
            'message' => 'Le message est obligatoire.'
        ]);
    }

    if (mb_strlen($message) > 5000) {
        jsonResponse(422, [
            'success' => false,
            'message' => 'Message trop long (5000 caractères maximum).'
        ]);
    }

    // Récupérer les deux derniers échanges maximum.
    $history = $body['history'] ?? [];

    if (!is_array($history)) {
        jsonResponse(422, [
            'success' => false,
            'message' => 'Historique invalide.'
        ]);
    }

    $history = array_slice($history, -4);

    // Appeler Gemini.
    $gemini = new GeminiService();

    $reply = $gemini->generateReply($message, $history);

    jsonResponse(200, [
        'success' => true,
        'reply' => $reply
    ]);

} catch (Throwable $e) {

    error_log('CHAT ERROR: ' . get_class($e));
    error_log('CHAT MESSAGE: ' . $e->getMessage());

    jsonResponse(500, [
        'success' => false,
        'message' => 'Impossible de générer une réponse pour le moment.'
    ]);
}
