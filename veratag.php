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

use VeraTag\PrestaShop\Bootstrap\ModuleFactory;
use VeraTag\PrestaShop\Core\DomainError;
use VeraTag\PrestaShop\Frontend\PageMatcher;
use VeraTag\PrestaShop\Host\HtmlInjector;
use VeraTag\PrestaShop\Persistence\SchemaManager;
use Symfony\Component\HttpFoundation\Request;

if (!defined('_PS_VERSION_')) {
    exit;
}
require_once __DIR__ . '/autoload.php';

final class Veratag extends Module
{
    public function __construct()
    {
        $this->name = 'veratag';
        $this->tab = 'administration';
        $this->version = '1.0.0';
        $this->author = 'Kladero GmbH';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '9.2.0', 'max' => '9.2.0'];
        parent::__construct();
        $this->displayName = 'vera[tag]';
        $this->description = $this->trans('Language-aware AI content disclosures, synchronized with the vera[tag] platform.', [], 'Modules.Veratag.Admin');
        $this->tabs = [
            ['class_name' => 'AdminVeratag','route_name' => 'veratag_general', 'name' => 'vera[tag]','parent_class_name' => 'IMPROVE','icon' => 'verified','visible' => true,'wording' => 'vera[tag]','wording_domain' => 'Modules.Veratag.Admin'],
            ['class_name' => 'AdminVeratagGeneral','route_name' => 'veratag_general','name' => 'General','parent_class_name' => 'AdminVeratag','visible' => true,'wording' => 'General','wording_domain' => 'Modules.Veratag.Admin'],
            ['class_name' => 'AdminVeratagContent','route_name' => 'veratag_content','name' => 'Content','parent_class_name' => 'AdminVeratag','visible' => true,'wording' => 'Content','wording_domain' => 'Modules.Veratag.Admin'],
            ['class_name' => 'AdminVeratagSynchronization','route_name' => 'veratag_synchronization','name' => 'Synchronization','parent_class_name' => 'AdminVeratag','visible' => true,'wording' => 'Synchronization','wording_domain' => 'Modules.Veratag.Admin'],
            ['class_name' => 'AdminVeratagSettings','route_name' => 'veratag_settings','name' => 'Settings','parent_class_name' => 'AdminVeratag','visible' => true,'wording' => 'Settings','wording_domain' => 'Modules.Veratag.Admin'],
        ];
    }

    public function install(): bool
    {
        if (PHP_VERSION_ID < 80400 || PHP_VERSION_ID >= 80500 || _PS_VERSION_ !== '9.2.0') {
            $this->_errors[] = 'vera[tag] requires PrestaShop 9.2.0 and PHP 8.4.';
            return false;
        }
        if (!parent::install()) {
            return false;
        }
        try {
            (new SchemaManager(ModuleFactory::connection(), _DB_PREFIX_))->install();
            if (!$this->registerHook(['moduleRoutes','actionOutputHTMLBefore'])) {
                throw new DomainError(\VeraTag\PrestaShop\Core\ErrorCode::Storage, 'Unable to register module hooks.');
            }
            return true;
        } catch (DomainError $error) {
            $this->_errors[] = $error->getMessage();
            parent::uninstall();
            return false;
        }
    }

    public function uninstall(): bool
    {
        try {
            foreach (ModuleFactory::shopIds() as $id) {
                ModuleFactory::forShop($id)->reset()->uninstall();
            }
            (new SchemaManager(ModuleFactory::connection(), _DB_PREFIX_))->uninstall();
            return parent::uninstall();
        } catch (DomainError $error) {
            $this->_errors[] = $error->getMessage();
            return false;
        }
    }

    public function getContent(): string
    {
        $container = \PrestaShop\PrestaShop\Adapter\SymfonyContainer::getInstance();
        if ($container === null) {
            throw new \RuntimeException('Native service container is unavailable.');
        }
        $router = $container->get('router');
        if (!$router instanceof \Symfony\Component\Routing\Generator\UrlGeneratorInterface) {
            throw new \RuntimeException('Native router is unavailable.');
        }
        Tools::redirectAdmin($router->generate('veratag_general'));
        return '';
    }

    public function hookModuleRoutes(array $params): array
    {
        return [
            'module-veratag-push' => ['controller' => 'push','rule' => 'veratag/v1/push-api/receive','keywords' => [],'params' => ['fc' => 'module','module' => 'veratag']],
            'module-veratag-verification' => ['controller' => 'verification','rule' => '.well-known/veratag-verify-{token}.txt','keywords' => ['token' => ['regexp' => '[A-Za-z0-9_-]+','param' => 'token']],'params' => ['fc' => 'module','module' => 'veratag']],
            // PrestaShop treats every path ending in .js as a static file and never routes it, so the name is a parameter.
            'module-veratag-renderer' => ['controller' => 'renderer','rule' => 'veratag/v1/render-scripts','keywords' => [],'params' => ['fc' => 'module','module' => 'veratag']],
        ];
    }

    public function hookActionOutputHTMLBefore(array $params): void
    {
        $request = Request::createFromGlobals();
        if (!isset($params['html']) || !is_string($params['html']) || !$this->context?->controller instanceof FrontController || $this->context->controller->ajax || $request->isXmlHttpRequest() || http_response_code() >= 300 || !$this->context->shop instanceof Shop) {
            return;
        }
        $shopId = filter_var($this->context->shop->id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!is_int($shopId)) {
            return;
        }
        $factory = ModuleFactory::forShop($shopId);
        if (!$factory->shop->enabled) {
            return;
        }
        $settings = $factory->settings()->languageSettings();
        $page = PageMatcher::context($factory->shop, $request->getRequestUri());
        $disclosure = $factory->disclosures()->load($page, $settings, $request->headers->get('Accept-Language', ''));
        if ($disclosure->empty()) {
            return;
        }
        $scripts = [];
        foreach ($disclosure->renderers as $renderer) {
            $url = $factory->renderer()->publicUrl($renderer);
            if ($url !== null) {
                $scripts[] = $url;
            }
        }
        $html = HtmlInjector::inject($params['html'], $disclosure, $scripts);
        if ($html !== $params['html']) {
            header('Cache-Control: private, no-store');
            if ($settings->mode === \VeraTag\PrestaShop\Core\LanguageMode::Visitor) {
                header('Vary: Accept-Language', false);
            }
            $params['html'] = $html;
        }
    }
}
