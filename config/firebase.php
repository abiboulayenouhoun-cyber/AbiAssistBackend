
<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Google\Cloud\Firestore\FirestoreClient;

function getFirestore(): FirestoreClient
{
    static $db = null;

    if ($db !== null) {
        return $db;
    }

    $projectId = getenv('FIREBASE_PROJECT_ID');

    // Deux possibilités : fichier secret ou variable JSON.
    $credentialsPath = getenv('FIREBASE_CREDENTIALS_PATH');
    $credentialsJson = getenv('FIREBASE_SERVICE_ACCOUNT_JSON');

    if (!$projectId) {
        throw new RuntimeException(
            "Identifiant du projet Firebase manquant."
        );
    }

    // Priorité au fichier secret.
    if ($credentialsPath) {

        if (!is_file($credentialsPath) || !is_readable($credentialsPath)) {
            throw new RuntimeException(
                "Fichier d'identifiants Firebase inaccessible."
            );
        }

        $credentialsJson = file_get_contents($credentialsPath);
    }

    if (!$credentialsJson) {
        throw new RuntimeException(
            "Identifiants Firebase manquants."
        );
    }

    $credentials = json_decode($credentialsJson, true);

    if (!is_array($credentials)) {
        throw new RuntimeException(
            "Identifiants Firebase invalides."
        );
    }

    $db = new FirestoreClient([
        'projectId' => $projectId,
        'keyFile' => $credentials,
        'transport' => 'rest'
    ]);

    return $db;
}
