<?php

namespace App\Services;

use Illuminate\Support\Facades\Config;

/**
 * Centralized configuration management service.
 *
 * Provides typed access to application configuration values,
 * abstracting direct config() calls and enabling easier testing
 * and future migration to other configuration sources.
 */
class ConfigurationService
{
    /**
     * Get the application name.
     */
    public function appName(): string
    {
        return (string) Config::get('app.name', 'EduNexa');
    }

    /**
     * Get the application URL host.
     */
    public function appHost(): string
    {
        $url = (string) Config::get('app.url', 'http://127.0.0.1:8000');
        $host = parse_url($url, PHP_URL_HOST);

        return $host ?? 'localhost';
    }

    /**
     * Get the base host for tenant subdomain resolution.
     */
    public function baseHost(): string
    {
        return strtolower($this->appHost());
    }

    /**
     * Get the token TTL in days.
     */
    public function tokenTtlDays(): int
    {
        return (int) Config::get('auth.unified.token_ttl_days', 30);
    }

    /**
     * Get the MFA challenge TTL in minutes.
     */
    public function mfaChallengeTtlMinutes(): int
    {
        return (int) Config::get('auth.unified.mfa_challenge_ttl_minutes', 5);
    }

    /**
     * Get the school-scoped roles.
     *
     * @return list<string>
     */
    public function schoolScopedRoles(): array
    {
        return (array) Config::get('auth.unified.school_scoped_roles', []);
    }

    /**
     * Check if email verification is required.
     */
    public function requireEmailVerification(): bool
    {
        return (bool) Config::get('auth.require_email_verification', false);
    }

    /**
     * Get the password reset token table name.
     */
    public function passwordResetTokenTable(): string
    {
        return (string) Config::get('auth.passwords.users.table', 'password_reset_tokens');
    }

    /**
     * Get the password reset token expiry in minutes.
     */
    public function passwordResetTokenExpireMinutes(): int
    {
        return (int) Config::get('auth.passwords.users.expire', 60);
    }

    /**
     * Get the password reset throttle in seconds.
     */
    public function passwordResetThrottleSeconds(): int
    {
        return (int) Config::get('auth.passwords.users.throttle', 60);
    }

    /**
     * Get the document max size in KB.
     */
    public function documentMaxSizeKb(): int
    {
        return (int) Config::get('documents.max_size_kb', 10240);
    }

    /**
     * Get the antivirus binary path.
     */
    public function antivirusBinary(): ?string
    {
        return Config::get('documents.antivirus_binary');
    }

    /**
     * Check if antivirus scanning is required.
     */
    public function requireAntivirus(): bool
    {
        return (bool) Config::get('documents.require_antivirus', false);
    }

    /**
     * Get the allowed MIME types for documents.
     *
     * @return list<string>
     */
    public function allowedDocumentMimes(): array
    {
        return (array) Config::get('documents.allowed_mimes', ['application/pdf', 'image/jpeg', 'image/png']);
    }

    /**
     * Get the EduNexa brand name.
     */
    public function brandName(): string
    {
        return (string) Config::get('edunexa.brand.name', 'EduNexa');
    }

    /**
     * Get the EduNexa brand descriptor.
     */
    public function brandDescriptor(): string
    {
        return (string) Config::get('edunexa.brand.descriptor', 'School ERP');
    }

    /**
     * Get the EduNexa vendor workspace configuration.
     *
     * @return array<string, mixed>
     */
    public function vendorWorkspace(): array
    {
        return (array) Config::get('edunexa.vendor_workspace', []);
    }

    /**
     * Get all EduNexa workspaces.
     *
     * @return array<string, array<string, mixed>>
     */
    public function workspaces(): array
    {
        return (array) Config::get('edunexa.workspaces', []);
    }

    /**
     * Get the invitation roles.
     *
     * @return list<string>
     */
    public function invitationRoles(): array
    {
        return (array) Config::get('edunexa.invitation_roles', []);
    }

    /**
     * Get the legacy compatibility redirects flag.
     */
    public function legacyCompatibilityRedirects(): bool
    {
        return (bool) Config::get('legacy.compatibility_redirects', false);
    }

    /**
     * Get the legacy auth prefixes.
     *
     * @return list<string>
     */
    public function legacyAuthPrefixes(): array
    {
        return (array) Config::get('legacy.auth_prefixes', []);
    }

    /**
     * Get the legacy auth suffixes.
     *
     * @return list<string>
     */
    public function legacyAuthSuffixes(): array
    {
        return (array) Config::get('legacy.auth_suffixes', []);
    }

    /**
     * Get the legacy exact URIs.
     *
     * @return list<string>
     */
    public function legacyExactUris(): array
    {
        return (array) Config::get('legacy.exact_uris', []);
    }

    /**
     * Get the site content pages configuration.
     *
     * @return array<string, array<string, mixed>>
     */
    public function siteContentPages(): array
    {
        return (array) Config::get('site-content.pages', []);
    }

    /**
     * Get a site content section configuration.
     *
     * @return array<string, mixed>
     */
    public function siteContentSection(string $section): array
    {
        return (array) Config::get("site-content.{$section}", []);
    }

    /**
     * Get the portal modules configuration.
     *
     * @return array<string, array<string, mixed>>
     */
    public function portalModules(): array
    {
        return (array) Config::get('portals.modules', []);
    }

    /**
     * Get the demo credentials configuration.
     *
     * @return array<string, array<string, mixed>>
     */
    public function demoCredentials(): array
    {
        return (array) Config::get('portals.demo_credentials', []);
    }
}
