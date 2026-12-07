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

namespace VeraTag\PrestaShop\Core;

final readonly class RendererRequirement
{
    public function __construct(public string $fileName, public string $version)
    {
        if (!preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]*\.js\z/D', $fileName) || str_contains($fileName, '..') || !preg_match('/\A[0-9A-Za-z][0-9A-Za-z.+_-]*\z/D', $version)) {
            throw new DomainError(ErrorCode::Decode, 'Invalid renderer identity.', 400);
        }
    }

    public function json(): JsonObject
    {
        return new JsonObject(['fileName' => $this->fileName, 'scriptReleaseVersion' => $this->version]);
    }
}
