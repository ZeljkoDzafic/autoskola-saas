<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Javni direktorijum autoskola — bez auth/tenant middleware-a.
 * Vraca samo aktivne autoskole (organizacije).
 */
final class SchoolController extends Controller
{
    public function __invoke(Request $request)
    {
        $schools = DB::table('organizations')
            ->where('status', 'active')
            ->select('id', 'legal_name', 'public_name', 'country_code', 'created_at')
            ->orderBy('public_name')
            ->get();

        // Preglednik dobija stranicu imenika; API klijenti (Accept: application/json) dobijaju JSON.
        if ($request->route()?->getName() === 'schools.directory' && $request->prefers(['text/html', 'application/json']) === 'text/html') {
            return response()->view('public.schools', ['schools' => $schools]);
        }

        return response()->json([
            'data' => $schools,
            'meta' => ['count' => $schools->count()],
        ]);
    }
}
