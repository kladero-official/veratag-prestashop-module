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

final readonly class JsonList implements \JsonSerializable
{
    /** @param list<null|bool|int|float|string|JsonObject|JsonList> $values */
    public function __construct(public array $values)
    {
    }

    /** @return list<null|bool|int|float|string|JsonObject|JsonList> */
    public function jsonSerialize(): array
    {
        return $this->values;
    }
}
