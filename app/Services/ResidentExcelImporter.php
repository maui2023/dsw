<?php

namespace App\Services;

use App\Models\Block;
use App\Models\Unit;
use App\Models\UnitOccupancy;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class ResidentExcelImporter
{
    /**
     * Import residents from an Excel (.xlsx/.csv) file into a specific block.
     *
     * @return array{total: int, occupied: int, vacant: int, skipped: int}
     */
    public function importForBlock(Block $block, string $filePath): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, false);

        $stats = [
            'total' => 0,
            'occupied' => 0,
            'vacant' => 0,
            'skipped' => 0,
        ];

        $maxFloor = $block->total_floors;
        $maxDoor = $block->doors_per_floor;

        DB::transaction(function () use ($rows, $block, &$stats, &$maxFloor, &$maxDoor) {
            foreach ($rows as $row) {
                $rawUnit = isset($row[1]) ? strtoupper(trim((string) $row[1])) : '';
                if (! preg_match('/^([A-Z]+)-(\d+)-(\d+)$/', $rawUnit, $matches)) {
                    continue;
                }

                $floor = (int) $matches[2];
                $door = (int) $matches[3];
                $unitCode = "{$block->code}-{$floor}-{$door}";

                $maxFloor = max($maxFloor, $floor);
                $maxDoor = max($maxDoor, $door);

                $militaryIc = isset($row[2]) ? trim((string) $row[2]) : null;
                $rankGrade = isset($row[3]) ? trim((string) $row[3]) : null;
                $name = isset($row[4]) ? trim((string) $row[4]) : '';
                $rawPhone = isset($row[5]) ? trim((string) $row[5]) : null;

                $isVacant = $name === '' || strtoupper($name) === 'RUMAH KOSONG';
                $phoneE164 = $isVacant ? null : PhoneNormalizer::toE164($rawPhone);

                $unit = Unit::updateOrCreate(
                    [
                        'block_id' => $block->id,
                        'unit_code' => $unitCode,
                    ],
                    [
                        'floor' => $floor,
                        'door' => $door,
                        'status' => $isVacant ? 'vacant' : 'occupied',
                    ]
                );

                // Archive previous current occupancy if unit becomes vacant or resident changed
                $currentOccupancy = UnitOccupancy::where('unit_id', $unit->id)
                    ->where('is_current', true)
                    ->with('user')
                    ->first();

                if ($isVacant) {
                    if ($currentOccupancy) {
                        $currentOccupancy->update([
                            'is_current' => false,
                            'moved_out_at' => now(),
                        ]);
                    }
                    $stats['vacant']++;
                    $stats['total']++;
                    continue;
                }

                if ($currentOccupancy && $currentOccupancy->user) {
                    $currentOccupancy->user->update([
                        'name' => $name,
                        'military_ic_no' => $militaryIc ?: null,
                        'rank_grade' => $rankGrade ?: null,
                        'phone_e164' => $phoneE164,
                        'is_active' => true,
                    ]);
                } else {
                    $user = User::create([
                        'rkat_id' => $block->rkat_id,
                        'role' => 'member',
                        'name' => $name,
                        'military_ic_no' => $militaryIc ?: null,
                        'rank_grade' => $rankGrade ?: null,
                        'phone_e164' => $phoneE164,
                        'is_active' => true,
                    ]);

                    UnitOccupancy::create([
                        'unit_id' => $unit->id,
                        'user_id' => $user->id,
                        'moved_in_at' => now(),
                        'is_current' => true,
                        'notes' => 'Diimport daripada Excel',
                    ]);
                }

                $stats['occupied']++;
                $stats['total']++;
            }

            $block->update([
                'total_floors' => $maxFloor,
                'doors_per_floor' => $maxDoor,
            ]);
        });

        return $stats;
    }
}
