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
use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\JsonList;
use VeraTag\PrestaShop\Persistence\SettingsRepository;
use VeraTag\PrestaShop\Renderer\RendererCache;
use VeraTag\PrestaShop\Bootstrap\GeneratedBuildConfig;

final readonly class HostSetup
{
    public function __construct(
        private SecretBox $secret,
        private RendererCache $storage,
        private SettingsRepository $settings,
        private ShopContext $shop
    ) {
    }

    public function status(): JsonObject
    {
        return $this->build(false);
    }

    public function recheck(): JsonObject
    {
        return $this->build(true);
    }

    private function build(bool $write): JsonObject
    {
        $raw = getenv('VERATAG_SECRET_KEY');
        $decoded = is_string($raw) ? base64_decode($raw, true) : false;
        $valid = is_string($decoded) && strlen($decoded) === SODIUM_CRYPTO_SECRETBOX_KEYBYTES
            && base64_encode($decoded) === $raw;
        if (is_string($decoded)) {
            sodium_memzero($decoded);
        }
        $fingerprint = $valid ? $this->secret->fingerprint() : '';
        $heartbeat = $this->settings->read('heartbeat');
        $recent = false;
        $agreement = false;
        if ($heartbeat !== null) {
            if (!$heartbeat instanceof JsonObject) {
                throw new DomainError(ErrorCode::Storage, 'Invalid stored scheduler heartbeat.');
            }
            $age = time() - $heartbeat->integer('time');
            $agreement = $valid && hash_equals($fingerprint, $heartbeat->string('fingerprint'));
            $recent = $agreement && $age >= 0 && $age <= 180;
        }
        $secretDetail = 'Set VERATAG_SECRET_KEY in the web and command-line environments. A missing or invalid key prevents storing credentials.';
        if ($valid && $heartbeat !== null && !$agreement) {
            $secretDetail .= ' The scheduled job is using a different encryption key.';
        }
        $storage = $this->storageCheck($write);
        $checks = [
            $this->check('secret', 'Encryption key', !$valid || ($heartbeat !== null && !$agreement) ? 'action_required' : 'ok', $secretDetail),
            $storage,
            $this->check('recurring-job', 'Scheduled synchronization', $recent ? 'ok' : 'action_required', 'Run the vera[tag] command every minute using system cron. The module retrieves data every 45 minutes.'),
        ];
        // Only an incoming push can change this row, so it is listed only while push is enabled.
        if ($this->settings->isPushEnabled()) {
            $checks[] = $this->check('authorization', 'Push authorization header', $this->settings->read('authorization_observed') === true ? 'ok' : 'warning', 'Forward the Authorization request header unchanged to PHP. Push synchronization cannot authenticate without it.');
        }
        $actionRequired = false;
        foreach ($checks as $check) {
            // A warning (no push seen yet) is information, not a step that is still open.
            if ($check->string('state') === 'action_required') {
                $actionRequired = true;
            }
        }
        return new JsonObject(['title' => 'Module setup', 'checks' => new JsonList($checks), 'actionLabel' => 'Recheck setup', 'actionRequired' => $actionRequired]);
    }

    private function storageCheck(bool $write): JsonObject
    {
        $detail = 'The web and scheduled job users need write access to the module data directory, which must not serve executable files.';
        try {
            $directory = $this->storage->directory();
            if ($write) {
                $scratch = tempnam($directory, '.setup-');
                if ($scratch === false) {
                    throw new DomainError(ErrorCode::Cache, 'Unable to create setup scratch file.');
                }
                $target = $scratch . '.checked';
                try {
                    if (dirname($scratch) !== $directory || file_put_contents($scratch, 'vera[tag]') !== strlen('vera[tag]') || !rename($scratch, $target)) {
                        throw new DomainError(ErrorCode::Cache, 'Unable to verify private storage writes.');
                    }
                } finally {
                    foreach ([$scratch, $target] as $path) {
                        if (is_file($path) && !unlink($path)) {
                            throw new DomainError(ErrorCode::Cache, 'Unable to remove setup scratch file.');
                        }
                    }
                }
            }
        } catch (DomainError $error) {
            if ($error->errorCode !== ErrorCode::Cache) {
                throw $error;
            }
            return $this->check('storage', 'Private storage', 'action_required', $detail . ' ' . $error->getMessage());
        }
        return $this->check('storage', 'Private storage', 'ok', $detail);
    }

    private function check(string $id, string $label, string $state, string $detail): JsonObject
    {
        return new JsonObject(['id' => $id, 'label' => $label, 'state' => $state, 'detail' => $detail]);
    }
}
