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
        $from = CarbonImmutable::parse($data['from'] ?? now()->toDateString())->startOfDay();
        $to = CarbonImmutable::parse($data['to'] ?? $from->addDays(7)->toDateString())->addDay()->startOfDay();
        abort_if($from->diffInDays($to) > 92, 422, 'Period je najvise 92 dana.');

        $lessons = Lesson::query()->where('organization_id', app(TenantContext::class)->id())->where('starts_at', '>=', $from)->where('starts_at', '<', $to)
            ->with(['instructor:id,display_name', 'vehicle:id,license_plate'])->orderBy('starts_at')->limit(500)->get();

        return response()->json(['data' => $lessons->map(fn (Lesson $l): array => [
            'id' => $l->id, 'starts_at' => $l->starts_at->toIso8601String(), 'ends_at' => $l->ends_at->toIso8601String(), 'status' => $l->lesson_status->value,
            'instructor' => $l->instructor?->display_name, 'vehicle' => $l->vehicle?->license_plate,
        ])->all()]);
    }

    public function vehicles(): JsonResponse
    {
        $vehicles = Vehicle::query()->where('organization_id', app(TenantContext::class)->id())->orderBy('license_plate')->limit(500)->get();

        return response()->json(['data' => $vehicles->map(fn (Vehicle $v): array => [
            'id' => $v->id, 'license_plate' => $v->license_plate, 'make' => $v->make, 'model' => $v->model, 'category' => $v->category, 'status' => $v->status,
        ])->all()]);
    }
}
