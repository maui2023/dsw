<?php

namespace Database\Seeders;

use App\Models\AjkElection;
use App\Models\AjkElectionCandidate;
use App\Models\AjkElectionPosition;
use App\Models\Block;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BlokJAjkElection2027Seeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            // 1. Buang semua undian lama
            PollVote::query()->delete();
            PollOption::query()->delete();
            Poll::query()->delete();

            $blockJ = Block::where('code', 'J')->first();
            if (! $blockJ) {
                $this->command?->warn('Blok J tidak dijumpai.');
                return;
            }

            $creator = User::where('role', 'admin')->where('rkat_id', $blockJ->rkat_id)->first()
                ?? User::where('role', 'superadmin')->first();

            $election = AjkElection::firstOrCreate(
                [
                    'rkat_id' => $blockJ->rkat_id,
                    'block_id' => $blockJ->id,
                    'year' => 2027,
                ],
                [
                    'title' => 'UNDIAN PEMILIHAN AHLI JAWATANKUASA (AJK) BAGI TAHUN 2027',
                    'description' => 'Undian khas untuk penghuni Blok J sahaja. Sila pilih seorang calon bagi setiap jawatan mengikut turutan. Nama calon yang telah dipilih tidak akan dipaparkan semula untuk jawatan seterusnya.',
                    'status' => 'open',
                    'created_by' => $creator?->id,
                ]
            );

            $positions = [
                'KETUA BLOK',
                'PENOLONG KETUA BLOK',
                'SETIAUSAHA',
                'PENOLONG SETIAUSAHA',
                'BENDAHARI',
                'PENOLONG BENDAHARI',
                'AJK KESELAMATAN',
                'PENOLONG AJK KESELAMATAN',
                'AJK HARTA BENDA',
                'PENOLONG AJK HARTA BENDA',
                'AJK SENGGARAAN',
                'PENOLONG AJK SENGGARAAN',
            ];

            if ($election->positions()->count() === 0) {
                foreach ($positions as $idx => $name) {
                    AjkElectionPosition::create([
                        'ajk_election_id' => $election->id,
                        'name' => $name,
                        'sort_order' => $idx + 1,
                    ]);
                }
            }

            $candidateIcs = [
                '1160035',
                '1169947',
                '1173859',
                '1181581',
                '1189924',
                '1193265',
                '1199955',
                '1193853',
                '1202894',
                '1203385',
                '1209600',
                '734819',
            ];

            if ($election->candidates()->count() === 0) {
                $order = 1;
                foreach ($candidateIcs as $ic) {
                    $user = User::where('military_ic_no', $ic)->first();
                    if ($user) {
                        AjkElectionCandidate::firstOrCreate(
                            [
                                'ajk_election_id' => $election->id,
                                'user_id' => $user->id,
                            ],
                            [
                                'sort_order' => $order++,
                            ]
                        );
                    }
                }
            }
        });
    }
}
