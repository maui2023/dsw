<?php

namespace App\Http\Controllers;

use App\Models\FamilyMember;
use App\Models\User;
use App\Services\GeminiPhotoVerifier;
use App\Services\MediaStorageHelper;
use App\Services\PhoneNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $user->loadMissing(['rkat', 'currentOccupancy.unit.block.rkat']);
        $unit = $user->currentOccupancy?->unit;
        $block = $unit?->block;
        $familyMembers = $user->familyMembers()->with(['unit', 'user.currentOccupancy.unit'])->latest()->get();
        $committees = $user->committeeAssignments()->with(['role', 'block'])->get();
        $canEditIdentity = $user->canEditIdentityOf($user);

        $ownPhotoExpired = $user->ownPhotoExpired();
        $familyExpiredCount = $user->familyPhotosExpiredCount();
        $isStaffSwitcher = in_array($user->role, ['admin', 'manager'], true);
        $activeMode = $isStaffSwitcher ? session('view_mode', 'manage') : 'resident';
        $residentContext = $isStaffSwitcher ? $user->residentContext() : null;

        $returnStaffAccount = null;
        if (! $isStaffSwitcher && session('staff_switch_user_id') && $user->phone_e164) {
            $returnStaffAccount = User::with('rkat')
                ->where('id', session('staff_switch_user_id'))
                ->whereIn('role', ['admin', 'manager'])
                ->where('is_active', true)
                ->where('phone_e164', $user->phone_e164)
                ->first();
        }

        return view('profile.show', compact(
            'user',
            'unit',
            'block',
            'familyMembers',
            'committees',
            'canEditIdentity',
            'ownPhotoExpired',
            'familyExpiredCount',
            'isStaffSwitcher',
            'activeMode',
            'residentContext',
            'returnStaffAccount'
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $wasOwnExpired = $user->ownPhotoExpired();
        $wasLocked = $user->needsPhotoRenewal();
        $canEditIdentity = ! $wasOwnExpired && $user->canEditIdentityOf($user);
        $currentOccupancy = $user->currentOccupancy;
        $canEditDates = ! $wasOwnExpired && $currentOccupancy !== null;

        $rules = [
            'avatar' => ['nullable', 'image', 'max:4096'],
            'avatar_data' => ['nullable', 'string'],
        ];
        if ($wasOwnExpired) {
            $rules['pdpa_consent'] = ['accepted'];
        }
        if ($canEditIdentity) {
            $rules['name'] = ['required', 'string', 'max:150'];
            $rules['phone'] = ['nullable', 'string', 'max:32'];
        }
        if ($canEditDates) {
            $rules['tmr_date'] = ['nullable', 'date', 'after:1950-01-01', 'before_or_equal:' . now()->addYears(10)->toDateString()];
            $rules['tkr_date'] = ['nullable', 'date', 'after:1950-01-01', 'before_or_equal:' . now()->addYears(20)->toDateString()];
            if ($request->filled('tmr_date')) {
                $rules['tkr_date'][] = 'after_or_equal:tmr_date';
            }
        }

        $validated = $request->validate($rules, [
            'pdpa_consent.accepted' => 'Sila tandakan pengesahan bahawa anda memahami dan bersetuju dengan notis PDPA.',
            'tkr_date.after_or_equal' => 'Tarikh Keluar Rumah (TKR) mestilah sama atau selepas Tarikh Masuk Rumah (TMR).',
        ]);

        $data = [];
        if ($canEditIdentity) {
            $data['name'] = $validated['name'];
            if (! empty($validated['phone'])) {
                $normalized = PhoneNormalizer::toE164($validated['phone']);
                if ($normalized) {
                    $data['phone_e164'] = $normalized;
                }
            }
        }

        $newAvatarPath = null;
        $hasUploadedAvatar = $request->hasFile('avatar');
        $hasBase64Avatar = ! $hasUploadedAvatar && ! empty($validated['avatar_data']);

        if ($hasUploadedAvatar || $hasBase64Avatar) {
            $verifier = app(GeminiPhotoVerifier::class);
            $check = $hasUploadedAvatar
                ? $verifier->verifyUploadedFile($request->file('avatar'))
                : $verifier->verifyBase64DataUrl($validated['avatar_data']);

            if (! $check['ok']) {
                return back()->withInput($request->except(['avatar', 'avatar_data']))->withErrors([
                    'avatar' => $check['reason'] ?? 'Gambar profil tidak melepasi semakan. Sila ambil gambar selfie wajah seorang sahaja.',
                ]);
            }

            if ($hasUploadedAvatar) {
                $newAvatarPath = $request->file('avatar')->store('avatars', 'public');
            } else {
                $newAvatarPath = MediaStorageHelper::storeBase64Image($validated['avatar_data'], 'avatars');
            }
        }

        if ($wasOwnExpired && ! $newAvatarPath) {
            return back()->withErrors([
                'avatar' => 'Sila ambil selfie atau pilih gambar profil terlebih dahulu sebelum meneruskan.',
            ]);
        }

        if ($newAvatarPath) {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $data['avatar_path'] = $newAvatarPath;
            $data['avatar_updated_at'] = now();
        }

        if ($request->boolean('pdpa_consent')) {
            $data['pdpa_accepted_at'] = now();
        }

        $datesChanged = false;
        if ($canEditDates && ($request->has('tmr_date') || $request->has('tkr_date'))) {
            $newTmr = $validated['tmr_date'] ?? null;
            $newTkr = $validated['tkr_date'] ?? null;
            $oldTmr = $currentOccupancy->tmr_date?->toDateString();
            $oldTkr = $currentOccupancy->tkr_date?->toDateString();

            if ($newTmr !== $oldTmr || $newTkr !== $oldTkr) {
                $currentOccupancy->update([
                    'tmr_date' => $newTmr,
                    'tkr_date' => $newTkr,
                ]);
                $datesChanged = true;
            }
        }

        if (empty($data) && ! $datesChanged) {
            return back()->with('success', 'Tiada perubahan disimpan. Nama dan no. telefon hanya boleh diubah oleh Setiausaha blok atau Superadmin.');
        }

        if (! empty($data)) {
            $user->update($data);
        }

        if ($wasLocked && ! $user->fresh()->needsPhotoRenewal()) {
            return redirect()->route('dashboard')->with(
                'success',
                'Gambar selfie berjaya disimpan (sah 6 bulan). Anda kini boleh menggunakan sistem.'
            );
        }

        if ($newAvatarPath && $datesChanged) {
            return back()->with('success', 'Profil, gambar selfie, TMR dan TKR berjaya dikemas kini.');
        }
        if ($datesChanged && ! $newAvatarPath) {
            return back()->with('success', 'Tarikh Masuk Rumah (TMR) dan Tarikh Keluar Rumah (TKR) berjaya dikemas kini.');
        }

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
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'ic_number' => ['nullable', 'string', 'max:20'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string', 'max:255'],
            'photo' => ['nullable', 'image', 'max:4096'],
            'photo_data' => ['nullable', 'string'],
        ], [
            'date_of_birth.before_or_equal' => 'Tarikh lahir tidak boleh melebihi hari ini.',
            'date_of_birth.after' => 'Tarikh lahir tidak sah.',
        ]);

        $photoPath = null;
        $hasUploadedPhoto = $request->hasFile('photo');
        $hasBase64Photo = ! $hasUploadedPhoto && ! empty($validated['photo_data']);

        if ($hasUploadedPhoto || $hasBase64Photo) {
            $verifier = app(GeminiPhotoVerifier::class);
            $check = $hasUploadedPhoto
                ? $verifier->verifyUploadedFile($request->file('photo'))
                : $verifier->verifyBase64DataUrl($validated['photo_data']);

            if (! $check['ok']) {
                return back()->withInput($request->except(['photo', 'photo_data']))->withErrors([
                    'photo' => $check['reason'] ?? 'Gambar ahli keluarga tidak melepasi semakan. Sila guna gambar wajah seorang sahaja.',
                ]);
            }

            if ($hasUploadedPhoto) {
                $photoPath = $request->file('photo')->store('family', 'public');
            } else {
                $photoPath = MediaStorageHelper::storeBase64Image($validated['photo_data'], 'family');
            }
        }

        $dateOfBirth = ! empty($validated['date_of_birth'])
            ? Carbon::parse($validated['date_of_birth'])
            : null;

        FamilyMember::create([
            'user_id' => $user->id,
            'unit_id' => $user->currentOccupancy?->unit_id,
            'name' => mb_strtoupper(trim($validated['name']), 'UTF-8'),
            'relationship' => $validated['relationship'],
            'date_of_birth' => $dateOfBirth?->toDateString(),
            'age' => $dateOfBirth?->age,
            'ic_number' => ! empty($validated['ic_number'])
                ? mb_strtoupper(trim($validated['ic_number']), 'UTF-8')
                : null,
            'occupation' => ! empty($validated['occupation'])
                ? mb_strtoupper(trim($validated['occupation']), 'UTF-8')
                : null,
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
        $wasLocked = $user->needsPhotoRenewal();
        abort_if($user->isSuperadmin(), 403);
        abort_unless((int) $familyMember->user_id === (int) $user->id, 403);

        $validated = $request->validate([
            'photo' => ['nullable', 'image', 'max:4096'],
            'photo_data' => ['nullable', 'string'],
        ]);

        $newPhotoPath = null;
        $hasUploadedPhoto = $request->hasFile('photo');
        $hasBase64Photo = ! $hasUploadedPhoto && ! empty($validated['photo_data']);

        if ($hasUploadedPhoto || $hasBase64Photo) {
            $verifier = app(GeminiPhotoVerifier::class);
            $check = $hasUploadedPhoto
                ? $verifier->verifyUploadedFile($request->file('photo'))
                : $verifier->verifyBase64DataUrl($validated['photo_data']);

            if (! $check['ok']) {
                return back()->withErrors([
                    'photo' => $check['reason'] ?? 'Gambar ahli keluarga tidak melepasi semakan. Sila guna gambar wajah seorang sahaja.',
                ]);
            }

            if ($hasUploadedPhoto) {
                $newPhotoPath = $request->file('photo')->store('family', 'public');
            } else {
                $newPhotoPath = MediaStorageHelper::storeBase64Image($validated['photo_data'], 'family');
            }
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

        if ($wasLocked && ! $user->fresh()->needsPhotoRenewal()) {
            return redirect()->route('dashboard')->with(
                'success',
                "Gambar selfie {$familyMember->name} berjaya diperbaharui. Semua gambar kini lengkap dan anda boleh menggunakan sistem."
            );
        }

        return back()->with('success', "Gambar selfie {$familyMember->name} berjaya diperbaharui (sah 6 bulan).");
    }

    public function destroyFamily(Request $request, FamilyMember $familyMember): RedirectResponse
    {
        $familyMember->loadMissing(['unit', 'user.currentOccupancy.unit']);
        abort_unless(
            $request->user()->canDeleteFamilyMember($familyMember),
            403,
            'Hanya Setiausaha bagi blok tersebut sahaja boleh memadam rekod ahli keluarga.'
        );

        if ($familyMember->photo_path) {
            Storage::disk('public')->delete($familyMember->photo_path);
        }

        $familyMember->delete();

        return back()->with('success', 'Ahli keluarga berjaya dipadam.');
    }
}
