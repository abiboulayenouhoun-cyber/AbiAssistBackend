
<?php

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(405, [
        'success' => false,
        'message' => 'Méthode non autorisée.'
    ]);
}

try {
    $uid = AuthMiddleware::getUserId();

    $service = new FirestoreService();
    $user = $service->getUser($uid);

    if (!$user) {
        jsonResponse(404, [
            'success' => false,
            'message' => 'Utilisateur introuvable.'
        ]);
    }

    // Ne retourner que les champs autorisés.
    jsonResponse(200, [
        'success' => true,
        'user' => [
            'id' => $uid,
            'name' => $user['name'] ?? '',
            'email' => $user['email'] ?? '',
            'createdAt' => $user['createdAt'] ?? null,
            'premium' => $user['premium'] ?? false
        ]
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());

    jsonResponse(500, [
        'success' => false,
        'message' => 'Une erreur interne est survenue.'
    ]);
}
