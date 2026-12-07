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

enum ErrorCode: string
{
    case Decode = 'veratag_decode_failure';
    case Storage = 'veratag_storage_failure';
    case Credential = 'veratag_credential_storage_failure';
    case Backend = 'veratag_backend_failure';
    case Cache = 'veratag_cache_failure';
    case Invalid = 'veratag_invalid_request';
    case Forbidden = 'veratag_forbidden';
    case Unauthorized = 'veratag_unauthorized';
    case NotFound = 'veratag_not_found';
    case Conflict = 'veratag_conflict';
    case Method = 'veratag_method_not_allowed';
    case VerificationEmpty = 'veratag_settings_invalid_verification_file_token';
    case VerificationFormat = 'veratag_settings_invalid_verification_file_token_format';
    case VerificationExists = 'veratag_settings_verification_file_already_exists';
}
