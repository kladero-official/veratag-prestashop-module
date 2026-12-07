<?php

/**
 * Copyright since 2026 Kladero GmbH
 *
 * NOTICE OF LICENSE
 *
 * Licensed under the Academic Free License version 3.0
 *
 * This source file is subject to the Academic Free License version 3.0
 * that is bundled with this package in the file LICENSE.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/AFL-3.0
 *
 * @author    Kladero GmbH
 * @copyright Since 2026 Kladero GmbH
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

declare(strict_types=1);

namespace VeraTag\PrestaShop\Host;

use VeraTag\PrestaShop\Core\DomainError;
use VeraTag\PrestaShop\Core\ErrorCode;

final class SecretBox
{
    private function key(): string
    {
        $raw = getenv('VERATAG_SECRET_KEY');
        $key = is_string($raw) ? base64_decode($raw, true) : false;
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES || base64_encode($key) !== $raw) {
            throw new DomainError(ErrorCode::Credential, 'Configure a valid VERATAG_SECRET_KEY in the web and command-line environments.');
        }
        return $key;
    }

    public function fingerprint(): string
    {
        $key = $this->key();
        try {
            return hash('sha256', $key);
        } finally {
            sodium_memzero($key);
        }
    }

    public function seal(string $plaintext): string
    {
        $key = $this->key();
        try {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            return 'v1:' . base64_encode($nonce . sodium_crypto_secretbox($plaintext, $nonce, $key));
        } catch (\SodiumException $error) {
            throw new DomainError(ErrorCode::Credential, 'Unable to encrypt credential.', 500, $error);
        } finally {
            sodium_memzero($key);
        }
    }

    public function open(string $envelope): string
    {
        $key = $this->key();
        try {
            $bytes = str_starts_with($envelope, 'v1:') ? base64_decode(substr($envelope, 3), true) : false;
            if ($bytes === false || strlen($bytes) < SODIUM_CRYPTO_SECRETBOX_NONCEBYTES + SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
                throw new DomainError(ErrorCode::Credential, 'Invalid encrypted credential.');
            }
            $nonce = substr($bytes, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $plaintext = sodium_crypto_secretbox_open(substr($bytes, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, $key);
            if ($plaintext === false) {
                throw new DomainError(ErrorCode::Credential, 'Credential authentication failed.');
            }
            return $plaintext;
        } catch (\SodiumException $error) {
            throw new DomainError(ErrorCode::Credential, 'Unable to decrypt credential.', 500, $error);
        } finally {
            sodium_memzero($key);
        }
    }
}
