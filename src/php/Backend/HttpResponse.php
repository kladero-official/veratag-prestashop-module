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

namespace VeraTag\PrestaShop\Backend;

use VeraTag\PrestaShop\Core\DomainError;
use VeraTag\PrestaShop\Core\ErrorCode;
use VeraTag\PrestaShop\Core\JsonDecoder;
use VeraTag\PrestaShop\Core\JsonObject;

final readonly class HttpResponse
{
    public function __construct(public int $statusCode, public string $statusText, public string $contentType, public string $body, public ?string $transportError = null)
    {
    }

    public function successful(): bool
    {
        return $this->transportError === null && $this->statusCode >= 200 && $this->statusCode < 300;
    }

    public function json(): JsonObject
    {
        if (!preg_match('/\Aapplication\/(?:[A-Za-z0-9.+-]+\+)?json(?:;|$)/i', $this->contentType)) {
            throw new DomainError(ErrorCode::Backend, 'Backend returned an unexpected content type.', 502);
        }
        return JsonDecoder::object(JsonDecoder::decode($this->body));
    }
}
