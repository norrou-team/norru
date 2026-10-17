<?php

declare(strict_types=1);

final class FlutterwaveGateway {
    private string $secretKey;
    private string $paymentsUrl;

    public function __construct() {
        $this->secretKey = trim((string)getenv('FLW_SECRET_KEY'));
        $this->paymentsUrl = trim((string)(getenv('FLW_PAYMENTS_URL') ?: 'https://api.flutterwave.com/v3/payments'));
    }

    public function configured(): bool {
        return $this->secretKey !== '';
    }

    public function createHostedPayment(array $intent, array $customer, string $redirectUrl): array {
        if (!$this->configured()) throw new RuntimeException('Flutterwave non configuré sur le serveur.');
        if (!function_exists('curl_init')) throw new RuntimeException('Extension cURL PHP requise.');
        $payload = [
            'tx_ref' => (string)$intent['intent_ref'],
            'amount' => number_format((float)$intent['amount'], 2, '.', ''),
            'currency' => strtoupper((string)$intent['currency']),
            'redirect_url' => $redirectUrl,
            'payment_options' => 'card',
            'customer' => [
                'email' => (string)($customer['cust_email'] ?? ''),
                'phonenumber' => (string)($customer['cust_phone'] ?? ''),
                'name' => (string)($customer['cust_name'] ?? 'Client NOURU'),
            ],
            'customizations' => [
                'title' => 'NOURU',
                'description' => 'Paiement commande ' . (string)$intent['payment_id'],
            ],
            'meta' => [
                'payment_id' => (string)$intent['payment_id'],
                'customer_id' => (int)$intent['customer_id'],
            ],
        ];
        $ch = curl_init($this->paymentsUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $this->secretKey, 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        if (!is_string($raw) || $raw === '') throw new RuntimeException($error ?: 'Réponse Flutterwave vide.');
        $decoded = json_decode($raw, true);
        $link = is_array($decoded) ? (string)($decoded['data']['link'] ?? '') : '';
        if ($status < 200 || $status >= 300 || $link === '') {
            throw new RuntimeException((string)($decoded['message'] ?? 'Création paiement Flutterwave impossible.'));
        }
        return ['link' => $link, 'payload' => $payload, 'response' => $decoded];
    }
}

