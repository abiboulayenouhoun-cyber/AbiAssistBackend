
<?php

use Firebase\JWT\JWT;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, ['success' => false, 'message' => 'Méthode non autorisée.']);
}

try {
    $body = getJsonBody();

    $email = strtolower(trim($body['email'] ?? ''));
    $password = $body['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)
        || !is_string($password) || $password === '') {
        jsonResponse(422, [
            'success' => false,
            'message' => 'Email ou mot de passe invalide.'
        ]);
    }

    $service = new FirestoreService();
    $user = $service->findUserByEmail($email);

    if (!$user || !password_verify($password, $user['passwordHash'] ?? '')) {
        jsonResponse(401, [
            'success' => false,
            'message' => 'Identifiants incorrects.'
        ]);
    }

    $secret = getenv('JWT_SECRET');

    if (!$secret) {
        throw new RuntimeException('JWT_SECRET manquant.');
    }

    $now = time();

    $token = JWT::encode([
        'sub' => $user['id'],
        'iat' => $now,
        'exp' => $now + (7 * 24 * 60 * 60)
    ], $secret, 'HS256');

    jsonResponse(200, [
        'success' => true,
        'message' => 'Connexion réussie.',
        'token' => $token,
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email']
        ]
    ]);

} catch (Throwable $e) {
    error_log($e->getMessage());

    jsonResponse(500, [
        'success' => false,
        'message' => 'Une erreur interne est survenue.'
    ]);
}
