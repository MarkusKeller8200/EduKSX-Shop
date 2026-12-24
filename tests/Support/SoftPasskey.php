<?php

namespace Tests\Support;

use EduKSX\Core\Auth\PasskeyCeremony;
use OpenSSLAsymmetricKey;
use RuntimeException;

/**
 * Passkey in Software für Tests: beantwortet die Optionen des Servers wie ein Browser (ES256, Attestation `none`,
 * Benutzerverifikation). So prüfen die Tests die echte Prüfung aus eduksx/core statt einer Attrappe.
 */
final class SoftPasskey
{
    private const PRESENT = 0x01;

    private const VERIFIED = 0x04;

    private const ATTESTED = 0x40;

    private readonly string $id;

    private readonly OpenSSLAsymmetricKey $key;

    private string $userHandle = '';

    private int $counter = 0;

    public function __construct(private readonly string $origin = 'http://localhost', public bool $isVerifying = true)
    {
        $this->id = random_bytes(32);
        $this->key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1'])
            ?: throw new RuntimeException('Kein Schlüssel');
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed> Antwort auf navigator.credentials.create()
     */
    public function create(array $options): array
    {
        $this->userHandle = (string) $options['user']['id'];
        $ec = (openssl_pkey_get_details($this->key) ?: throw new RuntimeException('Kein Schlüssel'))['ec'];
        // COSE-Schlüssel {1: 2, 3: -7, -1: 1, -2: x, -3: y}
        $cose = "\xA5\x01\x02\x03\x26\x20\x01\x21\x58\x20".str_pad($ec['x'], 32, "\0", STR_PAD_LEFT)."\x22\x58\x20".str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);
        $data = $this->authenticatorData((string) $options['rp']['id'], self::ATTESTED).str_repeat("\0", 16).pack('n', strlen($this->id)).$this->id.$cose;
        // {"fmt": "none", "attStmt": {}, "authData": bytes}
        $attestation = "\xA3\x63fmt\x64none\x67attStmt\xA0\x68authData\x59".pack('n', strlen($data)).$data;

        return $this->credential([
            'clientDataJSON' => PasskeyCeremony::encode($this->clientData('webauthn.create', $options)),
            'attestationObject' => PasskeyCeremony::encode($attestation),
            'transports' => ['internal'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed> Antwort auf navigator.credentials.get()
     */
    public function get(array $options): array
    {
        $this->counter++;
        $data = $this->authenticatorData((string) $options['rpId']);
        $client = $this->clientData('webauthn.get', $options);
        openssl_sign($data.hash('sha256', $client, true), $signature, $this->key, OPENSSL_ALGO_SHA256);

        return $this->credential([
            'clientDataJSON' => PasskeyCeremony::encode($client),
            'authenticatorData' => PasskeyCeremony::encode($data),
            'signature' => PasskeyCeremony::encode($signature),
            'userHandle' => $this->userHandle,
        ]);
    }

    private function authenticatorData(string $rpId, int $flags = 0): string
    {
        return hash('sha256', $rpId, true).pack('C', $flags | self::PRESENT | ($this->isVerifying ? self::VERIFIED : 0)).pack('N', $this->counter);
    }

    /** @param  array<string, mixed>  $options */
    private function clientData(string $type, array $options): string
    {
        return json_encode(['type' => $type, 'challenge' => $options['challenge'], 'origin' => $this->origin, 'crossOrigin' => false], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    }

    /**
     * @param  array<string, mixed>  $response
     * @return array<string, mixed>
     */
    private function credential(array $response): array
    {
        $id = PasskeyCeremony::encode($this->id);

        return ['id' => $id, 'rawId' => $id, 'type' => 'public-key', 'authenticatorAttachment' => 'platform', 'clientExtensionResults' => [], 'response' => $response];
    }
}
