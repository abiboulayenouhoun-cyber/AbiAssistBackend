
<?php

require_once __DIR__ . '/../../config/firebase.php';

use GuzzleHttp\Exception\GuzzleException;

class FirestoreRestService
{
    private $http;
    private $projectId;

    public function __construct()
    {
        $this->http = getFirestoreHttp();
        $this->projectId = getenv('FIREBASE_PROJECT_ID');
    }

    private function encodeValue($value): array
    {
        if ($value === null) {
            return ['nullValue' => null];
        }

        if (is_bool($value)) {
            return ['booleanValue' => $value];
        }

        if (is_int($value)) {
            return ['integerValue' => (string) $value];
        }

        if (is_float($value)) {
            return ['doubleValue' => $value];
        }

        if (is_string($value)) {
            return ['stringValue' => $value];
        }

        if (is_array($value)) {
            if (array_is_list($value)) {
                return [
                    'arrayValue' => [
                        'values' => array_map(
                            fn($item) => $this->encodeValue($item),
                            $value
                        )
                    ]
                ];
            }

            $fields = [];

            foreach ($value as $key => $item) {
                $fields[$key] = $this->encodeValue($item);
            }

            return ['mapValue' => ['fields' => $fields]];
        }

        throw new InvalidArgumentException('Type de donnÃƒÂ©e Firestore non pris en charge.');
    }

    private function decodeValue(array $value)
    {
        if (isset($value['nullValue'])) return null;
        if (isset($value['stringValue'])) return $value['stringValue'];
        if (isset($value['booleanValue'])) return $value['booleanValue'];
        if (isset($value['integerValue'])) return (int) $value['integerValue'];
        if (isset($value['doubleValue'])) return (float) $value['doubleValue'];
        if (isset($value['timestampValue'])) return $value['timestampValue'];

        if (isset($value['arrayValue']['values'])) {
            return array_map(
                fn($item) => $this->decodeValue($item),
                $value['arrayValue']['values']
            );
        }

        if (isset($value['mapValue']['fields'])) {
            $result = [];

            foreach ($value['mapValue']['fields'] as $key => $item) {
                $result[$key] = $this->decodeValue($item);
            }

            return $result;
        }

        return null;
    }

    private function encodeFields(array $data): array
    {
        $fields = [];

        foreach ($data as $key => $value) {
            $fields[$key] = $this->encodeValue($value);
        }

        return $fields;
    }

    private function decodeDocument(array $document): array
    {
        $data = [];

        foreach ($document['fields'] ?? [] as $key => $value) {
            $data[$key] = $this->decodeValue($value);
        }

        return $data;
    }

    private function documentPath(string $collection, string $id): string
    {
        return getFirestoreDocumentPath($collection, $id);
    }

    public function getDocument(string $collection, string $id): ?array
    {
        try {
            $response = $this->http->get(
                $this->documentPath($collection, $id)
            );

            return $this->decodeDocument(
                json_decode($response->getBody()->getContents(), true)
            );

        } catch (GuzzleException $e) {
            if ($e->getCode() === 404) {
                return null;
            }

            throw $e;
        }
    }

    public function createDocument(string $collection, array $data): string
    {
        $response = $this->http->post(
            "projects/{$this->projectId}/databases/(default)/documents/$collection",
            [
                'json' => [
                    'fields' => $this->encodeFields($data)
                ]
            ]
        );

        $document = json_decode($response->getBody()->getContents(), true);

        return basename($document['name']);
    }

    public function findDocumentByField(
        string $collection,
        string $field,
        $value
    ): ?array {
        $response = $this->http->post(
            "projects/{$this->projectId}/databases/(default)/documents:runQuery",
            [
                'json' => [
                    'structuredQuery' => [
                        'from' => [
                            ['collectionId' => $collection]
                        ],
                        'where' => [
                            'fieldFilter' => [
                                'field' => ['fieldPath' => $field],
                                'op' => 'EQUAL',
                                'value' => $this->encodeValue($value)
                            ]
                        ],
                        'limit' => 1
                    ]
                ]
            ]
        );

        $results = json_decode($response->getBody()->getContents(), true);

        foreach ($results as $result) {
            if (isset($result['document'])) {
                $document = $result['document'];
                return [
                    'id' => basename($document['name']),
                    ...$this->decodeDocument($document)
                ];
            }
        }

        return null;
    }

    public function setDocument(
        string $collection,
        string $id,
        array $data
    ): void {
        $this->http->patch(
            $this->documentPath($collection, $id),
            [
                'json' => [
                    'fields' => $this->encodeFields($data)
                ]
            ]
        );
    }
}
