
<?php

require_once __DIR__ . '/../../src/services/FirestoreRestService.php';

$method = $_SERVER['REQUEST_METHOD'];

try {

    // Cet endpoint est public : aucun JWT nécessaire.
    if ($method !== 'POST') {
        jsonResponse(405, [
            'success' => false,
            'message' => 'Methode non autorisee.'
        ]);
    }

    // Lire le commentaire envoyé.
    $body = getJsonBody();

    if (!isset($body['comment']) || !is_string($body['comment'])) {
        jsonResponse(422, [
            'success' => false,
            'message' => 'Le commentaire est obligatoire.'
        ]);
    }

    $comment = trim($body['comment']);

    // Refuser les commentaires vides.
    if ($comment === '') {
        jsonResponse(422, [
            'success' => false,
            'message' => 'Le commentaire ne peut pas etre vide.'
        ]);
    }

    // Limiter la taille du commentaire à 5000 octets.
    if (strlen($comment) > 5000) {
        jsonResponse(413, [
            'success' => false,
            'message' => 'Le commentaire est trop long.'
        ]);
    }

    $db = new FirestoreRestService();

    // Document unique partagé par tous les utilisateurs.
    $collection = 'commentaires';
    $documentId = 'global';

    // Récupérer le document existant.
    $document = $db->getDocument($collection, $documentId);

    // Si le document n'existe pas encore, commencer avec un tableau vide.
    $comments = [];

    if ($document !== null) {
        $comments = $document['comments'] ?? [];

        if (!is_array($comments)) {
            $comments = [];
        }
    }

    // Ajouter le nouveau commentaire.
    $newComment = [
        'text' => $comment,
        'createdAt' => gmdate('Y-m-d\TH:i:s\Z')
    ];

    $comments[] = $newComment;

    // Vérifier la taille totale avant l'enregistrement.
    $json = json_encode($comments, JSON_UNESCAPED_UNICODE);

    if ($json === false || strlen($json) > 900000) {
        jsonResponse(413, [
            'success' => false,
            'message' => 'Le stockage des commentaires a atteint sa limite.'
        ]);
    }

    // Créer ou mettre à jour le document.
    $db->setDocument($collection, $documentId, [
        'comments' => $comments
    ]);

    jsonResponse(200, [
        'success' => true,
        'message' => 'Commentaire enregistre avec succes.',
        'comment' => $newComment
    ]);

} catch (Throwable $e) {

    error_log('COMMENT ERROR: ' . get_class($e));
    error_log('COMMENT MESSAGE: ' . $e->getMessage());

    jsonResponse(500, [
        'success' => false,
        'message' => 'Impossible d\'enregistrer le commentaire.'
    ]);
}
