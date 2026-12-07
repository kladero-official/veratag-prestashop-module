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

final readonly class Placement
{
    /** @param list<Issue> $issues @param array<string,string> $bindings */
    public function __construct(public string $name, public array $issues, public string $schemaName, public string $schemaVersion, public RendererRequirement $renderer, public JsonObject $params, public array $bindings)
    {
    }

    public static function fromJson(JsonObject $value): self
    {
        $schema = $value->object('schema');
        $renderer = $value->object('renderScript');
        $bindings = [];
        foreach ($value->object('slotBindings')->values as $path => $slot) {
            if (!is_string($slot) || $slot === '' || !preg_match('/\A[^.]+(?:\.[^.]+)*\z/D', $path)) {
                throw new DomainError(ErrorCode::Decode, 'Invalid slot binding.', 400);
            }
            $bindings[$path] = $slot;
        }
        return new self($value->string('name'), Issue::list($value->list('issues')), $schema->string('schemaName', true), $schema->string('schemaVersion', true), new RendererRequirement($renderer->string('fileName'), $renderer->string('scriptReleaseVersion')), $value->object('rawParams'), $bindings);
    }

    public function json(): JsonObject
    {
        return new JsonObject(['name' => $this->name, 'issues' => new JsonList(array_map(static fn (Issue $issue): JsonObject => $issue->json(), $this->issues)), 'schema' => new JsonObject(['schemaName' => $this->schemaName, 'schemaVersion' => $this->schemaVersion]), 'renderScript' => $this->renderer->json(), 'rawParams' => $this->params, 'slotBindings' => new JsonObject($this->bindings)]);
    }
}
