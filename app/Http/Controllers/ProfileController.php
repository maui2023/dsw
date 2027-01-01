<?php

namespace App\Http\Controllers;

use App\Models\FamilyMember;
use App\Services\MediaStorageHelper;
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
            'avatar' => ['nullable', 'image', 'max:4096'],
            'avatar_data' => ['nullable', 'string'],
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

        $newAvatarPath = null;
        if ($request->hasFile('avatar')) {
            $newAvatarPath = $request->file('avatar')->store('avatars', 'public');
        } elseif (! empty($validated['avatar_data'])) {
            $newAvatarPath = MediaStorageHelper::storeBase64Image($validated['avatar_data'], 'avatars');
        }

        if ($newAvatarPath) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $data['avatar_path'] = $newAvatarPath;
            $data['avatar_updated_at'] = now();
        }

        $user->update($data);

        return back()->with('success', $newAvatarPath
            ? 'Profil dan gambar selfie berjaya dikemas kini (sah untuk 6 bulan).'
            : 'Profil berjaya dikemas kini.');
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
            'photo' => ['nullable', 'image', 'max:4096'],
            'photo_data' => ['nullable', 'string'],
        ]);

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('family', 'public');
        } elseif (! empty($validated['photo_data'])) {
            $photoPath = MediaStorageHelper::storeBase64Image($validated['photo_data'], 'family');
        }

        FamilyMember::create([
            'user_id' => $user->id,
            'unit_id' => $user->currentOccupancy?->unit_id,
            'name' => $validated['name'],
            'relationship' => $validated['relationship'],
            'age' => $validated['age'] ?? null,
            'phone_e164' => PhoneNormalizer::toE164($validated['phone'] ?? null),
            'notes' => $validated['notes'] ?? null,
            'photo_path' => $photoPath,
            'photo_updated_at' => $photoPath ? now() : null,
        ]);

        return back()->with('success', 'Ahli keluarga berjaya ditambah.');
    }

    public function updateFamilyPhoto(Request $request, FamilyMember $familyMember): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->isSuperadmin(), 403);
        abort_unless((int) $familyMember->user_id === (int) $user->id, 403);

        $validated = $request->validate([
            'photo' => ['nullable', 'image', 'max:4096'],
            'photo_data' => ['nullable', 'string'],
        ]);

        $newPhotoPath = null;
        if ($request->hasFile('photo')) {
            $newPhotoPath = $request->file('photo')->store('family', 'public');
        } elseif (! empty($validated['photo_data'])) {
            $newPhotoPath = MediaStorageHelper::storeBase64Image($validated['photo_data'], 'family');
        }

        if (! $newPhotoPath) {
            return back()->withErrors(['photo' => 'Sila pilih atau ambil gambar selfie ahli keluarga.']);
        }

        if ($familyMember->photo_path) {
            Storage::disk('public')->delete($familyMember->photo_path);
        }

        $familyMember->update([
            'photo_path' => $newPhotoPath,
            'photo_updated_at' => now(),
        ]);

        return back()->with('success', "Gambar selfie {$familyMember->name} berjaya diperbaharui (sah 6 bulan).");
    }

    public function destroyFamily(Request $request, FamilyMember $familyMember): RedirectResponse
    {
        abort_if($request->user()->isSuperadmin(), 403);
        abort_unless((int) $familyMember->user_id === (int) $request->user()->id, 403);

        if ($familyMember->photo_path) {
            Storage::disk('public')->delete($familyMember->photo_path);
        }

        $familyMember->delete();

        return back()->with('success', 'Ahli keluarga berjaya dipadam.');
    }
}
