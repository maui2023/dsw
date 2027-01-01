<?php

namespace Tests\Feature;

use App\Models\Block;
use App\Models\FamilyMember;
use App\Models\MaintenanceTicket;
use App\Models\Poll;
use App\Models\Rkat;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RkatMvpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_desa_setia_wira_and_blocks_a_to_j_are_seeded_with_blok_j_focus(): void
    {
        $rkat = Rkat::where('slug', 'desa-setia-wira')->first();
        $this->assertNotNull($rkat);
        $this->assertSame('Desa Setia Wira', $rkat->name);

        $blocks = Block::where('rkat_id', $rkat->id)->orderBy('code')->pluck('code')->all();
        $this->assertSame(range('A', 'J'), $blocks);

        $blockJ = Block::where('rkat_id', $rkat->id)->where('code', 'J')->first();
        $this->assertSame(96, $blockJ->units()->count());
        $this->assertSame(83, $blockJ->units()->where('status', 'occupied')->count());
        $this->assertSame(13, $blockJ->units()->where('status', 'vacant')->count());

        foreach (range('A', 'I') as $emptyCode) {
            $blk = Block::where('rkat_id', $rkat->id)->where('code', $emptyCode)->first();
            $this->assertSame(0, $blk->units()->count());
        }
    }

    public function test_resident_can_login_with_unit_number_and_demo_otp(): void
    {
        $rkat = Rkat::where('slug', 'desa-setia-wira')->first();

        $res = $this->post(route('login.otp.request'), [
            'rkat_id' => $rkat->id,
            'unit_code' => 'j-10-6',
        ]);

        $res->assertRedirect(route('login.verify'));
        $demoCode = session('otp_demo_code');
        $this->assertNotNull($demoCode);
        $this->assertSame(6, strlen($demoCode));

        $verifyRes = $this->post(route('login.otp.verify'), [
            'code' => $demoCode,
        ]);

        $verifyRes->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        // Resident without selfie photo is redirected to profile for 6-month renewal
        $this->get(route('dashboard'))->assertRedirect(route('profile.show'));

        // Once selfie photo is fresh, resident can access dashboard
        auth()->user()->update([
            'avatar_path' => 'avatars/test.jpg',
            'avatar_updated_at' => now(),
        ]);

        $dash = $this->get(route('dashboard'));
        $dash->assertOk();
        $dash->assertSee('Desa Setia Wira');
        $dash->assertSee('J-10-6');
        $dash->assertSee('manifest.webmanifest');
    }

    public function test_vacant_unit_cannot_request_otp(): void
    {
        $rkat = Rkat::where('slug', 'desa-setia-wira')->first();

        $res = $this->post(route('login.otp.request'), [
            'rkat_id' => $rkat->id,
            'unit_code' => 'J-3-4',
        ]);

        $res->assertSessionHasErrors('unit_code');
        $this->assertGuest();
    }

    public function test_superadmin_can_add_new_rkat(): void
    {
        $superadmin = User::where('email', 'superadmin@dsw.test')->first();
        $this->actingAs($superadmin);

        $res = $this->post(route('superadmin.rkats.store'), [
            'name' => 'RKAT Kem Perdana',
            'address' => 'Sungai Besi',
            'block_range' => 'A-E',
            'admin_name' => 'Admin Perdana',
            'admin_email' => 'admin.perdana@dsw.test',
            'admin_phone' => '0123456789',
            'admin_password' => 'secret123',
        ]);

        $res->assertSessionHasNoErrors();
        $newRkat = Rkat::where('name', 'RKAT Kem Perdana')->first();
        $this->assertNotNull($newRkat);
        $this->assertSame(5, $newRkat->blocks()->count());
        $this->assertDatabaseHas('users', [
            'email' => 'admin.perdana@dsw.test',
            'role' => 'admin',
            'rkat_id' => $newRkat->id,
        ]);
    }

    public function test_manager_of_blok_j_cannot_access_blok_a(): void
    {
        $managerJ = User::where('email', 'pengurus.j@dsw.test')->first();
        $blockA = Block::where('code', 'A')->first();
        $blockJ = Block::where('code', 'J')->first();

        $this->actingAs($managerJ);
        $this->get(route('blocks.show', $blockJ))->assertOk();
        $this->get(route('blocks.show', $blockA))->assertForbidden();
    }

    public function test_resident_can_submit_maintenance_ticket_and_vote_in_poll(): void
    {
        $unit = Unit::where('unit_code', 'J-10-6')->first();
        $resident = $unit->currentOccupancy->user;
        $this->actingAs($resident);

        $ticketRes = $this->post(route('tickets.store'), [
            'title' => 'Pintu bilik air rosak',
            'category' => 'Struktur & Pintu',
            'severity' => 'medium',
            'description' => 'Engsel pintu tercabut.',
        ]);

        $ticket = MaintenanceTicket::where('title', 'Pintu bilik air rosak')->first();
        $this->assertNotNull($ticket);
        $ticketRes->assertRedirect(route('tickets.show', $ticket));

        $poll = Poll::first();
        $option = $poll->options()->first();

        $voteRes = $this->post(route('polls.vote', $poll), [
            'option_ids' => [$option->id],
        ]);

        $voteRes->assertSessionHasNoErrors();
        $this->assertDatabaseHas('poll_votes', [
            'poll_id' => $poll->id,
            'poll_option_id' => $option->id,
            'user_id' => $resident->id,
        ]);
    }

    public function test_pwa_files_exist_in_public(): void
    {
        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertFileExists(public_path('icons/icon-192.png'));
        $this->assertFileExists(public_path('icons/icon-512.png'));
    }

    public function test_superadmin_has_analytics_dashboard_and_cannot_create_polls_tickets_or_family(): void
    {
        $superadmin = User::where('email', 'superadmin@dsw.test')->first();
        $this->actingAs($superadmin);

        // Analytics dashboard with donut & bar charts
        $dash = $this->get(route('dashboard'));
        $dash->assertOk();
        $dash->assertSee('Carta Donut: Status Penghunian Unit');
        $dash->assertSee('Carta Donut: Status Laporan Kerosakan');
        $dash->assertSee('Graf Bar: Penghunian Mengikut Blok');

        // Profile page has no family section
        $profile = $this->get(route('profile.show'));
        $profile->assertOk();
        $profile->assertDontSee('Senarai Ahli Keluarga');

        // Cannot create poll
        $this->post(route('polls.store'), [
            'title' => 'Undian Tidak Sah',
            'scope_type' => 'all_rkat',
            'options' => ['Ya', 'Tidak'],
        ])->assertForbidden();

        // Cannot create maintenance ticket
        $this->post(route('tickets.store'), [
            'title' => 'Laporan Tidak Sah',
            'category' => 'Am',
            'severity' => 'low',
            'description' => 'Ujian',
        ])->assertForbidden();

        // Cannot add family member
        $this->post(route('profile.family.store'), [
            'name' => 'Ahli Tidak Sah',
            'relationship' => 'Anak',
        ])->assertForbidden();
    }

    public function test_admin_is_strictly_scoped_to_own_rkat_and_can_manage_block_managers(): void
    {
        $otherRkat = Rkat::create([
            'name' => 'RKAT Luar',
            'slug' => 'rkat-luar',
            'is_active' => true,
        ]);
        $otherBlock = Block::create([
            'rkat_id' => $otherRkat->id,
            'code' => 'A',
            'name' => 'Blok A',
            'is_active' => true,
        ]);

        $adminDsw = User::where('email', 'admin@dsw.test')->first();
        $this->actingAs($adminDsw);

        // Cannot access another RKAT via query param or direct block URL
        $this->get(route('blocks.index', ['rkat_id' => $otherRkat->id]))->assertForbidden();
        $this->get(route('blocks.show', $otherBlock))->assertForbidden();

        // Can switch between Admin mode and Resident mode
        $this->post(route('mode.switch'), ['mode' => 'manage'])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertSee('Papan Pemuka Admin');
        $this->post(route('mode.switch'), ['mode' => 'resident'])->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertDontSee('Papan Pemuka Admin');

        // Can assign a resident from same RKAT as manager of Blok A, then remove them
        $blockA = Block::where('rkat_id', $adminDsw->rkat_id)->where('code', 'A')->first();
        $resident = Unit::where('unit_code', 'J-1-1')->first()->currentOccupancy->user;

        $this->post(route('blocks.managers.assign', $blockA), [
            'user_id' => $resident->id,
        ])->assertSessionHasNoErrors();

        $resident->refresh();
        $this->assertSame('manager', $resident->role);
        $this->assertTrue($resident->canManageBlock($blockA->id));

        // Cannot assign manager to another RKAT block
        $this->post(route('blocks.managers.assign', $otherBlock), [
            'user_id' => $resident->id,
        ])->assertForbidden();

        // Removing manager who is also a resident reverts role to member
        $this->delete(route('blocks.managers.remove', [$blockA, $resident]))->assertSessionHasNoErrors();
        $resident->refresh();
        $this->assertSame('member', $resident->role);
    }

    public function test_manager_cannot_manage_other_managers_or_create_all_rkat_polls(): void
    {
        $managerJ = User::where('email', 'pengurus.j@dsw.test')->first();
        $blockJ = Block::where('rkat_id', $managerJ->rkat_id)->where('code', 'J')->first();
        $resident = Unit::where('unit_code', 'J-1-2')->first()->currentOccupancy->user;

        $this->actingAs($managerJ);

        // Manager cannot assign or create managers
        $this->post(route('blocks.managers.assign', $blockJ), [
            'user_id' => $resident->id,
        ])->assertForbidden();

        // Manager cannot create all_rkat poll
        $this->post(route('polls.store'), [
            'title' => 'Undian Global Tidak Sah',
            'scope_type' => 'all_rkat',
            'options' => ['Ya', 'Tidak'],
        ])->assertForbidden();
    }

    public function test_resident_blocked_from_dashboard_when_selfie_or_family_photo_expired(): void
    {
        $resident = Unit::where('unit_code', 'J-1-1')->first()->currentOccupancy->user;
        $this->actingAs($resident);

        // No photo yet -> blocked
        $this->get(route('dashboard'))->assertRedirect(route('profile.show'));

        // Expired photo (> 6 months ago) -> blocked
        $resident->update([
            'avatar_path' => 'avatars/old.jpg',
            'avatar_updated_at' => now()->subMonths(7),
        ]);
        $this->get(route('dashboard'))->assertRedirect(route('profile.show'));

        // Fresh own photo, but family member missing photo -> blocked
        $resident->update(['avatar_updated_at' => now()]);
        $family = FamilyMember::create([
            'user_id' => $resident->id,
            'name' => 'Ahli Keluarga',
            'relationship' => 'Pasangan',
        ]);
        $this->get(route('dashboard'))->assertRedirect(route('profile.show'));

        // Fresh own photo + fresh family photo -> allowed!
        $family->update([
            'photo_path' => 'family/fresh.jpg',
            'photo_updated_at' => now(),
        ]);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_ticket_media_validation_allows_max_5_photos_and_60s_video(): void
    {
        Storage::fake('public');
        $resident = Unit::where('unit_code', 'J-10-6')->first()->currentOccupancy->user;
        $this->actingAs($resident);

        // Reject 6 photos
        $sixPhotos = array_map(
            fn ($i) => UploadedFile::fake()->image("img{$i}.jpg"),
            range(1, 6)
        );
        $this->post(route('tickets.store'), [
            'title' => 'Terlalu banyak gambar',
            'category' => 'Am',
            'severity' => 'low',
            'description' => 'Ujian',
            'photos' => $sixPhotos,
        ])->assertSessionHasErrors('photos');

        // Reject video > 60 seconds
        $this->post(route('tickets.store'), [
            'title' => 'Video terlalu panjang',
            'category' => 'Am',
            'severity' => 'low',
            'description' => 'Ujian',
            'video' => UploadedFile::fake()->create('clip.mp4', 1000, 'video/mp4'),
            'video_duration' => 75,
        ])->assertSessionHasErrors('video_duration');

        // Accept 5 photos + 1 valid <= 60s video
        $fivePhotos = array_map(
            fn ($i) => UploadedFile::fake()->image("ok{$i}.jpg"),
            range(1, 5)
        );
        $res = $this->post(route('tickets.store'), [
            'title' => 'Laporan Lengkap Media',
            'category' => 'Paip & Air',
            'severity' => 'high',
            'description' => 'Ada 5 gambar dan 1 video.',
            'photos' => $fivePhotos,
            'video' => UploadedFile::fake()->create('ok.mp4', 1000, 'video/mp4'),
            'video_duration' => 45,
        ]);

        $ticket = MaintenanceTicket::where('title', 'Laporan Lengkap Media')->first();
        $this->assertNotNull($ticket);
        $res->assertRedirect(route('tickets.show', $ticket));
        $this->assertSame(5, $ticket->attachments()->where('file_type', 'image')->count());
        $this->assertSame(1, $ticket->attachments()->where('file_type', 'video')->count());
    }
}
