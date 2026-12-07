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

final readonly class Configuration
{
    /** @param list<Issue> $issues @param list<string> $placementRefs @param array<string,array<string,JsonObject>> $slots */
    public function __construct(public string $name, public array $issues, public array $placementRefs, public array $slots)
    {
    }

    public static function fromJson(JsonObject $value): self
    {
        $refs = [];
        foreach ($value->list('placementRefs')->values as $ref) {
            if (!is_string($ref) || $ref === '') {
                throw new DomainError(ErrorCode::Decode, 'Invalid placement reference.', 400);
            }
            $refs[] = $ref;
        }
        $slots = [];
        foreach ($value->object('slots')->values as $slot => $byLanguage) {
            $slots[$slot] = [];
            foreach (JsonDecoder::object($byLanguage)->values as $language => $binding) {
                $entry = JsonDecoder::object($binding);
                if ($entry->has('custom') === $entry->has('templateRef')) {
                    throw new DomainError(ErrorCode::Decode, 'Invalid slot value.', 400);
                }
                $entry->string($entry->has('custom') ? 'custom' : 'templateRef');
                $slots[$slot][$language] = $entry;
            }
        }
        return new self($value->string('name'), Issue::list($value->list('issues')), $refs, $slots);
    }

    public function json(): JsonObject
    {
        return new JsonObject(['name' => $this->name, 'issues' => new JsonList(array_map(static fn (Issue $issue): JsonObject => $issue->json(), $this->issues)), 'placementRefs' => new JsonList($this->placementRefs), 'slots' => new JsonObject(array_map(static fn (array $map): JsonObject => new JsonObject($map), $this->slots))]);
    }
}
