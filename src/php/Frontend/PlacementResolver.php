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

namespace VeraTag\PrestaShop\Frontend;

use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\JsonList;
use VeraTag\PrestaShop\Core\Placement;

final class PlacementResolver
{
    /** @param array<string,string> $slots */
    public static function resolve(Placement $placement, array $slots): ?JsonObject
    {
        if (trim($placement->name) === '') {
            return null;
        }
        $params = $placement->params;
        foreach ($placement->bindings as $path => $slot) {
            if (!isset($slots[$slot]) || trim($slots[$slot]) === '') {
                return null;
            }
            $updated = self::insert($params, explode('.', $path), $slots[$slot]);
            if (!$updated instanceof JsonObject) {
                return null;
            }
            $params = $updated;
        }
        return new JsonObject([
            'placementName' => $placement->name,
            'placementConfigSchema' => new JsonObject(['schemaName' => $placement->schemaName, 'schemaVersion' => $placement->schemaVersion]),
            'params' => $params,
        ]);
    }

    /** @param list<string> $path */
    private static function insert(JsonObject|JsonList $container, array $path, string $value): JsonObject|JsonList|null
    {
        $key = array_shift($path);
        if ($key === null || $key === '') {
            return null;
        }
        if ($container instanceof JsonList) {
            $index = filter_var($key, FILTER_VALIDATE_INT);
            if (!is_int($index) || $index < 0 || $index > count($container->values)) {
                return null;
            }
            $values = $container->values;
            $child = $values[$index] ?? null;
        } else {
            $child = $container->has($key) ? $container->get($key) : null;
        }
        $replacement = $value;
        if ($path !== []) {
            $replacement = self::insert(
                $child instanceof JsonObject || $child instanceof JsonList ? $child : new JsonObject([]),
                $path,
                $value,
            );
            if ($replacement === null) {
                return null;
            }
        }
        if ($container instanceof JsonList) {
            $values[$index] = $replacement;
            return new JsonList($values);
        }
        return $container->with([$key => $replacement]);
    }
}
