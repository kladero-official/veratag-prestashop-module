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

namespace VeraTag\PrestaShop\Host;

use VeraTag\PrestaShop\Core\DomainError;
use VeraTag\PrestaShop\Core\ErrorCode;
use VeraTag\PrestaShop\Core\JsonDecoder;
use VeraTag\PrestaShop\Core\JsonEncoder;
use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\JsonList;
use VeraTag\PrestaShop\Frontend\PageDisclosure;

final class HtmlInjector
{
    /** @param list<string> $scriptUrls */
    public static function inject(string $html, PageDisclosure $disclosure, array $scriptUrls): string
    {
        if ($disclosure->empty()) {
            return $html;
        }
        $head = null;
        $body = null;
        $raw = null;
        $offset = 0;
        // Scan tags, comments and raw-text elements without reserializing the page.
        while (preg_match('~<!--.*?-->|</?[A-Za-z][A-Za-z0-9:-]*(?:"[^"]*"|\'[^\']*\'|[^\'"<>])*>~s', $html, $match, PREG_OFFSET_CAPTURE, $offset) === 1) {
            [$tag,$position] = $match[0];
            $offset = $position + strlen($tag);
            if ($raw !== null) {
                if (preg_match('/^<\/' . $raw . '\s*>$/iD', $tag)) {
                    $raw = null;
                }
                continue;
            }
            if (str_starts_with($tag, '<!--')) {
                continue;
            }
            if (preg_match('/^<(script|style|textarea|title)(?:\s|>)/i', $tag, $name)) {
                $raw = strtolower($name[1]);
                continue;
            }
            if (preg_match('/^<\/head\s*>$/iD', $tag) && $head === null) {
                $head = $position;
            }
            if (preg_match('/^<\/body\s*>$/iD', $tag) && $body === null) {
                $body = $position;
            }
        }
        if ($head === null || $body === null || $head >= $body || preg_match('/<script\b[^>]*\bid\s*=\s*["\']disclosure-data["\']/i', $html)) {
            return $html;
        }
        $scripts = '';
        foreach (array_unique($scriptUrls) as $url) {
            $scripts .= '<script src="' . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"></script>';
        }
        $json = '<script type="application/json" id="disclosure-data">' . JsonEncoder::encode($disclosure->payload, true) . '</script>';
        return substr($html, 0, $head) . $json . substr($html, $head, $body - $head) . $scripts . substr($html, $body);
    }
}
