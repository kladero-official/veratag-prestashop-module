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

namespace VeraTag\PrestaShop\Renderer;

use VeraTag\PrestaShop\Core\DomainError;
use VeraTag\PrestaShop\Core\ErrorCode;
use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Core\RendererRequirement;
use VeraTag\PrestaShop\Backend\BackendService;
use VeraTag\PrestaShop\Persistence\RendererRepository;
use VeraTag\PrestaShop\Persistence\SettingsRepository;
use VeraTag\PrestaShop\Persistence\SnapshotRepository;
use VeraTag\PrestaShop\Host\FrontResponse;

final readonly class RendererCache
{
    public function __construct(private string $root, private RendererRepository $repository, private SettingsRepository $settings, private SnapshotRepository $snapshots, private BackendService $backend)
    {
    }

    public function directory(): string
    {
        if (!is_dir($this->root) && !mkdir($this->root, 0750, true) && !is_dir($this->root)) {
            throw new DomainError(ErrorCode::Cache, 'Unable to create private renderer storage.');
        }
        if (is_link($this->root) || !is_writable($this->root)) {
            throw new DomainError(ErrorCode::Cache, 'Private renderer storage is not writable.');
        }
        return $this->root;
    }

    private function path(RendererRequirement $renderer): string
    {
        return $this->root . '/' . $renderer->fileName;
    }

    private function bytes(RendererRequirement $renderer): ?string
    {
        $record = $this->repository->find($renderer->fileName);
        $path = $this->path($renderer);
        if ($record === null || $record->string('version') !== $renderer->version || !is_file($path) || is_link($path)) {
            return null;
        }
        $size = filesize($path);
        if ($size === false || $size !== $record->integer('size') || $size > 1048576) {
            return null;
        }
        $data = file_get_contents($path);
        return $data !== false && hash_equals($record->string('sha256'), hash('sha256', $data)) ? $data : null;
    }

    public function reconcile(RendererRequirement $renderer): JsonObject
    {
        $time = gmdate('Y-m-d H:i:s');
        if ($this->bytes($renderer) === null) {
            try {
                $bytes = $this->backend->fetchRenderer($this->settings->getApiKey(), $renderer);
                $directory = $this->directory();
                $temporary = tempnam($directory, '.renderer-');
                if ($temporary === false) {
                    throw new DomainError(ErrorCode::Cache, 'Unable to create renderer temporary file.');
                }
                try {
                    if (file_put_contents($temporary, $bytes, LOCK_EX) !== strlen($bytes) || !chmod($temporary, 0640) || !rename($temporary, $this->path($renderer))) {
                        throw new DomainError(ErrorCode::Cache, 'Unable to store renderer bytes.');
                    }
                    $this->repository->store($renderer, hash('sha256', $bytes), strlen($bytes), $time);
                    $this->repository->storeStatus($renderer, true, null, $time);
                } finally {
                    if (is_file($temporary) && !unlink($temporary)) {
                        throw new DomainError(ErrorCode::Cache, 'Unable to remove temporary renderer file.');
                    }
                }
            } catch (DomainError $error) {
                $this->repository->storeStatus($renderer, false, $error->getMessage(), $time);
            }
        }
        return $this->status($renderer);
    }

    public function status(RendererRequirement $renderer): JsonObject
    {
        $valid = $this->bytes($renderer) !== null;
        $status = $this->repository->status($renderer->fileName);
        $cached = $this->repository->find($renderer->fileName);
        $ok = $valid && ($status === null || $status->boolean('ok'));
        return new JsonObject(['fileName' => $renderer->fileName,'requiredVersion' => $renderer->version,'cachedVersion' => $cached?->string('version'),'lastFetchOk' => $ok,'lastFetchErrorMessage' => $status !== null && !$status->boolean('ok') ? $status->nullableString('error_message') : null,'lastFetchAt' => $status?->string('fetched_at')]);
    }

    public function publicUrl(RendererRequirement $renderer): ?string
    {
        $bytes = $this->bytes($renderer);
        return $bytes === null ? null : '/veratag/v1/render-scripts?fileName=' . rawurlencode($renderer->fileName) . '&v=' . rawurlencode($renderer->version) . '&h=' . hash('sha256', $bytes);
    }

    public function serve(string $name, string $version, string $digest): FrontResponse
    {
        $required = $this->snapshots->raw()->renderers();
        if (isset($required[$name]) && $required[$name]->version === $version) {
            $bytes = $this->bytes($required[$name]);
            if ($bytes !== null && hash_equals(hash('sha256', $bytes), $digest)) {
                return new FrontResponse(200, 'application/javascript; charset=utf-8', $bytes, ['Cache-Control' => 'public, max-age=31536000, immutable','ETag' => '"' . $digest . '"']);
            }
        }
        return new FrontResponse(404, 'text/plain; charset=utf-8', 'Not found');
    }

    public function removeUnused(): void
    {
        $required = $this->snapshots->raw()->renderers();
        foreach ($this->repository->names() as $name) {
            if (!isset($required[$name])) {
                $this->remove($name);
            }
        }
    }

    public function clear(): void
    {
        foreach ($this->repository->names() as $name) {
            $this->remove($name);
        }
        if (is_dir($this->root) && !rmdir($this->root)) {
            throw new DomainError(ErrorCode::Cache, 'Private renderer directory is not empty.');
        }
    }

    private function remove(string $name): void
    {
        if (!preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]*\.js\z/D', $name) || str_contains($name, '..')) {
            throw new DomainError(ErrorCode::Cache, 'Invalid stored renderer name.');
        }
        $path = $this->root . '/' . $name;
        if ((is_file($path) || is_link($path)) && !unlink($path)) {
            throw new DomainError(ErrorCode::Cache, 'Unable to delete renderer.');
        }
        $this->repository->delete($name);
    }
}
