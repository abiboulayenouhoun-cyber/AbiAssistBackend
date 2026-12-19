
<?php

require_once __DIR__ . '/../../src/services/FirestoreRestService.php';

$method = $_SERVER['REQUEST_METHOD'];

try {

    // Utilisateur authentifiÃ© depuis le JWT.
    $uid = AuthMiddleware::getUserId();

    $db = new FirestoreRestService();

    // ==========================================
    // GET : Recuperer la sauvegarde distante
    // ==========================================
    if ($method === 'GET') {

        $document = $db->getDocument('user_data', $uid);

        if ($document === null) {
            jsonResponse(200, [
                'success' => true,
                'exists' => false,
                'message' => 'Aucune sauvegarde distante.',
                'data' => null,
                'updatedAt' => null
            ]);
        }

        jsonResponse(200, [
            'success' => true,
            'exists' => true,
            'data' => $document['data'] ?? [],
            'updatedAt' => $document['updatedAt'] ?? null
        ]);
    }

    // ==========================================
    // POST : Enregistrer la sauvegarde distante
    // ==========================================
    if ($method === 'POST') {

        $body = getJsonBody();

        if (!isset($body['data']) || !is_array($body['data'])) {
            jsonResponse(422, [
                'success' => false,
                'message' => 'Donnees de synchronisation invalides.'
            ]);
        }

        $allowedTables = [
            'alarm',
            'chat',
            'depenses',
            'information_mois',
            'objectifs',
            'revenue',
            'settings'
        ];

        $data = [];

        foreach ($allowedTables as $table) {

            if (!isset($body['data'][$table]) ||
                !is_array($body['data'][$table])) {

                jsonResponse(422, [
                    'success' => false,
                    'message' => "Table manquante ou invalide : $table"
                ]);
            }

            $data[$table] = $body['data'][$table];
        }

        // VÃ©rification de la taille.
        $json = json_encode($data);

        if ($json === false || strlen($json) > 10425760) {
            jsonResponse(413, [
                'success' => false,
                'message' => 'Donnees trop volumineuses.'
            ]);
        }

        // Date UTC gÃ©nÃ©rÃ©e par le serveur.
        $updatedAt = gmdate('Y-m-d\TH:i:s\Z');

        // Remplacement intÃ©gral de la sauvegarde.
        $db->setDocument('user_data', $uid, [
            'data' => $data,
            'updatedAt' => $updatedAt
        ]);

        jsonResponse(200, [
            'success' => true,
            'message' => 'Synchronisation reussie.',
            'updatedAt' => $updatedAt
        ]);
    }

    jsonResponse(405, [
        'success' => false,
        'message' => 'Methode non autorisee.'
    ]);

} catch (Throwable $e) {

    error_log('SYNC ERROR: ' . get_class($e));
    error_log('SYNC MESSAGE: ' . $e->getMessage());

    jsonResponse(500, [
        'success' => false,
        'message' => 'Une erreur interne est survenue.'
    ]);
}
