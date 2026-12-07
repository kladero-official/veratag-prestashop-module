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

enum PushInstruction: string
{
    case WEB_CONTENT_UPSERT = 'WEB_CONTENT_UPSERT';
    case WEB_CONTENT_DELETE = 'WEB_CONTENT_DELETE';
    case WEB_CONFIGURATION_UPSERT = 'WEB_CONFIGURATION_UPSERT';
    case WEB_CONFIGURATION_DELETE = 'WEB_CONFIGURATION_DELETE';
    case WEB_PLACEMENT_UPSERT = 'WEB_PLACEMENT_UPSERT';
    case WEB_PLACEMENT_DELETE = 'WEB_PLACEMENT_DELETE';
    case WEB_TEXT_TEMPLATE_UPSERT = 'WEB_TEXT_TEMPLATE_UPSERT';
    case WEB_TEXT_TEMPLATE_DELETE = 'WEB_TEXT_TEMPLATE_DELETE';
    case CHANNEL_UPSERT = 'CHANNEL_UPSERT';
    case CHANNEL_DELETE = 'CHANNEL_DELETE';
}
