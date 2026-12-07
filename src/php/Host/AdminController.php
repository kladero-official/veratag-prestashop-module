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
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;
use VeraTag\PrestaShop\Bootstrap\GeneratedBuildConfig;

final readonly class AdminController
{
    public function __construct(private AdminAccess $access, private UrlGeneratorInterface $router, private Environment $twig)
    {
    }

    public function page(Request $request, string $page): Response
    {
        $factory = $this->access->require($page);
        $sentinel = 'veratag-route-sentinel';
        // PrestaShop signs every back office URL with a "_token" query parameter, which each API request must repeat.
        $url = $this->router->generate('veratag_api', ['relativePath' => $sentinel]);
        [$path, $query] = array_pad(explode('?', $url, 2), 2, '');
        parse_str($query, $parameters);
        $routeToken = $parameters['_token'] ?? null;
        if (!str_ends_with($path, $sentinel) || !is_string($routeToken) || count($parameters) !== 1) {
            throw new DomainError(ErrorCode::Invalid, 'Invalid generated admin API route.');
        }
        $module = \Module::getInstanceByName('veratag');
        $employee = NativeContext::current()->employee;
        if (!$module instanceof \Veratag || !$employee instanceof \Employee) {
            throw new DomainError(ErrorCode::Unauthorized, 'Employee authentication required.', 401);
        }
        $base = $module->getPathUri() . 'assets/';
        $icons = $base . 'icons/';
        $admin = $base . 'admin/';
        $channel = $factory->settings()->channelDetails()->paths->string('channelDashboardPath');
        $config = new JsonObject(['currentPage' => $page,'channelDashboardUrl' => $channel === '' ? '' : rtrim(GeneratedBuildConfig::DASHBOARD_BASE_URL, '/') . $channel,'settingsPageUrl' => $this->router->generate('veratag_settings'),'iconsBaseUrl' => $icons,'statusIcons' => new JsonObject(['success' => $icons . 'l/circle-check-big.svg','failure' => $icons . 'l/circle-x.svg']),'formIcons' => new JsonObject(['selectChevron' => $icons . 'l/chevron-right.svg','server' => $icons . 'l/server.svg','userRound' => $icons . 'l/user-round.svg']),'currentUserDisplayName' => trim($employee->firstname . ' ' . $employee->lastname),'wordmarkUrl' => $base . 'logos/veratag/vera-tag-wordmark.svg','restApiBaseUrl' => substr($path, 0, -strlen($sentinel)),'routeToken' => $routeToken,'authHeaderName' => 'X-Veratag-Csrf','authToken' => $this->access->token(),'cmsDisplayName' => 'PrestaShop','artifactKind' => 'module','assetBaseUrl' => $admin,'userLanguage' => $factory->shop->locale]);
        $assets = $this->entryAssets(dirname(__DIR__, 3) . '/assets/admin', $admin);
        return new Response($this->twig->render('@Modules/veratag/views/templates/admin/app.html.twig', [
            'bootstrap' => JsonEncoder::encode($config, true),
            'adminScript' => $assets['script'],
            'adminStyles' => $assets['styles'],
        ]), 200, ['Cache-Control' => 'no-store']);
    }

    /** @return array{script:string,styles:list<string>} */
    private function entryAssets(string $directory, string $baseUrl): array
    {
        $manifestPath = $directory . '/.vite/manifest.json';
        if (!is_file($manifestPath)) {
            throw new DomainError(ErrorCode::Invalid, 'Admin UI assets have not been built.');
        }
        $bytes = file_get_contents($manifestPath);
        if ($bytes === false) {
            throw new DomainError(ErrorCode::Invalid, 'Unable to read the admin asset manifest.');
        }
        $entry = JsonDecoder::object(JsonDecoder::decode($bytes))->object('index.html');
        if (!$entry->boolean('isEntry')) {
            throw new DomainError(ErrorCode::Invalid, 'Invalid admin asset entry.');
        }
        $script = $entry->string('file', true);
        $this->requireAsset($directory, $script, 'js');
        $styles = $entry->list('css');
        if ($styles->values === []) {
            throw new DomainError(ErrorCode::Invalid, 'Missing admin stylesheet.');
        }
        $urls = [];
        foreach ($styles->values as $style) {
            if (!is_string($style)) {
                throw new DomainError(ErrorCode::Invalid, 'Invalid admin stylesheet entry.');
            }
            $this->requireAsset($directory, $style, 'css');
            $urls[] = $baseUrl . $style;
        }
        return ['script' => $baseUrl . $script, 'styles' => $urls];
    }

    private function requireAsset(string $directory, string $file, string $extension): void
    {
        if (
            !preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]*\.' . $extension . '\z/D', $file)
            || str_contains($file, '..') || !is_file($directory . '/' . $file) || is_link($directory . '/' . $file)
        ) {
            throw new DomainError(ErrorCode::Invalid, 'Missing or invalid admin asset.');
        }
    }
}
