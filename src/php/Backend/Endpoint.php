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

enum Endpoint: string
{
    case Pull = '/cms-integrations/pull-synchronization';
    case Renderer = '/cms-integrations/render-script';
    case Push = '/cms-integrations/push-api';
    case PushEnabled = '/cms-integrations/push-api/enabled';
    case Language = '/cms-integrations/visitor-disclosure-language-settings';
}
