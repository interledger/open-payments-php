<?php

declare(strict_types=1);

namespace OpenPayments\Models;

class JsonWebKeySet
{
    public readonly array $keys;

    public function __construct(array $data)
    {
        if (! isset($data['keys']) || ! is_array($data['keys'])) {
            throw new \InvalidArgumentException('JWKS keys must be an array');
        }

        $keys = [];
        foreach ($data['keys'] as $key) {
            if (! is_array($key)) {
                throw new \InvalidArgumentException('Each JWKS key must be an object');
            }
            // A missing kid or alg is still an error, including on a key this reader would skip.
            if (! isset($key['kid'])) {
                throw new \InvalidArgumentException('Missing required field: kid');
            }
            if (! isset($key['alg'])) {
                throw new \InvalidArgumentException('Missing required field: alg');
            }
            if (! self::isSupportedKey($key)) {
                continue;
            }
            $keys[] = new JsonWebKey($key);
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
