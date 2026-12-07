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

final readonly class Issue
{
    public function __construct(public ?int $id, public string $reason, public IssueImpact $impact, public string $message, public ?string $detectedAt)
    {
    }

    public static function fromJson(JsonObject $value): self
    {
        $impact = IssueImpact::tryFrom($value->string('impact'));
        if ($impact === null) {
            throw new DomainError(ErrorCode::Decode, 'Invalid issue impact.', 400);
        }
        return new self($value->get('id') === null ? null : $value->integer('id'), $value->string('reason', true), $impact, $value->string('message'), $value->nullableString('detectedAt'));
    }

    /** @return list<self> */
    public static function list(JsonList $value): array
    {
        return array_map(static fn ($entry): self => self::fromJson(JsonDecoder::object($entry)), $value->values);
    }

    public function json(): JsonObject
    {
        return new JsonObject(['id' => $this->id, 'reason' => $this->reason, 'impact' => $this->impact->value, 'message' => $this->message, 'detectedAt' => $this->detectedAt]);
    }
}
