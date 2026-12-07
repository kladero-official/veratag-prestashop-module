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

namespace VeraTag\PrestaShop\Synchronization;

use VeraTag\PrestaShop\Core\DomainError;
use VeraTag\PrestaShop\Core\ErrorCode;
use VeraTag\PrestaShop\Core\JsonDecoder;
use VeraTag\PrestaShop\Core\JsonEncoder;
use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\PushInstruction;
use VeraTag\PrestaShop\Core\ContentItem;
use VeraTag\PrestaShop\Core\Configuration;
use VeraTag\PrestaShop\Core\Placement;
use VeraTag\PrestaShop\Core\TextTemplate;
use VeraTag\PrestaShop\Core\LanguageSettings;
use VeraTag\PrestaShop\Core\ChannelDetails;
use VeraTag\PrestaShop\Host\FrontResponse;
use VeraTag\PrestaShop\Persistence\SettingsRepository;
use VeraTag\PrestaShop\Persistence\PushSettings;
use VeraTag\PrestaShop\Persistence\SnapshotRepository;
use VeraTag\PrestaShop\Persistence\ContentRepository;
use VeraTag\PrestaShop\Persistence\DictionaryRepository;
use VeraTag\PrestaShop\Persistence\PushHistoryRepository;
use VeraTag\PrestaShop\Persistence\Transaction;
use VeraTag\PrestaShop\Persistence\ShopLock;
use VeraTag\PrestaShop\Renderer\ReconciliationService;
use VeraTag\PrestaShop\Reset\ResetService;

