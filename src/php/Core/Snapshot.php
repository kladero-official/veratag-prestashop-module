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

final readonly class Snapshot
{
    /** @param array<string,Configuration> $configurations @param array<string,Placement> $placements @param array<string,TextTemplate> $templates @param list<PageSnapshot> $pages */
    public function __construct(public ChannelDetails $channel, public array $configurations, public array $placements, public array $templates, public array $pages)
    {
    }

    public static function fromJson(JsonObject $value): self
    {
        return new self(ChannelDetails::fromJson($value->object('channelDetails')), array_map(static fn ($v): Configuration => Configuration::fromJson(JsonDecoder::object($v)), $value->object('configurations')->values), array_map(static fn ($v): Placement => Placement::fromJson(JsonDecoder::object($v)), $value->object('placements')->values), array_map(static fn ($v): TextTemplate => TextTemplate::fromJson(JsonDecoder::object($v)), $value->object('textTemplates')->values), array_map(static fn ($v): PageSnapshot => PageSnapshot::fromJson(JsonDecoder::object($v)), $value->list('pages')->values));
    }

    public function count(): int
    {
        return array_sum(array_map(static fn (PageSnapshot $page): int => count($page->content), $this->pages));
    }

    /** @return array<string,RendererRequirement> */
    public function renderers(): array
    {
        $required = [];
        foreach ($this->placements as $placement) {
            $renderer = $placement->renderer;
            if (isset($required[$renderer->fileName]) && $required[$renderer->fileName]->version !== $renderer->version) {
                throw new DomainError(ErrorCode::Conflict, 'Conflicting required renderer versions.', 400);
            }
            $required[$renderer->fileName] = $renderer;
        }
        return $required;
    }

    public function json(): JsonObject
    {
        return new JsonObject(['channelDetails' => $this->channel->json(), 'configurations' => new JsonObject(array_map(static fn (Configuration $v): JsonObject => $v->json(), $this->configurations)), 'placements' => new JsonObject(array_map(static fn (Placement $v): JsonObject => $v->json(), $this->placements)), 'textTemplates' => new JsonObject(array_map(static fn (TextTemplate $v): JsonObject => $v->json(), $this->templates)), 'pages' => new JsonList(array_map(static fn (PageSnapshot $v): JsonObject => $v->json(), $this->pages))]);
    }
}
