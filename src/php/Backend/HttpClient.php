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

namespace VeraTag\PrestaShop\Backend;

use VeraTag\PrestaShop\Core\DomainError;
use VeraTag\PrestaShop\Core\ErrorCode;
use VeraTag\PrestaShop\Core\JsonEncoder;
use VeraTag\PrestaShop\Core\JsonObject;
use VeraTag\PrestaShop\Persistence\SettingsRepository;

final readonly class HttpClient
{
    public function __construct(private SettingsRepository $settings, private string $moduleVersion, private string $moduleRoot)
    {
    }

    public function request(HttpMethod $method, Endpoint $endpoint, string $apiKey, ?JsonObject $body = null, int $timeout = 20, ?int $maximumBytes = null, ?string $version = null): HttpResponse
    {
        if (trim($apiKey) === '' || preg_match('/[\r\n]/', $apiKey)) {
            throw new DomainError(ErrorCode::Backend, 'Missing or invalid Pull Synchronization API Key.', 400);
        }
        $url = Endpoints::url($endpoint, $version);
        $curl = curl_init($url);
        if ($curl === false) {
            return new HttpResponse(0, '', '', '', 'Unable to initialize backend transport.');
        }
        $buffer = '';
        $statusText = '';
        $limit = $maximumBytes ?? 33554432;
        $headers = ['Authorization: Bearer ' . $apiKey,'Accept: application/json','X-Cms-Plugin-Channel-Type: channel:type:cms:prestashop','X-Cms-Plugin-Version: ' . $this->moduleVersion];
        if ($body !== null) {
            $headers[] = 'Content-Type: application/json';
        }
        try {
            curl_setopt_array($curl, [CURLOPT_CUSTOMREQUEST => $method->value,CURLOPT_HTTPHEADER => $headers,CURLOPT_FOLLOWLOCATION => false,CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYPEER => true,CURLOPT_SSL_VERIFYHOST => 2,CURLOPT_TIMEOUT => $timeout,CURLOPT_CONNECTTIMEOUT => min(10, $timeout),CURLOPT_WRITEFUNCTION => static function (\CurlHandle $handle, string $chunk) use (&$buffer, $limit): int {
                if (strlen($buffer) + strlen($chunk) > $limit) {
                    return 0;
                }
                $buffer .= $chunk;
                return strlen($chunk);
            },CURLOPT_HEADERFUNCTION => static function (\CurlHandle $handle, string $line) use (&$statusText): int {
                if (preg_match('/^HTTP\/\S+ [0-9]{3}(?: (.*))?$/', rtrim($line, "\r\n"), $matches)) {
                    $statusText = trim($matches[1] ?? '');
                }
                return strlen($line);
            }]);
            if ($body !== null) {
                curl_setopt($curl, CURLOPT_POSTFIELDS, JsonEncoder::encode($body));
            }
            if (curl_exec($curl) === false) {
                return new HttpResponse(0, '', '', '', 'Backend transport failed (cURL ' . curl_errno($curl) . ').');
            }
            $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            $contentType = curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
            if (!is_int($status) || $status < 100) {
                throw new DomainError(ErrorCode::Backend, 'Backend response metadata is invalid.', 502);
            }
            return new HttpResponse($status, $statusText, is_string($contentType) ? $contentType : '', $buffer);
        } finally {
            curl_close($curl);
        }
    }
}
