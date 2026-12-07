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
use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\RendererRequirement;
use VeraTag\PrestaShop\Core\LanguageSettings;

final readonly class BackendService
{
    public function __construct(private HttpClient $client)
    {
    }

    public function fetchSnapshot(string $key): HttpResponse
    {
        return $this->client->request(HttpMethod::Get, Endpoint::Pull, $key);
    }

    public function fetchRenderer(string $key, RendererRequirement $renderer): string
    {
        $response = $this->client->request(HttpMethod::Get, Endpoint::Renderer, $key, null, 20, 1048576, $renderer->version);
        ErrorDescriber::requireSuccess($response);
        if ($response->body === '' || strlen($response->body) > 1048576) {
            throw new DomainError(ErrorCode::Cache, 'Invalid renderer response.', 502);
        }
        return $response->body;
    }

    public function getPushStatus(string $key): JsonObject
    {
        return $this->json(HttpMethod::Get, Endpoint::Push, $key);
    }

    public function configurePush(string $key, string $url, string $secret): JsonObject
    {
        return $this->json(HttpMethod::Put, Endpoint::Push, $key, new JsonObject(['endpointUrl' => $url,'secret' => $secret]));
    }

    public function setPushEnabled(string $key, bool $enabled): JsonObject
    {
        return $this->json(HttpMethod::Patch, Endpoint::PushEnabled, $key, new JsonObject(['enabled' => $enabled]));
    }

    public function removePush(string $key, int $timeout = 20): JsonObject
    {
        $response = $this->client->request(HttpMethod::Delete, Endpoint::Push, $key, null, $timeout);
        ErrorDescriber::requireSuccess($response);
        return trim($response->body) === '' ? self::emptyPush() : $response->json();
    }

    public static function emptyPush(): JsonObject
    {
        return new JsonObject(['configured' => false,'enabled' => false,'endpointUrl' => null,'hasCredential' => false,'secretStub' => null,'lastPushAttemptAt' => null,'lastPushAttemptStatus' => null,'lastPushAttemptStatusMessage' => null,'lastSuccessfulPushAt' => null,'lastSuccessfulPushMessage' => null]);
    }

    public function updateLanguageSettings(string $key, LanguageSettings $settings): LanguageSettings
    {
        $result = $this->json(HttpMethod::Put, Endpoint::Language, $key, new JsonObject(['preferredMode' => $settings->mode->value,'fallbackLanguageBcp47' => $settings->fallback?->value ?? '']));
        $confirmed = LanguageSettings::fromStrings($result->string('preferredMode'), $result->string('fallbackLanguageBcp47'));
        if ($confirmed->fallback === null) {
            throw new DomainError(ErrorCode::Backend, 'Backend returned incomplete language settings.', 502);
        }
        return $confirmed;
    }

    private function json(HttpMethod $method, Endpoint $endpoint, string $key, ?JsonObject $body = null): JsonObject
    {
        $response = $this->client->request($method, $endpoint, $key, $body);
        ErrorDescriber::requireSuccess($response);
        return $response->json();
    }
}
