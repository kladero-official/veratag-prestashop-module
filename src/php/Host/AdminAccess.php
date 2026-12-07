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
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use VeraTag\PrestaShop\Bootstrap\ModuleFactory;

final readonly class AdminAccess
{
    public const TABS = ['general' => 'AdminVeratagGeneral','disclosures' => 'AdminVeratagContent','synchronization' => 'AdminVeratagSynchronization','settings' => 'AdminVeratagSettings'];

    public function __construct(private AuthorizationCheckerInterface $authorization, private CsrfTokenManagerInterface $csrf)
    {
    }

    public function require(string $page, bool $update = false): ModuleFactory
    {
        $context = NativeContext::current();
        if (!$context->employee instanceof \Employee || !$context->employee->isLoggedBack()) {
            throw new DomainError(ErrorCode::Unauthorized, 'Employee authentication required.', 401);
        }
        if (!isset(self::TABS[$page]) || !$this->authorization->isGranted($update ? 'update' : 'read', self::TABS[$page])) {
            throw new DomainError(ErrorCode::Forbidden, 'Insufficient module permissions.', 403);
        }
        if (\Shop::getContext() !== \Shop::CONTEXT_SHOP || !$context->shop instanceof \Shop) {
            throw new DomainError(ErrorCode::Invalid, 'Select an individual shop.', 400);
        }
        $id = filter_var($context->shop->id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!is_int($id) || !$context->employee->hasAuthOnShop($id)) {
            throw new DomainError(ErrorCode::Forbidden, 'Shop access denied.', 403);
        }
        return ModuleFactory::forShop($id);
    }

    public function requireCsrf(Request $request): void
    {
        $value = $request->headers->get('X-Veratag-Csrf');
        if ($value === null || !$this->csrf->isTokenValid(new CsrfToken('veratag-admin', $value))) {
            throw new DomainError(ErrorCode::Forbidden, 'Invalid CSRF token.', 403);
        }
    }

    public function token(): string
    {
        return $this->csrf->getToken('veratag-admin')->getValue();
    }
    public function canUpdate(string $page): bool
    {
        return isset(self::TABS[$page]) && $this->authorization->isGranted('update', self::TABS[$page]);
    }
}
