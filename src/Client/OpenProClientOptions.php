<?php

declare(strict_types=1);

namespace OpenPro\ConnectorSdk\Client;

use OpenPro\ConnectorSdk\Exceptions\OpenProHttpException;

final readonly class OpenProClientOptions
{
    public const DEFAULT_BASE_URL = 'https://api.openpro.ai/api';

    private const LOOPBACK_HOSTS = ['localhost', '127.0.0.1', '[::1]'];

    private const LANGUAGE_PATTERN = '/^[A-Za-z]{2,3}(-[A-Za-z0-9]{2,8})*$/';

    public function __construct(
        public string $token,
        public string $baseUrl = self::DEFAULT_BASE_URL,
        public string $language = 'en',
    ) {
        self::assertToken($token);
        self::assertBaseUrl($baseUrl);
        if (preg_match(self::LANGUAGE_PATTERN, $language) !== 1) {
            throw new OpenProHttpException('Language must be a BCP 47 tag such as "en" or "fr-FR".');
        }
    }

    private static function assertToken(string $token): void
    {
        if (trim($token) === '') {
            throw new OpenProHttpException('API token is required.');
        }

        if (preg_match('/[\s\x00-\x1F\x7F]/', $token) === 1) {
            throw new OpenProHttpException('API token must not contain whitespace or control characters.');
        }
    }

    /** Refuse to send the bearer token over plaintext HTTP, except to a local dev server. */
    private static function assertBaseUrl(string $baseUrl): void
    {
        $parts = parse_url($baseUrl);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if ($host === '' || isset($parts['user']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new OpenProHttpException('Base URL must be an absolute URL without credentials, query or fragment.');
        }

        $isLoopbackHttp = $scheme === 'http' && in_array($host, self::LOOPBACK_HOSTS, true);
        if ($scheme !== 'https' && ! $isLoopbackHttp) {
            throw new OpenProHttpException('Base URL must use HTTPS.');
        }
    }
}
