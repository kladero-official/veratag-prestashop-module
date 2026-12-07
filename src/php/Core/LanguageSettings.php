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

namespace VeraTag\PrestaShop\Core;

final readonly class LanguageSettings
{
    public function __construct(public LanguageMode $mode, public ?SupportedLanguage $fallback)
    {
        if (($mode === LanguageMode::Initial) !== ($fallback === null)) {
            throw new DomainError(ErrorCode::Decode, 'Incomplete language settings.', 400);
        }
    }

    public static function fromStrings(string $mode, string $fallback): self
    {
        $parsed = LanguageMode::tryFrom($mode);
        $language = SupportedLanguage::tryFrom($fallback);
        if ($parsed === null || ($fallback !== '' && $language === null)) {
            throw new DomainError(ErrorCode::Decode, 'Unsupported language settings.', 400);
        }
        return new self($parsed, $language);
    }

    public function json(): JsonObject
    {
        return new JsonObject(['preferredMode' => $this->mode->value, 'fallbackLanguageBcp47' => $this->fallback?->value ?? '', 'hasBeenSynced' => $this->mode !== LanguageMode::Initial]);
    }
}
