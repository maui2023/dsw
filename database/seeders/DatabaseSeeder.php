<?php

namespace Database\Seeders;

use App\Models\Block;
use App\Models\CommitteeAssignment;
use App\Models\CommitteeRole;
use App\Models\MaintenanceTicket;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\Rkat;
use App\Models\TicketUpdate;
use App\Models\Unit;
use App\Models\User;
use App\Services\ResidentExcelImporter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Default RKAT: Desa Setia Wira
        $rkat = Rkat::firstOrCreate(
            ['slug' => 'desa-setia-wira'],
            [
                'name' => 'Desa Setia Wira',
                'address' => 'Kompleks Perumahan RKAT Desa Setia Wira',
                'description' => 'Sistem pengurusan penghuni, AJK, undian dan laporan kerosakan RKAT Desa Setia Wira.',
                'is_active' => true,
            ]
        );

        // 2. Blocks A-J (Blok J populated, Blok A-I empty)
        $blocks = [];
        foreach (range('A', 'J') as $code) {
            $blocks[$code] = Block::firstOrCreate(
                ['rkat_id' => $rkat->id, 'code' => $code],
                [
                    'name' => "Blok {$code}",
                    'total_floors' => $code === 'J' ? 16 : 0,
                    'doors_per_floor' => $code === 'J' ? 6 : 0,
                    'is_active' => true,
                ]
            );
        }

        // 3. Superadmin, Admin, & Pengurus Blok J
        $superadmin = User::firstOrCreate(
            ['email' => 'superadmin@dsw.test'],
            [
                'rkat_id' => $rkat->id,
                'role' => 'superadmin',
                'name' => 'Superadmin RKAT',
                'phone_e164' => '601111458944',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        $admin = User::firstOrCreate(
            ['email' => 'admin@dsw.test'],
            [
                'rkat_id' => $rkat->id,
                'role' => 'admin',
                'name' => 'Admin Desa Setia Wira',
                'phone_e164' => '60182405894',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );

        $managerJ = User::firstOrCreate(
            ['email' => 'pengurus.j@dsw.test'],
            [
                'rkat_id' => $rkat->id,
                'role' => 'manager',
                'name' => 'Pengurus Blok J',
                'phone_e164' => '601125287869',
                'password' => Hash::make('password'),
                'is_active' => true,
            ]
        );
        $managerJ->managedBlocks()->syncWithoutDetaching([$blocks['J']->id]);

        // 4. Import Blok J from Penghuni Blok J.xlsx if available
        $excelPath = base_path('Penghuni Blok J.xlsx');
        if (file_exists($excelPath) && $blocks['J']->units()->count() === 0) {
            app(ResidentExcelImporter::class)->importForBlock($blocks['J'], $excelPath);
        }

        // 5. Default Committee Roles for Blok J
        $roleNames = [
            'Ketua Blok' => 1,
            'Penolong Ketua Blok' => 2,
            'Setiausaha' => 3,
            'Bendahari Kutipan' => 4,
            'AJK Kebajikan & Keselamatan' => 5,
        ];

        $roles = [];
        foreach ($roleNames as $roleName => $order) {
            $roles[$roleName] = CommitteeRole::firstOrCreate(
                ['rkat_id' => $rkat->id, 'block_id' => $blocks['J']->id, 'name' => $roleName],
                ['sort_order' => $order]
            );
        }

        // Assign sample AJK from Blok J residents if units exist
        $unitJ11 = Unit::where('block_id', $blocks['J']->id)->where('unit_code', 'J-1-1')->first();
        $unitJ106 = Unit::where('block_id', $blocks['J']->id)->where('unit_code', 'J-10-6')->first();

        if ($unitJ11?->currentOccupancy?->user) {
            CommitteeAssignment::firstOrCreate(
                [
                    'block_id' => $blocks['J']->id,
                    'committee_role_id' => $roles['Ketua Blok']->id,
                    'user_id' => $unitJ11->currentOccupancy->user->id,
                ],
                ['started_at' => now()->startOfYear(), 'is_active' => true]
            );
        }

        if ($unitJ106?->currentOccupancy?->user) {
            CommitteeAssignment::firstOrCreate(
                [
                    'block_id' => $blocks['J']->id,
                    'committee_role_id' => $roles['Bendahari Kutipan']->id,
                    'user_id' => $unitJ106->currentOccupancy->user->id,
                ],
                ['started_at' => now()->startOfYear(), 'is_active' => true]
            );
        }

        // 6. Sample Poll for Blok J
        if (Poll::where('block_id', $blocks['J']->id)->count() === 0) {
            $poll = Poll::create([
                'rkat_id' => $rkat->id,
                'block_id' => $blocks['J']->id,
                'created_by' => $managerJ->id,
                'title' => 'Cadangan Gotong-Royong Perdana Blok J',
                'description' => 'Sila pilih tarikh yang paling sesuai untuk aktiviti gotong-royong pembersihan kawasan Blok J.',
                'scope_type' => 'all_block',
                'allow_multiple' => false,
                'is_anonymous' => false,
                'closes_at' => now()->addDays(14),
                'status' => 'open',
            ]);

            PollOption::create(['poll_id' => $poll->id, 'label' => 'Sabtu (8:00 pagi - 12:00 tengah hari)', 'sort_order' => 1]);
            PollOption::create(['poll_id' => $poll->id, 'label' => 'Ahad (8:00 pagi - 12:00 tengah hari)', 'sort_order' => 2]);
            PollOption::create(['poll_id' => $poll->id, 'label' => 'Tangguh ke bulan hadapan', 'sort_order' => 3]);
        }

        // 7. Sample Maintenance Ticket for Blok J
        if ($unitJ106?->currentOccupancy?->user && MaintenanceTicket::where('block_id', $blocks['J']->id)->count() === 0) {
            $resident = $unitJ106->currentOccupancy->user;
            $ticket = MaintenanceTicket::create([
                'rkat_id' => $rkat->id,
                'block_id' => $blocks['J']->id,
                'unit_id' => $unitJ106->id,
                'user_id' => $resident->id,
                'title' => 'Lampu Koridor Tingkat 10 Rosak',
                'category' => 'Elektrik',
                'location_detail' => 'Koridor hadapan unit J-10-6',
                'severity' => 'medium',
                'description' => 'Lampu koridor berkelip dan padam sejak malam semalam.',
                'status' => 'in_progress',
            ]);

            TicketUpdate::create([
                'maintenance_ticket_id' => $ticket->id,
                'user_id' => $resident->id,
                'status_from' => null,
                'status_to' => 'submitted',
                'notes' => 'Laporan kerosakan dihantar oleh penghuni.',
            ]);

            TicketUpdate::create([
                'maintenance_ticket_id' => $ticket->id,
                'user_id' => $managerJ->id,
                'status_from' => 'submitted',
                'status_to' => 'in_progress',
                'notes' => 'Pengurus Blok J telah menyemak dan menugaskan juruteknik elektrik untuk penggantian mentol LED.',
            ]);
        }
    }
}
