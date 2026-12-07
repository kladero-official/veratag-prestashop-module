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

use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\CompatibilityStatus;

final readonly class CompatibilityService
{
    public function __construct(private HttpClient $client)
    {
    }

    public function check(string $key): JsonObject
    {
        if ($key === '') {
            return new JsonObject(['status' => CompatibilityStatus::Ok->value,'message' => null]);
        }
        $response = $this->client->request(HttpMethod::Get, Endpoint::Push, $key);
        $status = match (ErrorDescriber::field($response, 'status')) {
            'CMS_PLUGIN_UPDATE_REQUIRED' => CompatibilityStatus::UpdateRequired,
            'CMS_PLUGIN_DISABLED' => CompatibilityStatus::Disabled,
            default => CompatibilityStatus::Ok,
        };
        $message = match ($status) {
            CompatibilityStatus::Ok => null,
            CompatibilityStatus::UpdateRequired => ErrorDescriber::field($response, 'message') ?? 'This module version is no longer supported. Please update.',
            CompatibilityStatus::Disabled => ErrorDescriber::field($response, 'message') ?? 'This integration is currently disabled on the vera[tag] platform.',
        };
        return new JsonObject(['status' => $status->value, 'message' => $message]);
    }
}
