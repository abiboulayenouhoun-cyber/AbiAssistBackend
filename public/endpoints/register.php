<?php

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, ['success' => false, 'message' => 'Méthode non autorisée.']);
}

try {
    $body = getJsonBody();

    $name = trim($body['name'] ?? '');
    $email = strtolower(trim($body['email'] ?? ''));
    $password = $body['password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)
        || !is_string($password) || strlen($password) < 6 ) {
        jsonResponse(422, [
            'success' => false,
            'message' => 'Informations invalides. Mot de passe : 6 caractères minimum.'
        ]);
    }

    $service = new FirestoreService();

    if ($service->findUserByEmail($email) !== null) {
        jsonResponse(409, [
            'success' => false,
            'message' => 'Cette adresse email est déjà utilisée.'
        ]);
    }

    $uid = $service->createUser([
        'name' => $name,
        'email' => $email,
        'passwordHash' => password_hash($password, PASSWORD_DEFAULT),
        'createdAt' => date('c'),
        'premium' => false
    ]);

    jsonResponse(201, [
        'success' => true,
        'message' => 'Inscription réussie.',
        'user' => [
            'id' => $uid,
            'name' => $name,
            'email' => $email
        ]
    ]);

}  catch (Throwable $e) {

    error_log("REGISTER ERROR: " . get_class($e));
    error_log("REGISTER MESSAGE: " . $e->getMessage());
    error_log("REGISTER FILE: " . $e->getFile());
    error_log("REGISTER LINE: " . $e->getLine());

    jsonResponse(500, [
        'success' => false,
        'message' => 'Une erreur interne est survenue.'
    ]);
}
