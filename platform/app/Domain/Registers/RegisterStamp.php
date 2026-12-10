<?php

declare(strict_types=1);

namespace App\Domain\Registers;

use App\Models\RegisterSetting;

/** Oznaka na svakom izlazu dok nadlezni organ nije odlucio o elektronskom vodjenju (čl. 31 st. 2 Pravilnika). */
final class RegisterStamp
{
    public static function for(string $organizationId): string
    {
        $setting = RegisterSetting::forOrganization($organizationId);

        if ($setting->electronic_decision_status === 'approved') {
            return __('registers.stamp.approved', ['reference' => $setting->decision_reference ?: '-']);
        }

        return __('registers.stamp.pending');
    }
}
