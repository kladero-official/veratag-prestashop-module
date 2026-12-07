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

namespace VeraTag\PrestaShop\Bootstrap;

use VeraTag\PrestaShop\Core\DomainError;
use VeraTag\PrestaShop\Core\ErrorCode;
use Doctrine\DBAL\Connection;
use VeraTag\PrestaShop\Backend\{BackendService,CompatibilityService,HttpClient};
use VeraTag\PrestaShop\Host\{ShopContext,SecretBox,HostSetup};
use VeraTag\PrestaShop\Persistence\{SchemaManager,Transaction,ShopLock,SettingsRepository,SnapshotRepository,ContentRepository,DictionaryRepository,IssueRepository,RendererRepository,PushHistoryRepository,ContentOverview};
use VeraTag\PrestaShop\Synchronization\{PullService,PushService,PushConfigurationService,DueScheduler,IssueAggregator,GarbageCollector};
use VeraTag\PrestaShop\Frontend\{DisclosureLoader,VerificationService};
use VeraTag\PrestaShop\Renderer\{RendererCache,ReconciliationService};
use VeraTag\PrestaShop\Reset\ResetService;

final readonly class ModuleFactory
{
    private SettingsRepository $settings;
    private PullService $pull;
    private PushService $push;
    private DisclosureLoader $disclosures;
    private RendererCache $renderer;
    private ResetService $reset;
    public SnapshotRepository $snapshots;
    public ContentOverview $overview;
    public PushHistoryRepository $history;
    public PushConfigurationService $pushConfiguration;
    public ReconciliationService $reconciliation;
    public VerificationService $verification;
    public HostSetup $setup;
    public DueScheduler $scheduler;
    public CompatibilityService $compatibility;
    public BackendService $backend;
    public ShopLock $lock;

    private function __construct(Connection $db, public ShopContext $shop, string $moduleRoot, string $shopRoot, string $version)
    {
        $schema = new SchemaManager($db, _DB_PREFIX_);
        $secret = new SecretBox();
        $this->lock = new ShopLock($db, _DB_PREFIX_, $shop->shopId);
        $transaction = new Transaction($db);
        $this->settings = new SettingsRepository($db, $schema, $shop->shopId, $secret);
        $content = new ContentRepository($db, $schema, $shop->shopId);
        $dictionary = new DictionaryRepository($db, $schema, $shop->shopId);
        $issues = new IssueRepository($db, $schema, $shop->shopId);
        $aggregate = new IssueAggregator($content, $dictionary, $issues);
        $this->snapshots = new SnapshotRepository($db, $schema, $shop->shopId, $this->settings, $content, $dictionary, $aggregate, $issues);
        $this->overview = new ContentOverview($db, $schema, $shop->shopId, $content, $issues);
        $this->history = new PushHistoryRepository($db, $schema, $shop->shopId);
        $client = new HttpClient($this->settings, $version, $moduleRoot);
        $this->backend = new BackendService($client);
        $this->compatibility = new CompatibilityService($client);
        $this->renderer = new RendererCache($shopRoot . '/var/modules/veratag/' . $shop->shopId . '/render-scripts', new RendererRepository($db, $schema, $shop->shopId), $this->settings, $this->snapshots, $this->backend);
        $this->reconciliation = new ReconciliationService($this->renderer, $this->snapshots, $this->settings);
        $this->pushConfiguration = new PushConfigurationService($this->backend, $this->settings, $this->lock, $shop);
        $this->reset = new ResetService($this->settings, $this->snapshots, $this->history, $this->renderer, $transaction, $this->lock, $this->pushConfiguration);
        $this->pull = new PullService($this->backend, $this->settings, $this->snapshots, $content, $transaction, $this->lock, $this->reconciliation);
        $this->push = new PushService($this->settings, $this->snapshots, $content, $dictionary, $this->history, $transaction, $this->lock, $aggregate, new GarbageCollector($this->snapshots, $dictionary), $this->reconciliation, $this->reset);
        $this->disclosures = new DisclosureLoader($this->snapshots);
        $this->verification = new VerificationService($this->settings, $shop, $this->lock);
        $this->setup = new HostSetup($secret, $this->renderer, $this->settings, $shop);
        $this->scheduler = new DueScheduler($this->settings, $this->pull, $this->reconciliation, $this->lock, $secret);
    }

    public static function connection(): Connection
    {
        $module = \Module::getInstanceByName('veratag');
        if (!$module instanceof \Veratag) {
            throw new DomainError(ErrorCode::Storage, 'Module is unavailable.');
        }
        // The back office, the console and the storefront each have their own container; Module::get() picks the
        // one of the running request.
        $db = $module->get('doctrine.dbal.default_connection');
        if (!$db instanceof Connection) {
            throw new DomainError(ErrorCode::Storage, 'Native database connection is unavailable.');
        }
        return $db;
    }

    /** @return list<int> */
    public static function shopIds(): array
    {
        $result = [];
        foreach (\Shop::getShops(false, null, true) as $id) {
            if (is_int($id) && $id > 0) {
                $result[] = $id;
            } elseif (is_string($id) && ctype_digit($id) && (int)$id > 0) {
                $result[] = (int)$id;
            } else {
                throw new DomainError(ErrorCode::Invalid, 'Invalid native shop identifier.');
            }
        }
        return $result;
    }

    public static function forShop(int $shopId): self
    {
        $module = \Module::getInstanceByName('veratag');
        if (!$module instanceof \Veratag || !is_string($module->version)) {
            throw new DomainError(ErrorCode::Invalid, 'Module is unavailable.');
        }
        return new self(self::connection(), ShopContext::fromNative($shopId), dirname(__DIR__, 3), _PS_ROOT_DIR_, $module->version);
    }

    public function settings(): SettingsRepository
    {
        return $this->settings;
    }
    public function pull(): PullService
    {
        return $this->pull;
    }
    public function push(): PushService
    {
        return $this->push;
    }
    public function disclosures(): DisclosureLoader
    {
        return $this->disclosures;
    }
    public function renderer(): RendererCache
    {
        return $this->renderer;
    }
    public function reset(): ResetService
    {
        return $this->reset;
    }
}
