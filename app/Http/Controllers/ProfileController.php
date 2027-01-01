<?php

namespace App\Http\Controllers;

use App\Models\FamilyMember;
use App\Services\PhoneNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $unit = $user->currentOccupancy?->unit;
        $block = $unit?->block;
        $familyMembers = $user->familyMembers()->latest()->get();
        $committees = $user->committeeAssignments()->with(['role', 'block'])->get();

        return view('profile.show', compact('user', 'unit', 'block', 'familyMembers', 'committees'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:32'],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ]);

        $data = [
            'name' => $validated['name'],
        ];

        if (! empty($validated['phone'])) {
            $normalized = PhoneNormalizer::toE164($validated['phone']);
            if ($normalized) {
                $data['phone_e164'] = $normalized;
            }
        }

        if ($request->hasFile('avatar')) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($data);

        return back()->with('success', 'Profil berjaya dikemas kini.');
    }

    public function storeFamily(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->isSuperadmin(), 403, 'Profil Superadmin tidak mempunyai profil keluarga.');
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'relationship' => ['required', 'string', 'max:50'],
            'age' => ['nullable', 'integer', 'min:0', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        FamilyMember::create([
            'user_id' => $user->id,
            'unit_id' => $user->currentOccupancy?->unit_id,
            'name' => $validated['name'],
            'relationship' => $validated['relationship'],
            'age' => $validated['age'] ?? null,
            'phone_e164' => PhoneNormalizer::toE164($validated['phone'] ?? null),
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Ahli keluarga berjaya ditambah.');
    }

    public function destroyFamily(Request $request, FamilyMember $familyMember): RedirectResponse
    {
        abort_if($request->user()->isSuperadmin(), 403);
        abort_unless($familyMember->user_id === $request->user()->id, 403);
        $familyMember->delete();

        return back()->with('success', 'Ahli keluarga berjaya dipadam.');
    }
}
