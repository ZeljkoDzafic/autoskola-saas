<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use RuntimeException;

/**
 * Baca se kad tenant-scoped model pokusa izvrsiti upit bez postavljenog TenantContext-a.
 * Namjerno pucanje umjesto tihog vracanja praznog/svih redova (Ustav §3).
 */
final class MissingTenantContextException extends RuntimeException {}
