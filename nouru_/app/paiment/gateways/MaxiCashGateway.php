<?php

declare(strict_types=1);

final class MaxiCashGateway {
    private string $merchantId;
    private string $merchantPassword;
    private string $endpoint;

    public function __construct() {
        $this->merchantId = trim((string)getenv('MAXICASH_MERCHANT_ID'));
        $this->merchantPassword = trim((string)getenv('MAXICASH_MERCHANT_PASSWORD'));
        $this->endpoint = trim((string)(getenv('MAXICASH_API_URL') ?: 'https://api-testbed.maxicashme.com/PayEntryPost'));
    }

    public function configured(): bool {
        return $this->merchantId !== '' && $this->merchantPassword !== '';
    }

    public function endpoint(): string {
        return $this->endpoint;
    }

    public function formFields(array $intent, array $customer, array $callbacks): array {
        if (!$this->configured()) throw new RuntimeException('MaxiCash non configuré sur le serveur.');
        $name = trim((string)($customer['cust_name'] ?? 'Client NOURU'));
        $parts = preg_split('/\s+/', $name, 2) ?: [];
        return [
            'PayType' => 'MaxiCash',
            'amount' => (string)max(1, (int)round(((float)$intent['amount']) * 100)),
            'currency' => strtoupper((string)$intent['currency']),
            'phone' => (string)($intent['phone'] ?: ($customer['cust_phone'] ?? '')),
            'email' => (string)($customer['cust_email'] ?? ''),
            'firstName' => (string)($parts[0] ?? 'Client'),
            'lastName' => (string)($parts[1] ?? 'NOURU'),
            'merchantName' => 'NOURU',
            'description' => 'Commande marketplace NOURU',
            'merchantId' => $this->merchantId,
            'merchantPassword' => $this->merchantPassword,
            'language' => 'fr',
            'reference' => (string)$intent['intent_ref'],
            'accepturl' => (string)$callbacks['success'],
            'cancelurl' => (string)$callbacks['cancel'],
            'declineurl' => (string)$callbacks['decline'],
            'notifyurl' => (string)$callbacks['notify'],
        ];
    }
}

