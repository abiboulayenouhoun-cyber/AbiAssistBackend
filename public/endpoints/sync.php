
<?php

$method = $_SERVER['REQUEST_METHOD'];

try {
    // Recuperer l'utilisateur authentifie depuis le JWT.
    $uid = AuthMiddleware::getUserId();

    $db = getFirestore();

    $documentRef = $db
        ->collection('user_data')
        ->document($uid);

    // ==========================================
    // GET : Recuperer la sauvegarde distante
    // ==========================================
    if ($method === 'GET') {

        $document = $documentRef->snapshot();

        if (!$document->exists()) {
            jsonResponse(200, [
                'success' => true,
                'exists' => false,
                'message' => 'Aucune sauvegarde distante.',
                'data' => null,
                'updatedAt' => null
            ]);
        }

        $savedData = $document->data();

        jsonResponse(200, [
            'success' => true,
            'exists' => true,
            'data' => $savedData['data'] ?? [],
            'updatedAt' => $savedData['updatedAt'] ?? null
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

        // Seules ces sept tables sont synchronisees.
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

        // Verifier la taille des donnees.
        $json = json_encode($data);

        if ($json === false || strlen($json) > 10425760) {
            jsonResponse(413, [
                'success' => false,
                'message' => 'Donnees trop volumineuses.'
            ]);
        }

        // Date UTC generee par le serveur, jamais par Android.
        $updatedAt = gmdate('Y-m-d\TH:i:s\Z');

        // Remplacer integralement la sauvegarde precedente.
        $documentRef->set([
            'data' => $data,
            'updatedAt' => $updatedAt
        ]);

        jsonResponse(200, [
            'success' => true,
            'message' => 'Synchronisation reussie.',
            'updatedAt' => $updatedAt
        ]);
    }

    // ==========================================
    // Autres methodes interdites
    // ==========================================
    jsonResponse(405, [
        'success' => false,
        'message' => 'Methode non autorisee.'
    ]);

} catch (Throwable $e) {

    error_log($e->getMessage());

    jsonResponse(500, [
        'success' => false,
        'message' => 'Une erreur interne est survenue.'
    ]);
}
