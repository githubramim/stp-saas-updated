<?php

namespace App\Services\Tenancy;

use App\Models\Institute;
use Illuminate\Support\Str;

/**
 * Resolves and generates tenant workspace addresses.
 *
 * One tenant can be reached in two ways:
 *  - a generated subdomain of the configured base domain,
 *  - a manually assigned custom domain (custom domains win).
 *
 * The service is intentionally side-effect free apart from the explicit
 * suggestSubdomain() helper, so it is safe to call from middleware.
 */
class TenantDomainService
{
    public function baseDomain(): ?string
    {
        $base = strtolower(trim((string) config('tenancy.base_domain', '')));

        return $base === '' ? null : rtrim($base, '.');
    }

    public function scheme(): string
    {
        $scheme = strtolower((string) config('tenancy.scheme', 'https'));

        return in_array($scheme, ['http', 'https'], true) ? $scheme : 'https';
    }

    public function reservedSubdomains(): array
    {
        return array_map('strtolower', (array) config('tenancy.reserved', []));
    }

    /**
     * Turn a display name/code into a safe first-choice subdomain.
     */
    public function slug(string $value): string
    {
        return trim(Str::slug($value), '-');
    }

    public function isSubdomainAvailable(string $subdomain, ?int $ignoreInstituteId = null): bool
    {
        $subdomain = strtolower(trim($subdomain));

        if ($subdomain === '' || in_array($subdomain, $this->reservedSubdomains(), true)) {
            return false;
        }

        return ! Institute::query()
            ->where('subdomain', $subdomain)
            ->when($ignoreInstituteId, fn ($query) => $query->whereKeyNot($ignoreInstituteId))
            ->exists();
    }

    /**
     * Suggest an unused subdomain from the institute name, then its code.
     */
    public function suggestSubdomain(string $name, string $code = '', ?int $ignoreInstituteId = null): string
    {
        $candidates = array_filter([
            $this->slug($name),
            $this->slug($code),
            'tenant',
        ]);

        foreach ($candidates as $candidate) {
            $candidate = substr($candidate, 0, 48) ?: 'tenant';

            if ($this->isSubdomainAvailable($candidate, $ignoreInstituteId)) {
                return $candidate;
            }
        }

        $base = substr($candidates[0] ?? 'tenant', 0, 48) ?: 'tenant';
        $suffix = 2;

        do {
            $candidate = substr($base, 0, 53).'-'.$suffix;
            $suffix++;
        } while (! $this->isSubdomainAvailable($candidate, $ignoreInstituteId));

        return $candidate;
    }

    /**
     * Normalise user input into a bare hostname, or null when empty.
     */
    public function normalizeDomain(?string $domain): ?string
    {
        $domain = strtolower(trim((string) $domain));

        if ($domain === '') {
            return null;
        }

        $domain = preg_replace('#^[a-z][a-z0-9+.-]*://#', '', $domain) ?? $domain;
        $domain = explode('/', $domain)[0];
        $domain = preg_replace('/:\d+$/', '', $domain) ?? $domain;

        return rtrim($domain, '.') ?: null;
    }

    public function isValidDomain(?string $domain): bool
    {
        if ($domain === null || $domain === '' || strlen($domain) > 253) {
            return false;
        }

        return (bool) preg_match(
            '/^(?=.{1,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/',
            $domain
        );
    }

    public function hostFor(Institute $institute): ?string
    {
        if ($institute->custom_domain) {
            return strtolower($institute->custom_domain);
        }

        $base = $this->baseDomain();

        if ($base === null || ! $institute->subdomain) {
            return null;
        }

        return strtolower($institute->subdomain).'.'.$base;
    }

    public function urlFor(Institute $institute): ?string
    {
        $host = $this->hostFor($institute);

        return $host === null ? null : $this->scheme().'://'.$host;
    }

    /**
     * Resolve an inbound Host header to a tenant. Custom domains are checked
     * first; otherwise a single-label subdomain of the configured base domain
     * is used.
     */
    public function resolve(string $host): ?Institute
    {
        $host = strtolower(rtrim(trim($host), '.'));

        if ($host === '') {
            return null;
        }

        // Local development hosts (localhost, 127.0.0.1) and bare machine names
        // are never tenant workspaces; skipping the lookup also keeps the
        // middleware safe before the database has been migrated.
        if (! str_contains($host, '.') || filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return null;
        }

        $base = $this->baseDomain();

        // A request to the central domain is the platform, never a tenant.
        if ($base !== null && $host === $base) {
            return null;
        }

        $byCustomDomain = Institute::query()
            ->where('custom_domain', $host)
            ->first();

        if ($byCustomDomain) {
            return $byCustomDomain;
        }

        if ($base === null || ! str_ends_with($host, '.'.$base)) {
            return null;
        }

        $subdomain = substr($host, 0, -strlen('.'.$base));

        // Only one label is accepted so "a.b.example.com" cannot resolve.
        if ($subdomain === '' || str_contains($subdomain, '.')) {
            return null;
        }

        return Institute::query()
            ->where('subdomain', $subdomain)
            ->first();
    }
}
