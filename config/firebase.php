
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
    $credentialsJson = getenv('FIREBASE_SERVICE_ACCOUNT_JSON');

    if (!$projectId || !$credentialsJson) {
        throw new RuntimeException(
            "Configuration Firebase manquante."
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
