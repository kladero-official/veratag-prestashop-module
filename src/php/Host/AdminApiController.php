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
use Symfony\Component\HttpFoundation\JsonResponse;
use VeraTag\PrestaShop\Bootstrap\ModuleFactory;
use VeraTag\PrestaShop\Bootstrap\GeneratedBuildConfig;
use VeraTag\PrestaShop\Core\LanguageSettings;
use VeraTag\PrestaShop\Backend\Endpoints;
use VeraTag\PrestaShop\Backend\Endpoint;
use VeraTag\PrestaShop\Persistence\ContentQuery;
use VeraTag\PrestaShop\Persistence\SettingsRepository;

final readonly class AdminApiController
{
    private const ROUTES = [
        'settings' => ['GET','POST'],'visitor-disclosure-language-settings' => ['GET','PUT'],'host-setup' => ['POST'],'verification-file' => ['GET','POST','DELETE'],'pull-synchronization/status' => ['GET'],'pull-synchronization/run' => ['POST'],'raw-disclosures' => ['GET'],'content-overview' => ['GET'],'content-overview/page-urls' => ['GET'],'render-script-sync/status' => ['GET'],'render-script-sync/pull' => ['POST'],'push-api' => ['GET','PUT','DELETE'],'push-api/enabled' => ['PATCH'],'push-api/recent' => ['GET'],'unregister-from-channel' => ['POST'],
    ];

    public function __construct(private AdminAccess $access)
    {
    }

    public function dispatch(Request $request, string $relativePath): JsonResponse
    {
        try {
            $method = $request->getMethod();
            $page = match (true) {
                str_starts_with($relativePath, 'content-overview'),$relativePath === 'raw-disclosures',str_starts_with($relativePath, 'render-script-sync')=>'disclosures',str_starts_with($relativePath, 'pull-synchronization'),str_starts_with($relativePath, 'push-api')=>'synchronization',default=>'settings'
            };
            $factory = $this->access->require($page, $method !== 'GET');
            $this->access->requireCsrf($request);
            if (!isset(self::ROUTES[$relativePath])) {
                throw new DomainError(ErrorCode::NotFound, 'Unknown admin endpoint.', 404);
            }
            if (!in_array($method, self::ROUTES[$relativePath], true)) {
                throw new DomainError(ErrorCode::Method, 'Method not allowed.', 405);
            }
            $body = in_array($method, ['POST','PUT','PATCH'], true) ? JsonDecoder::object(JsonDecoder::decode($request->getContent())) : new JsonObject([]);
            $result = $this->execute($factory, $relativePath, $method, $body, $request);
            $status = $relativePath === 'pull-synchronization/run' && !$result->boolean('ok') ? 500 : 200;
            return JsonResponse::fromJsonString(JsonEncoder::encode($result), $status, ['Cache-Control' => 'no-store']);
        } catch (DomainError $error) {
            return JsonResponse::fromJsonString(JsonEncoder::encode(new JsonObject(['code' => $error->errorCode->value,'message' => $error->getMessage(),'data' => new JsonObject(['status' => $error->httpStatus])])), $error->httpStatus, ['Cache-Control' => 'no-store']);
        } catch (\Throwable $error) {
            $id = bin2hex(random_bytes(8));
            error_log('vera[tag] admin failure ' . $id . ' ' . $error::class);
            return new JsonResponse(['code' => 'veratag_internal_error','message' => 'Internal module failure (' . $id . ').','data' => ['status' => 500]], 500, ['Cache-Control' => 'no-store']);
        }
    }

    private function execute(ModuleFactory $f, string $path, string $method, JsonObject $body, Request $request): JsonObject
    {
        switch ($path) {
            case 'settings':
                if ($method === 'POST') {
                    $f->shop->requireUniqueOrigin();
                    $allowed = ['apiKey'];
                    foreach (array_keys($body->values) as $field) {
                        if (!in_array($field, $allowed, true)) {
                            throw new DomainError(ErrorCode::Invalid, 'Unsupported settings field: ' . $field, 400);
                        }
                    }
                    $key = $body->has('apiKey') ? trim($body->string('apiKey')) : $f->settings()->getApiKey();
                    if (str_contains($key, "\r") || str_contains($key, "\n")) {
                        throw new DomainError(ErrorCode::Invalid, 'Invalid pull API key.', 400);
                    }
                    $f->pull()->saveApiKey($key);
                }
                return $this->settings($f);
            case 'visitor-disclosure-language-settings':
                if ($method === 'PUT') {
                    $settings = LanguageSettings::fromStrings($body->string('preferredMode'), $body->string('fallbackLanguageBcp47'));
                    $f->lock->run(function () use ($f, $settings): void {
                        if ($settings->fallback === null || $f->settings()->languageSettings()->fallback === null) {
                            throw new DomainError(ErrorCode::Invalid, 'Language settings must be synchronized before updating them.', 400);
                        } $f->settings()->saveLanguageSettings($f->backend->updateLanguageSettings($f->settings()->getApiKey(), $settings));
                    });
                }
                return $f->settings()->languageSettings()->json();
            case 'host-setup':
                return $f->setup->recheck();
            case 'verification-file':
                if ($method === 'POST') {
                    $f->shop->requireUniqueOrigin();
                }
                return new JsonObject(['verificationFile' => match ($method) {
                'GET'=>$f->verification->state(),'POST'=>$f->verification->configure($body->string('verificationFileToken')),'DELETE'=>$f->verification->remove(),default=>throw new DomainError(ErrorCode::Method, 'Method not allowed.', 405)
                }]);
            case 'pull-synchronization/status':
                if ($this->access->canUpdate('synchronization')) {
                    $f->pull()->runIfDue(new \DateTimeImmutable('now', new \DateTimeZone('UTC')));
                }
                return $f->pull()->status();
            case 'pull-synchronization/run':
                return $f->pull()->run();
            case 'raw-disclosures':
                return $f->snapshots->adminRaw();
            case 'content-overview':
                return $f->overview->page(ContentQuery::fromNative($request->query->all()));
            case 'content-overview/page-urls':
                return $f->overview->pageUrls();
            case 'render-script-sync/status':
                return $f->reconciliation->status();
            case 'render-script-sync/pull':
                return $f->lock->run(fn(): JsonObject=>$f->reconciliation->reconcileAll());
            case 'push-api':
                if ($method === 'PUT') {
                    $f->shop->requireUniqueOrigin();
                }
                return match ($method) {
                'GET'=>$f->pushConfiguration->status(),'PUT'=>$f->pushConfiguration->configure(),'DELETE'=>$f->pushConfiguration->remove(),default=>throw new DomainError(ErrorCode::Method, 'Method not allowed.', 405)
                };
            case 'push-api/enabled':
                return $f->pushConfiguration->setEnabled($body->boolean('enabled'));
            case 'push-api/recent':
                $query = ContentQuery::historyFromNative($request->query->all());
                return $f->history->page($query->page, $query->size);
            case 'unregister-from-channel':
                return $f->reset()->disconnect();
        }
        throw new DomainError(ErrorCode::NotFound, 'Unknown admin endpoint.', 404);
    }

    private function settings(ModuleFactory $f): JsonObject
    {
        $s = $f->settings();
        $channel = $s->channelDetails();
        $path = $channel->paths->string('channelDashboardPath');
        $key = $s->getApiKey();
        $result = ['apiKey' => $key,'channelDashboardUrl' => $path === '' ? '' : rtrim(GeneratedBuildConfig::DASHBOARD_BASE_URL, '/') . $path,'channelDisplayName' => $channel->name ?? '','channelVisitorDisclosureLanguageSettings' => $channel->language->json(),'compatibility' => $f->compatibility->check($key),'hasConnectedSuccessfullyAtLeastOnce' => $s->read('connected') === true,'hostSetup' => $f->setup->status(),'lastPullSynchronizationStatus' => $s->pullStatus(),'veratagDashboardBaseUrl' => GeneratedBuildConfig::DASHBOARD_BASE_URL];
        return new JsonObject($result);
    }
}
