<?php

declare(strict_types=1);

use OpenPayments\ApiClient;
use OpenPayments\Models\JsonWebKeySet;
use OpenPayments\Models\WalletAddress;
use OpenPayments\Services\WalletAddressService;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class WalletAddressServiceTest extends TestCase
{
    private ApiClient $apiClient;

    private WalletAddressService $service;

    protected function setUp(): void
    {
        /** @var MockObject&ApiClient $apiClient */
        $this->apiClient = $this->createMock(ApiClient::class);
        $this->service = new WalletAddressService($this->apiClient);
    }

    public function test_get_throws_exception_if_url_missing(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Missing required url for get wallet address');
        $this->service->get([]);
    }

    public function test_get_returns_wallet_address(): void
    {
        $walletData = ['id' => 'wallet123', 'address' => 'user@ilp.interledger-test.dev'];
        $this->apiClient
            ->expects($this->once())
            ->method('request')
            ->with('GET', 'https://ilp.interledger-test.dev/wallet')
            ->willReturn($walletData);

        $wallet = $this->service->get(['url' => 'https://ilp.interledger-test.dev/wallet']);

        $this->assertInstanceOf(WalletAddress::class, $wallet);
    }

    public function test_get_throws_exception_on_error_response(): void
    {
        $this->expectException(UnexpectedValueException::class);
        $this->apiClient
            ->method('request')
            ->willReturn(['error' => 'not found']);

        $this->service->get(['url' => 'https://ilp.interledger-test.dev/wallet']);
    }

    public function test_get_keys_returns_json_web_key_set(): void
    {
        $keysData = ['keys' => [[
            'kid' => 'key1',
            'alg' => 'EdDSA',
            'kty' => 'OKP',
            'crv' => 'Ed25519',
            'x' => '11qYAYKxCrfVS_7TyWQHOg7hcvPapiMlrwIaaPcHURo',
        ]]];
        $this->apiClient
            ->expects($this->once())
            ->method('request')
            ->with('GET', 'https://ilp.interledger-test.dev/wallet/jwks.json')
            ->willReturn($keysData);

        $result = $this->service->getKeys(['url' => 'https://ilp.interledger-test.dev/wallet']);
        $this->assertInstanceOf(JsonWebKeySet::class, $result);
        $this->assertCount(1, $result->keys);
    }

    public function test_get_keys_skips_unsupported_key_types(): void
    {
        $keysData = ['keys' => [
            [
                'kid' => 'key1',
                'alg' => 'EdDSA',
                'kty' => 'OKP',
                'crv' => 'Ed25519',
                'x' => '11qYAYKxCrfVS_7TyWQHOg7hcvPapiMlrwIaaPcHURo',
            ],
            ['kid' => 'rsa-key', 'alg' => 'RS256', 'kty' => 'RSA', 'n' => 'abc', 'e' => 'AQAB'],
        ]];
        $this->apiClient
            ->expects($this->once())
            ->method('request')
            ->willReturn($keysData);

        $result = $this->service->getKeys(['url' => 'https://ilp.interledger-test.dev/wallet']);
        $this->assertCount(1, $result->keys);
        $this->assertSame('key1', $result->keys[0]->kid);
    }

    public function test_get_keys_still_rejects_a_malformed_ed25519_key(): void
    {
        $keysData = ['keys' => [
            [
                'kid' => 'key1',
                'alg' => 'EdDSA',
                'kty' => 'OKP',
                'crv' => 'Ed25519',
                'x' => '11qYAYKxCrfVS_7TyWQHOg7hcvPapiMlrwIaaPcHURo',
            ],
            ['alg' => 'EdDSA', 'kty' => 'OKP', 'crv' => 'Ed25519', 'x' => 'abc'],
        ]];
        $this->apiClient
            ->expects($this->once())
            ->method('request')
            ->willReturn($keysData);

        $this->expectException(InvalidArgumentException::class);
        $this->service->getKeys(['url' => 'https://ilp.interledger-test.dev/wallet']);
    }

    public function test_get_keys_rejects_a_non_array_keys_collection(): void
    {
        $this->apiClient
            ->expects($this->once())
            ->method('request')
            ->willReturn(['keys' => 'bad']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('JWKS keys must be an array');
        $this->service->getKeys(['url' => 'https://ilp.interledger-test.dev/wallet']);
    }

    public function test_get_keys_rejects_an_unsupported_key_missing_alg(): void
    {
        $keysData = ['keys' => [
            [
                'kid' => 'key1',
                'alg' => 'EdDSA',
                'kty' => 'OKP',
                'crv' => 'Ed25519',
                'x' => '11qYAYKxCrfVS_7TyWQHOg7hcvPapiMlrwIaaPcHURo',
            ],
            ['kid' => 'rsa-key', 'kty' => 'RSA'],
        ]];
        $this->apiClient
            ->expects($this->once())
            ->method('request')
            ->willReturn($keysData);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Missing required field: alg');
        $this->service->getKeys(['url' => 'https://ilp.interledger-test.dev/wallet']);
    }

    public function test_get_keys_throws_exception_if_url_missing(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->getKeys([]);
    }

    #[IgnoreDeprecations]
    public function test_get_did_document_returns_array(): void
    {
        $didData = ['id' => 'did:example:123'];
        $this->apiClient
            ->expects($this->once())
            ->method('request')
            ->with('GET', 'https://ilp.interledger-test.dev/wallet/did.json')
            ->willReturn($didData);

        $this->expectUserDeprecationMessageMatches('/getDIDDocument\(\) is deprecated/');

        $result = $this->service->getDIDDocument(['url' => 'https://ilp.interledger-test.dev/wallet']);
        $this->assertEquals($didData, $result);
    }

    public function test_get_did_document_triggers_deprecation_notice(): void
    {
        $this->apiClient->method('request')->willReturn(['id' => 'did:example:123']);

        $deprecationTriggered = false;
        set_error_handler(function (int $errno, string $errstr) use (&$deprecationTriggered): bool {
            if ($errno === E_USER_DEPRECATED && str_contains($errstr, 'getDIDDocument')) {
                $deprecationTriggered = true;

                return true;
            }

            return false;
        });

        try {
            $this->service->getDIDDocument(['url' => 'https://ilp.interledger-test.dev/wallet']);
        } finally {
            restore_error_handler();
        }

        $this->assertTrue($deprecationTriggered, 'getDIDDocument() should trigger an E_USER_DEPRECATED notice');
    }

    #[IgnoreDeprecations]
    public function test_get_did_document_throws_exception_if_url_missing(): void
    {
        $this->expectUserDeprecationMessageMatches('/getDIDDocument\(\) is deprecated/');
        $this->expectException(InvalidArgumentException::class);
        $this->service->getDIDDocument([]);
    }
}
