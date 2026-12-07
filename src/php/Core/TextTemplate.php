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

final readonly class TextTemplate
{
    /** @param list<Issue> $issues @param array<string,string> $texts */
    public function __construct(public string $name, public array $issues, public array $texts)
    {
    }

    public static function fromJson(JsonObject $value): self
    {
        $texts = [];
        foreach ($value->object('texts')->values as $language => $text) {
            if (!is_string($text)) {
                throw new DomainError(ErrorCode::Decode, 'Invalid template text.', 400);
            }
            $texts[$language] = $text;
        }
        return new self($value->string('name'), Issue::list($value->list('issues')), $texts);
    }

    public function json(): JsonObject
    {
        return new JsonObject(['name' => $this->name, 'issues' => new JsonList(array_map(static fn (Issue $issue): JsonObject => $issue->json(), $this->issues)), 'texts' => new JsonObject($this->texts)]);
    }
}
