<?php

namespace ByTIC\Auth\Tests\Services;

use ByTIC\Auth\Services\JWTManager;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Signer\Rsa\Sha256;
use PHPUnit\Framework\TestCase;

class JWTManagerTest extends TestCase
{
    public function testValidatesRsaSignatures(): void
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        self::assertNotFalse($key);
        self::assertTrue(openssl_pkey_export($key, $privateKey));
        $details = openssl_pkey_get_details($key);
        self::assertNotFalse($details);

        $configuration = Configuration::forAsymmetricSigner(
            new Sha256(),
            InMemory::plainText($privateKey),
            InMemory::plainText($details['key'])
        );
        $token = $configuration->builder()
            ->issuedAt(new \DateTimeImmutable('-1 minute'))
            ->expiresAt(new \DateTimeImmutable('+1 hour'))
            ->relatedTo('users|1')
            ->getToken($configuration->signer(), $configuration->signingKey())
            ->toString();

        $manager = new JWTManager();
        self::assertSame('users|1', $manager->parse($token, $details['key'])->claims()->get('sub'));

        $parts = explode('.', $token);
        $parts[2][0] = $parts[2][0] === 'A' ? 'B' : 'A';

        $this->expectException(\Exception::class);
        $manager->parse(implode('.', $parts), $details['key']);
    }
}
