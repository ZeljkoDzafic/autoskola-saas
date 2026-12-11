<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Domain\Directory\ProfileDirectory;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Neprezeti profil skole: javna stranica (minimalni poslovni podaci, oznaka "nije verifikovano od skole"), zahtjev za
 * preuzimanje i zahtjev za uklanjanje/ispravku. Ne salje nikakve poruke skolama; sve ide u pregled platforme.
 */
final class ProfileController extends Controller
{
    public function show(ProfileDirectory $profiles, string $profile): View
    {
        $row = $profiles->find($profile);
        abort_if($row === null, 404);

        return view('public.profile', ['profile' => $row]);
    }

    public function claimForm(ProfileDirectory $profiles, string $profile): View
    {
        $row = $profiles->find($profile);
        abort_if($row === null, 404);

        return view('public.profile-claim', ['profile' => $row]);
    }

    public function claim(Request $request, ProfileDirectory $profiles, string $profile): RedirectResponse
    {
        $request->validate([
            'contact_name' => ['required', 'string', 'max:120'], 'contact_email' => ['required', 'email:rfc', 'max:160'],
            'contact_phone' => ['nullable', 'string', 'max:40'], 'proof' => ['required', 'string', 'min:10', 'max:2000'], 'website' => ['nullable', 'max:0'],
        ]);
        $profiles->claim($profile, [
            'contact_name' => $request->string('contact_name')->toString(), 'contact_email' => $request->string('contact_email')->toString(),
            'contact_phone' => $request->filled('contact_phone') ? $request->string('contact_phone')->toString() : null, 'proof' => $request->string('proof')->toString(),
        ]);

        return to_route('profiles.show', $profile, 303)->with('status', 'claim');
    }

    public function changeForm(ProfileDirectory $profiles, string $profile): View
    {
        $row = $profiles->find($profile);
        abort_if($row === null, 404);

        return view('public.profile-change', ['profile' => $row]);
    }

    public function change(Request $request, ProfileDirectory $profiles, string $profile): RedirectResponse
    {
        $request->validate([
            'kind' => ['required', 'in:removal,correction'], 'contact_email' => ['nullable', 'email:rfc', 'max:160'],
            'message' => ['nullable', 'string', 'max:2000'], 'website' => ['nullable', 'max:0'],
        ]);
        $kind = $request->string('kind')->toString();
        $profiles->requestChange(
            $profile, $kind, $request->filled('contact_email') ? $request->string('contact_email')->toString() : null,
            $request->filled('message') ? $request->string('message')->toString() : null,
        );

        return to_route('schools.directory', status: 303)->with('status', $kind);
    }
}
