<?php

declare(strict_types=1);

namespace OpenPayments\Models;

class JsonWebKeySet
{
    public readonly array $keys;

    public function __construct(array $data)
    {
        $keys = [];
        foreach ($data['keys'] ?? [] as $key) {
            if (! is_array($key) || self::isSupportedKey($key)) {
                $keys[] = new JsonWebKey($key);
            }
        }
        $this->keys = $keys;
    }

    private static function isSupportedKey(array $key): bool
    {
        $expected = ['alg' => 'EdDSA', 'kty' => 'OKP', 'crv' => 'Ed25519'];
        foreach ($expected as $field => $value) {
            if (isset($key[$field]) && is_string($key[$field]) && $key[$field] !== $value) {
                return false;
            }
        }

        return true;
    }

    public function toArray(): array
    {
        return ['keys' => array_map(fn ($key) => $key->toArray(), $this->keys)];
    }
}