final readonly class PushService
{
    public function __construct(private SettingsRepository $settings, private SnapshotRepository $snapshots, private ContentRepository $content, private DictionaryRepository $dictionary, private PushHistoryRepository $history, private Transaction $transaction, private ShopLock $lock, private IssueAggregator $issues, private GarbageCollector $garbage, private ReconciliationService $renderer, private ResetService $reset)
    {
    }

    public function receive(string $authorization, string $rawBody): FrontResponse
    {
        return $this->lock->run(function () use ($authorization, $rawBody): FrontResponse {
            $push = $this->settings->pushSettings();
            if (!$push->enabled) {
                return $this->response(403, new JsonObject(['ok' => false,'message' => 'Push synchronization is disabled.']));
            }
            if (trim($authorization) === '') {
                $this->settings->write('authorization_observed', false);
            }
            if ($push->secret() === '' || !preg_match('/\ABearer +([^\s]+)\z/iD', $authorization, $matches) || !hash_equals($push->secret(), $matches[1])) {
                return $this->response(401, new JsonObject(['ok' => false,'message' => 'Invalid push credential.']));
            }
            $name = '';
            $ref = null;
            $authenticatedEnvelope = false;
            try {
                $envelope = JsonDecoder::object(JsonDecoder::decode($rawBody));
                $name = trim($envelope->string('instruction', true));
                $data = $envelope->object('data');
                $authenticatedEnvelope = true;
                $ref = $this->reference($name, $data);
                $this->settings->savePushSettings(new PushSettings(true, $push->secret(), gmdate('Y-m-d\TH:i:s\Z')));
                $instruction = PushInstruction::tryFrom($name);
                if ($instruction === null) {
                    throw new DomainError(ErrorCode::Invalid, 'Unsupported push instruction: ' . $name . '.', 400);
                }
                if ($instruction === PushInstruction::CHANNEL_DELETE) {
                    $this->reset->resetLocal();
                    $this->settings->savePushSettings(new PushSettings(false, '', gmdate('Y-m-d\TH:i:s\Z')));
                } else {
                    $this->transaction->run(function () use ($instruction, $data): void {
                        $before = $this->snapshots->raw();
                        $this->apply($instruction, $data);
                        $this->garbage->collectDetached($before);
                        $this->snapshots->raw()->renderers();
                        $this->issues->reconcile();
                    });
                    $this->renderer->reconcileAll();
                    $this->settings->write('authorization_observed', true);
                }
                $this->history->append($name, $ref, true, null);
                return $this->response(200, new JsonObject(['ok' => true,'instruction' => $name,'ref' => $ref]));
            } catch (DomainError $error) {
                if ($authenticatedEnvelope) {
                    $this->history->append($name, $ref, false, $error->getMessage());
                }
                return $this->response($error->httpStatus, new JsonObject(['ok' => false,'instruction' => $name,'ref' => $ref,'message' => $error->getMessage()]));
            }
        });
    }

    private function reference(string $instruction, JsonObject $data): ?string
    {
        foreach (['configurationRef','placementRef','textTemplateRef','contentId','channelPublicId'] as $key) {
            if ($data->has($key)) {
                $value = $data->get($key);
                if (is_string($value) && trim($value) !== '') {
                    return trim($value);
                }
            }
        }
        if ($instruction === PushInstruction::WEB_CONTENT_UPSERT->value && $data->has('content')) {
            $content = $data->get('content');
            if ($content instanceof JsonObject && $content->has('contentId')) {
                $id = $content->get('contentId');
                if (is_string($id) && trim($id) !== '') {
                    return trim($id);
                }
            }
        }
        return null;
    }

    private function apply(PushInstruction $instruction, JsonObject $data): void
    {
        if ($instruction === PushInstruction::WEB_CONTENT_UPSERT || $instruction === PushInstruction::WEB_CONFIGURATION_UPSERT) {
            $this->upsertDictionaries($data);
        }
        switch ($instruction) {
            case PushInstruction::WEB_CONTENT_UPSERT:
                $item = ContentItem::fromJson($data->object('content'));
                $batch = $this->snapshots->latest() ?? $this->snapshots->createBatch(new \DateTimeImmutable('now', new \DateTimeZone('UTC')), 0);
                $this->content->upsert(trim($data->string('pageUrl', true)), $item, $batch->id);
                return;
            case PushInstruction::WEB_CONTENT_DELETE:
                $this->content->delete(trim($data->string('pageUrl', true)), trim($data->string('contentId', true)));
                return;
            case PushInstruction::WEB_CONFIGURATION_UPSERT:
                $this->dictionary->upsertConfiguration(trim($data->string('configurationRef', true)), Configuration::fromJson($data->object('configuration')));
                return;
            case PushInstruction::WEB_CONFIGURATION_DELETE:
                $this->dictionary->deleteConfiguration(trim($data->string('configurationRef', true)));
                return;
            case PushInstruction::WEB_PLACEMENT_UPSERT:
                $this->dictionary->upsertPlacement(trim($data->string('placementRef', true)), Placement::fromJson($data->object('placement')));
                return;
            case PushInstruction::WEB_PLACEMENT_DELETE:
                $this->dictionary->deletePlacement(trim($data->string('placementRef', true)));
                return;
            case PushInstruction::WEB_TEXT_TEMPLATE_UPSERT:
                $this->dictionary->upsertTextTemplate(trim($data->string('textTemplateRef', true)), TextTemplate::fromJson($data->object('textTemplate')));
                return;
            case PushInstruction::WEB_TEXT_TEMPLATE_DELETE:
                $this->dictionary->deleteTextTemplate(trim($data->string('textTemplateRef', true)));
                return;
            case PushInstruction::CHANNEL_UPSERT:
                $channel = $this->settings->channelDetails();
                $language = $channel->language;
                if ($data->has('visitorPreferredDisclosureLanguageMode') && $data->has('visitorFallbackDisclosureLanguageBcp47')) {
                    $mode = trim($data->string('visitorPreferredDisclosureLanguageMode'));
                    $fallback = trim($data->string('visitorFallbackDisclosureLanguageBcp47'));
                    if ($mode !== '' && $fallback !== '') {
                        $language = LanguageSettings::fromStrings($mode, $fallback);
                    }
                }
                $this->settings->saveChannelDetails(new ChannelDetails(trim($data->string('displayName')), $channel->paths, $language, $channel->pushStatus));
                return;
            case PushInstruction::CHANNEL_DELETE:
                throw new DomainError(ErrorCode::Invalid, 'Channel deletion requires the reset operation.', 400);
        }
    }

    private function upsertDictionaries(JsonObject $data): void
    {
        foreach (['configurations','placements','textTemplates'] as $key) {
            if (!$data->has($key)) {
                continue;
            }
            foreach ($data->object($key)->values as $ref => $value) {
                $object = JsonDecoder::object($value);
                match ($key) {
                    'configurations'=>$this->dictionary->upsertConfiguration($ref, Configuration::fromJson($object)),
                    'placements'=>$this->dictionary->upsertPlacement($ref, Placement::fromJson($object)),
                    'textTemplates'=>$this->dictionary->upsertTextTemplate($ref, TextTemplate::fromJson($object)),
                };
            }
        }
    }

    private function response(int $status, JsonObject $body): FrontResponse
    {
        return new FrontResponse($status, 'application/json; charset=utf-8', JsonEncoder::encode($body), ['Cache-Control' => 'no-store']);
    }
}
