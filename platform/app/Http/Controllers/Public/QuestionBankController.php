<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\QuestionBank;
use Illuminate\Http\Request;

/**
 * Banke pitanja za teorijski ispit.
 */
final class QuestionBankController extends Controller
{
    public function index(Request $request)
    {
        $banks = QuestionBank::where('is_active', true)
            ->orderBy('category')
            ->orderBy('name')
            ->get(['id', 'name', 'category', 'description']);

        return response()->json(['data' => $banks]);
    }
}