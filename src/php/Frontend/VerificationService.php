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

namespace VeraTag\PrestaShop\Frontend;

use VeraTag\PrestaShop\Core\DomainError;
use VeraTag\PrestaShop\Core\ErrorCode;
use VeraTag\PrestaShop\Core\JsonDecoder;
use VeraTag\PrestaShop\Core\JsonEncoder;
use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\JsonList;
use VeraTag\PrestaShop\Host\FrontResponse;
use VeraTag\PrestaShop\Host\ShopContext;
use VeraTag\PrestaShop\Persistence\SettingsRepository;
use VeraTag\PrestaShop\Persistence\ShopLock;

final readonly class VerificationService
{
    public function __construct(private SettingsRepository $settings, private ShopContext $shop, private ShopLock $lock)
    {
    }

    public function state(): JsonObject
    {
        $token = $this->settings->string('verification_token');
        return new JsonObject(['exists' => $token !== '','token' => $token,'url' => $token === '' ? '' : $this->shop->origin() . '/.well-known/veratag-verify-' . $token . '.txt']);
    }

    public function configure(string $token): JsonObject
    {
        $token = trim($token);
        if ($token === '') {
            throw new DomainError(ErrorCode::VerificationEmpty, 'verificationFileToken must not be empty.', 400);
        }
        if (!preg_match('/\A[A-Za-z0-9_-]+\z/D', $token)) {
            throw new DomainError(ErrorCode::VerificationFormat, 'verificationFileToken may only contain letters, numbers, underscores, and dashes.', 400);
        }
        return $this->lock->run(function () use ($token): JsonObject {
            $old = $this->settings->string('verification_token');
            if ($old !== '' && $old !== $token) {
                throw new DomainError(ErrorCode::VerificationExists, 'An existing verification file must be removed before configuring a new one.', 409);
            }
            $this->settings->write('verification_token', $token);
            return $this->state();
        });
    }

    public function remove(): JsonObject
    {
        return $this->lock->run(function (): JsonObject {
            $this->settings->write('verification_token', '');
            return $this->state();
        });
    }

    public function serve(string $token): FrontResponse
    {
        $stored = $this->settings->string('verification_token');
        if ($stored === '' || !hash_equals($stored, $token)) {
            return new FrontResponse(404, 'text/plain; charset=utf-8', 'Not found');
        }
        return new FrontResponse(200, 'text/plain; charset=utf-8', $stored, ['Cache-Control' => 'no-store']);
    }
}
