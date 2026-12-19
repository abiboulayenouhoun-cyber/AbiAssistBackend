
<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Google\Auth\Credentials\ServiceAccountCredentials;
use GuzzleHttp\Client;

function getFirestoreCredentials(): array
{
    $path = getenv('FIREBASE_CREDENTIALS_PATH');
    $json = getenv('FIREBASE_SERVICE_ACCOUNT_JSON');

    if ($path) {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException("Fichier Firebase inaccessible.");
        }

        $json = file_get_contents($path);
    }

    if (!$json) {
        throw new RuntimeException("Identifiants Firebase manquants.");
    }

    $credentials = json_decode($json, true);

    if (!is_array($credentials)) {
        throw new RuntimeException("Identifiants Firebase invalides.");
    }

    return $credentials;
}

function getFirestoreToken(): string
{
    static $token = null;

    if ($token !== null) {
        return $token;
    }

    $credentials = new ServiceAccountCredentials(
        ['https://www.googleapis.com/auth/datastore'],
        getFirestoreCredentials()
    );

    $tokenData = $credentials->fetchAuthToken();

    if (empty($tokenData['access_token'])) {
        throw new RuntimeException("Impossible d'obtenir le jeton Google.");
    }

    $token = $tokenData['access_token'];

    return $token;
}

function getFirestoreHttp(): Client
{
    static $client = null;

    if ($client !== null) {
        return $client;
    }

    $projectId = getenv('FIREBASE_PROJECT_ID');

    if (!$projectId) {
        throw new RuntimeException("FIREBASE_PROJECT_ID manquant.");
    }

    $client = new Client([
        'base_uri' => 'https://firestore.googleapis.com/v1/',
        'headers' => [
            'Authorization' => 'Bearer ' . getFirestoreToken(),
            'Content-Type' => 'application/json'
        ],
        'timeout' => 30
    ]);

    return $client;
}

function getFirestoreDocumentPath(string $collection, string $document): string
{
    $projectId = getenv('FIREBASE_PROJECT_ID');

    if (!$projectId) {
        throw new RuntimeException("FIREBASE_PROJECT_ID manquant.");
    }

    return "projects/$projectId/databases/(default)/documents/$collection/$document";
}

