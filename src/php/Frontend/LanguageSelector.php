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

use VeraTag\PrestaShop\Core\LanguageSettings;
use VeraTag\PrestaShop\Core\LanguageMode;

final class LanguageSelector
{
    /** @return list<string> */
    public static function candidates(LanguageSettings $settings, string $acceptLanguage, string $locale): array
    {
        if ($settings->mode === LanguageMode::Server) {
            return [$locale];
        }
        if ($settings->mode === LanguageMode::Initial) {
            return [];
        }
        $weighted = [];
        foreach (explode(',', $acceptLanguage) as $index => $part) {
            if (!preg_match('/\A\s*([A-Za-z]{1,8}(?:[-_][A-Za-z0-9]{1,8})*)(?:\s*;\s*q=(0(?:\.[0-9]{0,3})?|1(?:\.0{0,3})?))?\s*\z/iD', $part, $matches)) {
                continue;
            }
            $weight = isset($matches[2]) ? (float)$matches[2] : 1.0;
            if ($weight > 0) {
                $weighted[] = ['language' => str_replace('-', '_', $matches[1]),'weight' => $weight,'index' => $index];
            }
        }
        usort($weighted, static fn(array $a, array $b): int => $b['weight'] <=> $a['weight'] ?: $a['index'] <=> $b['index']);
        return array_values(array_unique(array_column($weighted, 'language')));
    }

    /** @param list<string> $available @param list<string> $candidates */
    public static function select(array $available, array $candidates, string $fallback): ?string
    {
        $fallbackMatch = self::match($available, $fallback);
        if ($fallbackMatch === null) {
            return null;
        }
        foreach ($candidates as $candidate) {
            $match = self::match($available, $candidate);
            if ($match !== null) {
                return $match;
            }
        }
        return $fallbackMatch;
    }

    /** @param list<string> $available */
    private static function match(array $available, string $candidate): ?string
    {
        $candidate = trim($candidate);
        if (in_array($candidate, $available, true)) {
            return $candidate;
        }
        $normalized = strtolower(str_replace('_', '-', trim($candidate)));
        if ($normalized === '') {
            return null;
        }
        foreach ($available as $value) {
            if (strtolower(str_replace('_', '-', $value)) === $normalized) {
                return $value;
            }
        }
        $requestedBase = explode('_', $candidate, 2)[0];
        if ($requestedBase === $candidate) {
            $requestedBase = explode('-', $candidate, 2)[0];
        }
        if ($requestedBase === $candidate) {
            return null;
        }
        if (in_array($requestedBase, $available, true)) {
            return $requestedBase;
        }
        $base = strtolower(str_replace('_', '-', $requestedBase));
        foreach ($available as $value) {
            if (strtolower(str_replace('_', '-', $value)) === $base) {
                return $value;
            }
        }
        foreach ($available as $value) {
            if (explode('-', strtolower(str_replace('_', '-', $value)))[0] === $base) {
                return $value;
            }
        }
        return null;
    }
}
