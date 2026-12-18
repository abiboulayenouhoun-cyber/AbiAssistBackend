
<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, ['success' => false, 'message' => 'Méthode non autorisée.']);
}

try {
    $uid = AuthMiddleware::getUserId();
    $body = getJsonBody();

    if (!isset($body['data']) || !is_array($body['data'])) {
        jsonResponse(422, [
            'success' => false,
            'message' => 'Les données à synchroniser sont invalides.'
        ]);
    }

    $json = json_encode($body['data']);

    if ($json === false || strlen($json) > 700000) {
        jsonResponse(413, [
            'success' => false,
            'message' => 'Données trop volumineuses.'
        ]);
    }

    $db = getFirestore();

    $db->collection('user_data')
       ->document($uid)
       ->set([
           'data' => $body['data'],
           'updatedAt' => date('c')
       ]);

    jsonResponse(200, [
        'success' => true,
        'message' => 'Synchronisation réussie.'
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());

    jsonResponse(500, [
        'success' => false,
        'message' => 'Échec de la synchronisation.'
    ]);
}
