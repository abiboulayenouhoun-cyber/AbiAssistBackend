
<?php

require_once __DIR__ . '/../../config/firebase.php';

class FirestoreService
{
    private $db;

    public function __construct()
    {
        $this->db = getFirestore();
    }

    public function findUserByEmail(string $email)
    {
        $documents = $this->db
            ->collection('users')
            ->where('email', '=', $email)
            ->limit(1)
            ->documents();

        foreach ($documents as $document) {
            if ($document->exists()) {
                return [
                    'id' => $document->id(),
                    ...$document->data()
                ];
            }
        }

        return null;
    }

    public function createUser(array $data): string
    {
        $document = $this->db
            ->collection('users')
            ->add($data);

        return $document->id();
    }

    public function getUser(string $uid)
    {
        $document = $this->db
            ->collection('users')
            ->document($uid)
            ->snapshot();

        if (!$document->exists()) {
            return null;
        }

        return $document->data();
    }
}
