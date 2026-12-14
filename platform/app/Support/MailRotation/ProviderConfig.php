<?php

namespace App\Support\MailRotation;

/**
 * One configured sending provider. Credentials live only in this object: they are never part of
 * toArray()/var_dump/logs (see masked()).
 */
final readonly class ProviderConfig
{
    /**
     * @param  array{day:?int,hour:?int,month:?int}  $limits  null = unlimited for that period
     * @param  list<string>  $dkimSelectors
     */
    public function __construct(
        public string $name,
        public bool $enabled,
        public string $host,
        public int $port,
        public string $encryption,
        public string $username,
        #[\SensitiveParameter] public string $password,
        public string $fromAddress,
        public string $fromName,
        public array $limits,
        public int $weight,
        public int $priority,
        public bool $productionAllowed,
        public bool $sandbox,
        public ?string $spfInclude,
        public array $dkimSelectors,
        public ?string $timezone,
    ) {}

    /** @param array<string, mixed> $c */
    public static function fromArray(string $name, array $c): self
    {
        $limit = static fn ($v): ?int => $v === null || $v === '' || (int) $v <= 0 ? null : (int) $v;
        $selectors = $c['dns']['dkim_selectors'] ?? [];
        if (is_string($selectors)) {
            $selectors = array_filter(array_map('trim', explode(',', $selectors)), fn (string $s) => $s !== '');
        }

        return new self(
            name: $name,
            enabled: filter_var($c['enabled'] ?? false, FILTER_VALIDATE_BOOL),
            host: trim((string) ($c['host'] ?? '')),
            port: (int) ($c['port'] ?? 587),
            encryption: strtolower((string) ($c['encryption'] ?? 'tls')),
            username: (string) ($c['username'] ?? ''),
            password: (string) ($c['password'] ?? ''),
            fromAddress: trim((string) ($c['from_address'] ?? '')),
            fromName: trim((string) ($c['from_name'] ?? '')),
            limits: [
                'day' => $limit($c['limits']['day'] ?? null),
                'hour' => $limit($c['limits']['hour'] ?? null),
                'month' => $limit($c['limits']['month'] ?? null),
            ],
            weight: max(0, (int) ($c['weight'] ?? 1)),
            priority: (int) ($c['priority'] ?? 100),
            productionAllowed: filter_var($c['production_allowed'] ?? true, FILTER_VALIDATE_BOOL),
            sandbox: filter_var($c['sandbox'] ?? false, FILTER_VALIDATE_BOOL),
            spfInclude: ($c['dns']['spf_include'] ?? null) ?: null,
            dkimSelectors: array_values($selectors),
            timezone: ($c['timezone'] ?? null) ?: null,
        );
    }

    /** Host, credentials and a verified sender are all required before a provider may be used. */
    public function isConfigured(): bool
    {
        return $this->host !== '' && $this->username !== '' && $this->password !== ''
            && filter_var($this->fromAddress, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function allowedIn(string $environment): bool
    {
        return $this->productionAllowed || $environment !== 'production';
    }

    public function fromDomain(): ?string
    {
        $at = strrpos($this->fromAddress, '@');

        return $at === false ? null : strtolower(substr($this->fromAddress, $at + 1));
    }

    /** Safe display form: first two characters + stars, never the whole value. */
    public static function mask(string $value): string
    {
        if ($value === '') {
            return '';
        }

        return mb_substr($value, 0, min(2, max(0, mb_strlen($value) - 1))).str_repeat('*', 6);
    }

    /** @return array<string, mixed> Safe for UI, logs and status output (no password). */
    public function masked(): array
    {
        return [
            'name' => $this->name,
            'host' => $this->host,
            'port' => $this->port,
            'encryption' => $this->encryption,
            'username' => self::mask($this->username),
            'password' => $this->password !== '' ? '********' : '',
            'from_address' => $this->fromAddress,
            'limits' => $this->limits,
            'weight' => $this->weight,
            'priority' => $this->priority,
        ];
    }

    /** @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return $this->masked();
    }
}
