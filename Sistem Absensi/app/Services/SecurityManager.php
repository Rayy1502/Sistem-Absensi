<?php

namespace App\Services;

class SecurityManager
{
    private string $encryptionKey;
    private string $cipherAlgorithm = 'aes-256-cbc';

    public function __construct(string $key)
    {
        $this->encryptionKey = hash('sha256', $key);
    }

    public function generateQRPayload(string $employeeCode): string
    {
        $payload = json_encode([
            'employee_code' => $employeeCode,
            'timestamp' => time(),
            'type' => 'dynamic'
        ]);

        return $this->encryptPayload($payload);
    }

    public function generateStaticQRPayload(string $employeeCode): string
    {
        $payload = json_encode([
            'employee_code' => $employeeCode,
            'timestamp' => 0,
            'type' => 'static'
        ]);

        return $this->encryptPayload($payload);
    }

    private function encryptPayload(string $payload): string
    {
        $ivLength = openssl_cipher_iv_length($this->cipherAlgorithm);
        $iv = openssl_random_pseudo_bytes($ivLength);
        $encrypted = openssl_encrypt($payload, $this->cipherAlgorithm, $this->encryptionKey, 0, $iv);
        return base64_encode($iv . $encrypted);
    }

    public function validateQRPayload(string $token, int $maxAgeSeconds = 30): ?string
    {
        $decoded = base64_decode($token);
        
        if ($decoded === false) {
            return null;
        }

        $ivLength = openssl_cipher_iv_length($this->cipherAlgorithm);
        
        if (strlen($decoded) <= $ivLength) {
            return null;
        }

        $iv = substr($decoded, 0, $ivLength);
        $encrypted = substr($decoded, $ivLength);

        $decrypted = openssl_decrypt($encrypted, $this->cipherAlgorithm, $this->encryptionKey, 0, $iv);

        if ($decrypted === false) {
            return null;
        }

        $data = json_decode($decrypted, true);

        if (!isset($data['employee_code'], $data['type'])) {
            if (!isset($data['employee_code'], $data['timestamp'])) {
                return null;
            }
            $data['type'] = 'dynamic';
        }

        if ($data['type'] === 'dynamic') {
            $age = time() - $data['timestamp'];
            if ($age > $maxAgeSeconds || $age < 0) {
                return null;
            }
        }

        return $data['employee_code'];
    }
}
