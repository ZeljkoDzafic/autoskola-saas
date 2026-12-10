<?php

declare(strict_types=1);

namespace App\Http\Controllers\Practice;

use App\Domain\Registers\RegisterRenderer;
use App\Domain\Registers\RegisterTemplates;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Organization;
use App\Models\TheoryClass;
use App\Support\Authorization\InstructorScope;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

/** Interne evidencije po BiH Pravilniku kao PDF A4 ili CSV. Nikad se ne predstavljaju kao sluzbeni obrasci. */
final class DownloadRegister
{
    public function __invoke(Request $request, string $type, string $format, RegisterRenderer $renderer): Response
    {
        abort_unless(in_array($type, ['matricna', 'teorija', 'instruktor'], true) && in_array($format, ['pdf', 'csv'], true), 404);

        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'group' => ['nullable', 'string', 'max:60'],
            'instructor_id' => [Rule::requiredIf($type === 'instruktor'), 'nullable', 'uuid'],
            'enrollment_id' => ['nullable', 'uuid'],
        ]);
        $user = $request->user();
        $organizationId = app(TenantContext::class)->id();
        $from = CarbonImmutable::createFromFormat('!Y-m-d', $data['from']);
        $to = CarbonImmutable::createFromFormat('!Y-m-d', $data['to']);
        abort_if($from->diffInDays($to) > 800, 422);

        $country = (string) Organization::query()->whereKey($organizationId)->value('country_code');
        $template = RegisterTemplates::forCountry($country);

        $document = match ($type) {
            'matricna' => $this->matricna($template, $organizationId, $from, $to),
            'teorija' => $this->theory($template, $organizationId, $data['group'] ?? null, $from, $to),
            default => $this->instructor($template, $organizationId, $data, $from, $to, $user),
        };

        DB::table('access_audit_logs')->insert([
            'actor_user_id' => $user->id, 'acting_organization_id' => $organizationId, 'action' => 'registers.exported',
            'resource_type' => 'register', 'context' => json_encode(['type' => $type, 'format' => $format, 'template' => $template->code(), 'from' => $data['from'], 'to' => $data['to']], JSON_THROW_ON_ERROR),
        ]);

        $name = "{$type}-{$data['from']}-{$data['to']}.{$format}";
        $headers = ['Cache-Control' => 'private, no-store', 'X-Register-Status' => 'unconfirmed-internal'];

        return $format === 'csv'
            ? response($renderer->csv($document), 200, $headers + ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="'.$name.'"'])
            : response($renderer->pdf($document), 200, $headers + ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="'.$name.'"']);
    }

    private function matricna($template, string $organizationId, CarbonImmutable $from, CarbonImmutable $to)
    {
        Gate::authorize('viewAny', Enrollment::class);

        return $template->matricnaKnjiga($organizationId, $from, $to);
    }

    private function theory($template, string $organizationId, ?string $group, CarbonImmutable $from, CarbonImmutable $to)
    {
        Gate::authorize('viewAny', TheoryClass::class);

        return $template->theoryDiary($organizationId, $group, $from, $to);
    }

    /** @param array<string, mixed> $data */
    private function instructor($template, string $organizationId, array $data, CarbonImmutable $from, CarbonImmutable $to, $user)
    {
        Gate::authorize('viewAny', Lesson::class);
        abort_unless(InstructorScope::owns($user, $data['instructor_id']), 403);

        return $template->instructorDiary($organizationId, $data['instructor_id'], $from, $to, $data['enrollment_id'] ?? null);
    }
}
