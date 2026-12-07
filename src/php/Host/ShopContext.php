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
use VeraTag\PrestaShop\Bootstrap\ModuleFactory;

final readonly class ShopContext
{
    public function __construct(public int $shopId, public string $siteUrl, public string $locale, public bool $enabled)
    {
        if ($shopId < 1 || !preg_match('/\Ahttps?:\/\/[^\/]+(?:\/[^?#]*)?\z/D', $siteUrl)) {
            throw new DomainError(ErrorCode::Invalid, 'Select a valid individual shop.', 400);
        }
    }

    public static function fromNative(int $shopId): self
    {
        $shop = new \Shop($shopId);
        if (!\Validate::isLoadedObject($shop)) {
            throw new DomainError(ErrorCode::Invalid, 'Select a valid individual shop.', 400);
        }
        $context = NativeContext::current();
        $base = $shop->getBaseURL(true);
        $language = $context->language;
        if (!is_string($base) || !$language instanceof \Language || !is_string($language->locale)) {
            throw new DomainError(ErrorCode::Invalid, 'Shop URL or language is not configured.', 400);
        }
        return new self($shopId, rtrim($base, '/'), $language->locale, (bool) $shop->active && self::moduleEnabled($shopId));
    }

    /** Whether the module is switched on for this shop, which need not be the shop of the current request. */
    private static function moduleEnabled(int $shopId): bool
    {
        $moduleId = (int) \Module::getModuleIdByName('veratag');
        return (bool) \Db::getInstance()->getValue('SELECT `id_module` FROM `' . _DB_PREFIX_ . 'module_shop` WHERE `id_module` = '
            . $moduleId . ' AND `id_shop` = ' . $shopId);
    }

    public function hasUniqueOrigin(): bool
    {
        foreach (ModuleFactory::shopIds() as $id) {
            if ($id === $this->shopId) {
                continue;
            }
            $shop = new \Shop($id);
            $url = $shop->getBaseURL(true);
            if (!is_string($url)) {
                throw new DomainError(ErrorCode::Invalid, 'Shop URL is not configured.');
            }
            if (self::originOf($url) === $this->origin()) {
                return false;
            }
        }
        return true;
    }

    public function requireUniqueOrigin(): void
    {
        if (!$this->hasUniqueOrigin()) {
            throw new DomainError(ErrorCode::Conflict, 'Each shop must use a distinct origin.', 409);
        }
    }

    public function origin(): string
    {
        return self::originOf($this->siteUrl);
    }

    private static function originOf(string $url): string
    {
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            throw new DomainError(ErrorCode::Invalid, 'Invalid shop origin.', 400);
        }
        return strtolower($parts['scheme']) . '://' . strtolower($parts['host']) . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }
}
