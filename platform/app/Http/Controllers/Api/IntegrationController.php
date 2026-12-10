<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Models\Lesson;
use App\Models\Vehicle;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Read-only integracioni API (B4). Tenant dolazi isklucivo iz API kljuca (middleware); odgovori ne nose imena polaznika. */
final class IntegrationController
{
    public function lessons(Request $request): JsonResponse
    {
        $data = $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from']]);
        $fromInput = is_string($data['from'] ?? null) ? $data['from'] : now()->toDateString();
        $from = CarbonImmutable::parse($fromInput)->startOfDay();
        $to = CarbonImmutable::parse(is_string($data['to'] ?? null) ? $data['to'] : $from->addDays(7)->toDateString())->addDay()->startOfDay();
        abort_if($from->diffInDays($to) > 92, 422, 'Period je najvise 92 dana.');

        $lessons = Lesson::query()->where('organization_id', app(TenantContext::class)->id())->where('starts_at', '>=', $from)->where('starts_at', '<', $to)
            ->with(['instructor:id,display_name', 'vehicle:id,license_plate'])->orderBy('starts_at')->limit(500)->get();

        $rows = [];
        foreach ($lessons as $l) {
            $rows[] = [
                'id' => $l->id, 'starts_at' => $l->starts_at->toIso8601String(), 'ends_at' => $l->ends_at->toIso8601String(),
                'status' => self::status($l->getAttribute('lesson_status')),
                'instructor' => $l->instructor->display_name ?? null, 'vehicle' => $l->vehicle->license_plate ?? null,
            ];
        }

        return response()->json(['data' => $rows]);
    }

    public function vehicles(): JsonResponse
    {
        $vehicles = Vehicle::query()->where('organization_id', app(TenantContext::class)->id())->orderBy('license_plate')->limit(500)->get();

        $rows = [];
        foreach ($vehicles as $v) {
            $rows[] = ['id' => $v->id, 'license_plate' => $v->license_plate, 'make' => $v->make, 'model' => $v->model, 'category' => $v->category, 'status' => $v->status];
        }

        return response()->json(['data' => $rows]);
    }

    private static function status(mixed $status): string
    {
        return $status instanceof \BackedEnum ? (string) $status->value : (is_string($status) ? $status : '');
    }
}
