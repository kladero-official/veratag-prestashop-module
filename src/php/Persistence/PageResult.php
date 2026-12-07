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

namespace VeraTag\PrestaShop\Persistence;

use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\JsonList;

final class PageResult
{
    /** @param list<JsonObject> $items */
    public static function create(array $items, int $count, int $number, int $size): JsonObject
    {
        $pages = (int)ceil($count / $size);
        return new JsonObject(['content' => new JsonList($items),'totalPages' => $pages,'totalElements' => $count,'pageNumber' => $number - 1,'pageSize' => $size,'first' => $number === 1,'last' => $number >= $pages,'numberOfElements' => count($items),'empty' => $items === []]);
    }
}
