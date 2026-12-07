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

final readonly class PageSnapshot
{
    /** @param list<ContentItem> $content */
    public function __construct(public string $url, public array $content)
    {
        if ($url === '') {
            throw new DomainError(ErrorCode::Decode, 'Empty page URL.', 400);
        }
    }

    public static function fromJson(JsonObject $value): self
    {
        return new self($value->string('pageUrl', true), array_map(static fn ($entry): ContentItem => ContentItem::fromJson(JsonDecoder::object($entry)), $value->list('content')->values));
    }

    public function json(): JsonObject
    {
        return new JsonObject(['pageUrl' => $this->url, 'content' => new JsonList(array_map(static fn (ContentItem $entry): JsonObject => $entry->json(), $this->content))]);
    }
}
