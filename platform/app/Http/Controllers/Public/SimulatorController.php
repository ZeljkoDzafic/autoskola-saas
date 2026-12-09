<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Simulator;
use App\Models\SimulatorBooking;
use App\Models\Student;
use Illuminate\Http\Request;

/**
 * Simulator vožnje i rezervacija termina.
 */
final class SimulatorController extends Controller
{
    public function index(Request $request)
    {
        $simulators = Simulator::where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'location_id', 'status']);

        return response()->json(['data' => $simulators]);
    }

    public function book(Request $request)
    {
        $validated = $request->validate([
            'simulator_id' => 'required|uuid|exists:simulators,id',
            'starts_at' => 'required|date|after:now',
            'ends_at' => 'required|date|after:starts_at',
        ]);

        $student = Student::where('user_id', $request->user()->id)->first();

        if (! $student) {
            return response()->json(['message' => 'Nema prijavljenog polaznika'], 404);
        }

        $simulator = Simulator::find($validated['simulator_id']);

        if (! $simulator || $simulator->status !== 'active') {
            return response()->json(['message' => 'Simulator nije dostupan'], 400);
        }

        // Provera preklapanja termina za isti simulator
        $conflict = SimulatorBooking::where('simulator_id', $validated['simulator_id'])
            ->where('status', '!=', 'cancelled')
            ->where(function ($q) use ($validated) {
                $q->whereBetween('starts_at', [$validated['starts_at'], $validated['ends_at']])
                    ->orWhereBetween('ends_at', [$validated['starts_at'], $validated['ends_at']])
                    ->orWhere(function ($q2) use ($validated) {
                        $q2->where('starts_at', '<', $validated['starts_at'])
                            ->where('ends_at', '>', $validated['ends_at']);
                    });
            })->exists();

        if ($conflict) {
            return response()->json(['message' => 'Termin je zauzet'], 409);
        }

        $booking = SimulatorBooking::create([
            'organization_id' => $student->organization_id,
            'student_id' => $student->id,
            'simulator_id' => $validated['simulator_id'],
            'starts_at' => $validated['starts_at'],
            'ends_at' => $validated['ends_at'],
            'status' => 'scheduled',
        ]);

        return response()->json(['data' => $booking, 'message' => 'Termin simulatora rezervisan'], 201);
    }
}
