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

final readonly class ChannelDetails
{
    public const PATHS = ['channelDashboardPath', 'channelDisclosureConfigurationsPath', 'channelDisclosureTextTemplatesPath', 'channelDisclosurePlacementsPath', 'channelContentManagementPath', 'channelSettingsPath'];

    public function __construct(public ?string $name, public JsonObject $paths, public LanguageSettings $language, public ?JsonObject $pushStatus)
    {
    }

    public static function initial(): self
    {
        return new self(null, new JsonObject(array_fill_keys(self::PATHS, '')), new LanguageSettings(LanguageMode::Initial, null), null);
    }

    public static function fromJson(JsonObject $value): self
    {
        $paths = $value->object('paths');
        $validatedPaths = [];
        foreach (self::PATHS as $field) {
            $path = $paths->string($field);
            if ($path !== '' && (!str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '\\'))) {
                throw new DomainError(ErrorCode::Decode, 'Invalid channel path.', 400);
            }
            $validatedPaths[$field] = $path;
        }
        return new self($value->nullableString('displayName'), new JsonObject($validatedPaths), LanguageSettings::fromStrings($value->string('visitorPreferredDisclosureLanguageMode'), $value->string('visitorFallbackDisclosureLanguageBcp47')), self::embeddedPushStatus($value));
    }

    private static function embeddedPushStatus(JsonObject $channel): ?JsonObject
    {
        if ($channel->get('pushApiStatus') === null) {
            return null;
        }
        $status = $channel->object('pushApiStatus');
        $fields = [];
        foreach (['configured', 'enabled', 'hasSecret'] as $name) {
            $fields[$name] = $status->boolean($name);
        }
        foreach (['secretStub', 'lastSuccessfulPushAt', 'lastPushAttemptAt', 'lastPushAttemptStatus', 'lastPushAttemptStatusMessage', 'lastSuccessfulPushMessage'] as $name) {
            $fields[$name] = $status->nullableString($name);
        }
        return new JsonObject($fields);
    }

    public function json(): JsonObject
    {
        return new JsonObject(['displayName' => $this->name, 'paths' => $this->paths, 'visitorPreferredDisclosureLanguageMode' => $this->language->mode->value, 'visitorFallbackDisclosureLanguageBcp47' => $this->language->fallback?->value ?? '', 'pushApiStatus' => $this->pushStatus]);
    }
}
