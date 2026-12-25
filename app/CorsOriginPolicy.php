<?php

namespace App;

use LogicException;

final class CorsOriginPolicy
{
    /**
     * Resolve the allowed CORS origins for an application environment.
     *
     * @return list<string>
     */
    public static function resolve(?string $configuredOrigins, string $environment): array
    {
        $allowedOrigins = $configuredOrigins === null || trim($configuredOrigins) === ''
            ? ($environment === 'production' ? [] : ['*'])
            : array_values(array_filter(
                array_map('trim', explode(',', $configuredOrigins)),
                static fn (string $origin): bool => $origin !== '',
            ));

        if ($environment === 'production' && in_array('*', $allowedOrigins, true)) {
            throw new LogicException(
                'CORS_ALLOWED_ORIGINS must be an explicit production allowlist; wildcard origins are not allowed.',
            );
        }

        return $allowedOrigins;
    }
}
