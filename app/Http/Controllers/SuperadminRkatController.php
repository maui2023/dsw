<?php

namespace App\Http\Controllers;

use App\Models\Block;
use App\Models\Rkat;
use App\Models\User;
use App\Services\PhoneNormalizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SuperadminRkatController extends Controller
{
    public function index(): View
    {
        $rkats = Rkat::withCount(['blocks', 'users'])
            ->orderBy('id')
            ->get();

        return view('superadmin.rkats', compact('rkats'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'block_range' => ['required', 'in:A-J,A-E,none'],
            'admin_name' => ['nullable', 'string', 'max:150'],
            'admin_email' => ['nullable', 'email', 'unique:users,email'],
            'admin_phone' => ['nullable', 'string', 'max:32'],
            'admin_password' => ['nullable', 'string', 'min:6'],
        ]);

        $slug = Str::slug($validated['name']);
        if (Rkat::where('slug', $slug)->exists()) {
            $slug .= '-' . Str::lower(Str::random(4));
        }

        DB::transaction(function () use ($validated, $slug) {
            $rkat = Rkat::create([
                'name' => $validated['name'],
                'slug' => $slug,
                'address' => $validated['address'] ?? null,
                'description' => $validated['description'] ?? null,
                'is_active' => true,
            ]);

            if ($validated['block_range'] !== 'none') {
                $end = $validated['block_range'] === 'A-J' ? 'J' : 'E';
                foreach (range('A', $end) as $code) {
                    Block::create([
                        'rkat_id' => $rkat->id,
                        'code' => $code,
                        'name' => "Blok {$code}",
                        'total_floors' => 0,
                        'doors_per_floor' => 0,
                        'is_active' => true,
                    ]);
                }
            }

            if (! empty($validated['admin_email']) && ! empty($validated['admin_password'])) {
                User::create([
                    'rkat_id' => $rkat->id,
                    'role' => 'admin',
                    'name' => $validated['admin_name'] ?: "Admin {$rkat->name}",
                    'email' => $validated['admin_email'],
                    'phone_e164' => PhoneNormalizer::toE164($validated['admin_phone'] ?? null),
                    'password' => Hash::make($validated['admin_password']),
                    'is_active' => true,
                ]);
            }
        });

        return back()->with('success', "RKAT '{$validated['name']}' berjaya ditambah ke dalam sistem.");
    }

    public function toggle(Rkat $rkat): RedirectResponse
    {
        $rkat->update(['is_active' => ! $rkat->is_active]);

        return back()->with('success', "Status RKAT '{$rkat->name}' dikemas kini.");
    }
}
