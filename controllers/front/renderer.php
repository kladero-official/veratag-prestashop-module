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

use Symfony\Component\HttpFoundation\Request;
use VeraTag\PrestaShop\Bootstrap\ModuleFactory;
use VeraTag\PrestaShop\Core\DomainError;
use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\JsonEncoder;
use VeraTag\PrestaShop\Host\FrontResponse;

require_once dirname(__DIR__, 2) . '/autoload.php';

final class VeratagRendererModuleFrontController extends ModuleFrontController
{
    public function initContent(): void
    {
        try {
            $request = Request::createFromGlobals();
            if ($request->getMethod() !== 'GET') {
                (new FrontResponse(405, 'application/json; charset=utf-8', '{"ok":false,"message":"Method not allowed."}'))->send();
            }
            $id = filter_var($this->context?->shop?->id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!is_int($id)) {
                (new FrontResponse(404, 'text/plain; charset=utf-8', 'Not found'))->send();
            }
            $factory = ModuleFactory::forShop($id);
            if (!$factory->shop->enabled || !$factory->shop->hasUniqueOrigin() || strtolower($request->getSchemeAndHttpHost()) !== $factory->shop->origin()) {
                (new FrontResponse(404, 'text/plain; charset=utf-8', 'Not found'))->send();
            }
            $response = $factory->renderer()->serve($request->query->get('fileName', ''), $request->query->get('v', ''), $request->query->get('h', ''));
            $response->send();
        } catch (DomainError $error) {
            (new FrontResponse($error->httpStatus, 'application/json; charset=utf-8', JsonEncoder::encode(new JsonObject(['ok' => false,'message' => $error->getMessage()]))))->send();
        } catch (\Throwable $error) {
            $id = bin2hex(random_bytes(8));
            error_log('vera[tag] public failure ' . $id . ' ' . $error::class);
            (new FrontResponse(500, 'application/json; charset=utf-8', JsonEncoder::encode(new JsonObject(['ok' => false,'message' => 'Internal module failure (' . $id . ').']))))->send();
        }
    }
}
