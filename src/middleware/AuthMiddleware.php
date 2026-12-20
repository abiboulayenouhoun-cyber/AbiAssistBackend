<?php

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthMiddleware
{
    public static function getUserId(): string
    {
        $secret = getenv('JWT_SECRET');

        if (!$secret) {
            throw new RuntimeException(
                "Configuration JWT manquante."
            );
        }

        $header = $_SERVER['HTTP_AUTHORIZATION']
    ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
    ?? '';

if ($header === '') {
    error_log('AUTH DEBUG: Authorization header absent.');
} else {
    error_log('AUTH DEBUG: Authorization header reçu.');
}

        if (!preg_match('/Bearer\s+(.+)/i', $header, $matches)) {
            jsonResponse(401, [
                'success' => false,
                'message' => 'Authentification requise.'
            ]);
        }

        try {
            $decoded = JWT::decode(
                trim($matches[1]),
                new Key($secret, 'HS256')
            );

            if (empty($decoded->sub)) {
                throw new RuntimeException("Token invalide.");
            }

            return $decoded->sub;

        } catch (Throwable $e) {
            jsonResponse(401, [
                'success' => false,
                'message' => 'Session invalide ou expirée.'
            ]);
        }
    }
}
