<?php

namespace Database\Seeders;

use App\Models\Block;
use App\Models\CommitteeAssignment;
use App\Models\CommitteeRole;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BlokJAjk2026Seeder extends Seeder
{
    public function run(): void
    {
        $blockJ = Block::where('code', 'J')->first();
        if (! $blockJ) {
            $this->command?->warn('Blok J tidak dijumpai.');
            return;
        }

        // Senarai rasmi Ahli Jawatankuasa Baharu Tahun 2026 Blok J Desa Setia Wira
        $roster = [
            ['unit' => 'J-9-5',  'role' => 'Ketua Blok',               'order' => 1],
            ['unit' => 'J-15-2', 'role' => 'Penolong Ketua Blok',      'order' => 2],
            ['unit' => 'J-13-3', 'role' => 'Setiausaha',               'order' => 3],
            ['unit' => 'J-2-6',  'role' => 'Penolong Setiausaha',      'order' => 4],
            ['unit' => 'J-7-6',  'role' => 'AJK Keselamatan Blok',     'order' => 5],
            ['unit' => 'J-5-1',  'role' => 'Penolong AJK Keselamatan', 'order' => 6],
            ['unit' => 'J-8-5',  'role' => 'Bendahari',                'order' => 7],
            ['unit' => 'J-3-6',  'role' => 'Penolong Bendahari',       'order' => 8],
            ['unit' => 'J-6-6',  'role' => 'AJK Harta Benda',          'order' => 9],
            ['unit' => 'J-13-6', 'role' => 'Penolong AJK Harta Benda', 'order' => 10],
            ['unit' => 'J-7-5',  'role' => 'AJK Kebersihan',           'order' => 11],
            ['unit' => 'J-12-1', 'role' => 'Penolong AJK Kebersihan',  'order' => 12],
            ['unit' => 'J-1-3',  'role' => 'AJK Agama',                'order' => 13],
        ];

        DB::transaction(function () use ($blockJ, $roster) {
            // 1. Nyahaktifkan lantikan sampel lama Blok J supaya hanya AJK 2026 berkuasa
            CommitteeAssignment::where('block_id', $blockJ->id)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'ended_at' => '2026-01-01',
                    'change_reason' => 'Digantikan dengan senarai rasmi AJK Blok J 2026',
                ]);

            foreach ($roster as $item) {
                $role = CommitteeRole::firstOrCreate(
                    [
                        'rkat_id' => $blockJ->rkat_id,
                        'block_id' => $blockJ->id,
                        'name' => $item['role'],
                    ],
                    [
                        'sort_order' => $item['order'],
                    ]
                );
                $role->update(['sort_order' => $item['order']]);

                $unit = Unit::where('block_id', $blockJ->id)
                    ->where('unit_code', $item['unit'])
                    ->with('currentOccupancy.user')
                    ->first();

                $resident = $unit?->currentOccupancy?->user;
                if (! $resident) {
                    $this->command?->warn("Penghuni unit {$item['unit']} tidak dijumpai untuk jawatan {$item['role']}.");
                    continue;
                }

                CommitteeAssignment::create([
                    'block_id' => $blockJ->id,
                    'committee_role_id' => $role->id,
                    'user_id' => $resident->id,
                    'started_at' => '2026-01-01',
                    'is_active' => true,
                    'change_reason' => 'Lantikan rasmi AJK Blok J Tahun 2026',
                ]);
            }
        });
    }
}
