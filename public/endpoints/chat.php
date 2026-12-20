
<?php

require_once __DIR__ . '/../../src/services/GeminiService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, [
        'success' => false,
        'message' => 'Methode non autorisee.'
    ]);
}

try {

    // Aucun JWT obligatoire pour le chat.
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
            'message' => 'Message trop long.'
        ]);
    }

    // Historique facultatif : deux derniers échanges.
    $history = $body['history'] ?? [];

    if (!is_array($history)) {
        jsonResponse(422, [
            'success' => false,
            'message' => 'Historique invalide.'
        ]);
    }

    $history = array_slice($history, -4);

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
