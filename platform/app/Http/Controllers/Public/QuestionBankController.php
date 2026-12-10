<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\QuestionBank;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\Request;

/**
 * Banke pitanja za teorijski ispit.
 */
final class QuestionBankController extends Controller
{
    public function index(Request $request)
    {
        $banks = QuestionBank::query()->where('organization_id', app(TenantContext::class)->id())->where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get(['id', 'name', 'category', 'description', 'source_type', 'source_name', 'license_name', 'source_version']);

        return response()->json(['data' => $banks]);
    }
}
