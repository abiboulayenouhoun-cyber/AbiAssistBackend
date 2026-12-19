<?php

require_once __DIR__ . '/FirestoreRestService.php';

class FirestoreService
{
    private $db;

    public function __construct()
    {
        $this->db = new FirestoreRestService();
    }

    public function findUserByEmail(string $email)
    {
        return $this->db->findDocumentByField(
            'users',
            'email',
            $email
        );
    }

    public function createUser(array $data): string
    {
        return $this->db->createDocument('users', $data);
    }

    public function getUser(string $uid)
    {
        return $this->db->getDocument('users', $uid);
    }
}