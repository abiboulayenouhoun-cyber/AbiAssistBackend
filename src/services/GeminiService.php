
<?php

class GeminiService
{
    private string $apiKey;
    private string $model;

    public function __construct()
    {
        $this->apiKey = getenv('GEMINI_API_KEY') ?: '';
        $this->model = getenv('GEMINI_MODEL') ?: 'gemini-3.5-flash-lite';

        if ($this->apiKey === '') {
            throw new RuntimeException('Clé API Gemini non configurée.');
        }
    }

    public function generateReply(string $message, array $history = []): string
    {
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
            . $this->model . ':generateContent';

        // Instructions générales données à AbiAssist.
        $payload = [
            'systemInstruction' => [
                'parts' => [[
                    'text' =>
                        "Tu es AbiAssist, un assistant intelligent de "
                        . "gestion personnelle, financière et organisationnelle. "
                        . "Tu réponds en français de manière claire, utile et "
                        . "bienveillante. Tu donnes des conseils pratiques et "
                        . "adaptés. Ne prétends jamais connaître des données "
                        . "financières qui ne t'ont pas été fournies."
                ]]
            ],
            'contents' => []
        ];

        // Ajouter l'historique des deux derniers échanges.
        foreach ($history as $item) {
            if (
                !is_array($item) ||
                !isset($item['role'], $item['text']) ||
                !in_array($item['role'], ['user', 'model'], true) ||
                !is_string($item['text'])
            ) {
                continue;
            }

            $text = trim($item['text']);

            if ($text === '') {
                continue;
            }

            $payload['contents'][] = [
                'role' => $item['role'],
                'parts' => [
                    ['text' => $text]
                ]
            ];
        }

        // Ajouter le nouveau message.
        $payload['contents'][] = [
            'role' => 'user',
            'parts' => [
                ['text' => $message]
            ]
        ];

        $ch = curl_init($url);

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $this->apiKey
            ],
            CURLOPT_POSTFIELDS => json_encode(
                $payload,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            ),
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 60
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);

        curl_close($ch);

        if ($response === false) {
            throw new RuntimeException('Erreur réseau Gemini : ' . $curlError);
        }

        $result = json_decode($response, true);

        if ($httpCode < 200 || $httpCode >= 300) {
            error_log('GEMINI HTTP ' . $httpCode . ': ' . $response);
            throw new RuntimeException('Gemini a refusé la requête.');
        }

        $reply = $result['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if (!is_string($reply) || trim($reply) === '') {
            throw new RuntimeException('Réponse Gemini vide ou invalide.');
        }

        return trim($reply);
    }
}
