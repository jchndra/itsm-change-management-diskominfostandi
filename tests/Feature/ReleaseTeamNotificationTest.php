<?php

use App\Enums\DecisionStatus;
use App\Enums\RfcStatus;
use App\Livewire\Notifications;
use App\Models\ChangeRequest;
use App\Models\ReleaseTask;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use App\Notifications\RfcDispositionNotification;
use App\Notifications\RfcReleaseAssignedNotification;
use App\Notifications\RfcStatusChangedNotification;
use App\Services\RfcChangeManagerReviewService;
use App\Services\RfcCommentService;
use App\Services\RfcDispositionService;
use App\Services\RfcNotifier;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
});

/**
 * @param  array<string, mixed>  $attributes
 */
function releaseTeamNotificationUser(string $role, array $attributes = []): User
{
    $user = User::factory()->create(array_merge(['is_active' => true], $attributes));
    $user->assignRole($role);

    return $user;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function releaseTeamNotificationMember(User $user, array $attributes = []): ReleaseTeamMember
{
    return ReleaseTeamMember::factory()->create(array_merge([
        'user_id' => $user->id,
        'name' => $user->name,
        'is_active' => true,
    ], $attributes));
}

/**
 * @param  array<string, mixed>  $attributes
 */
function releaseTeamNotificationRfc(User $requester, array $attributes = []): ChangeRequest
{
    return ChangeRequest::factory()->create(array_merge([
        'submitted_by_id' => $requester->id,
        'created_by_id' => $requester->id,
        'status' => RfcStatus::APPROVED->value,
    ], $attributes));
}

it('mengirim notifikasi penugasan ke anggota Tim Rilis yang didisposisikan', function () {
    $manager = releaseTeamNotificationUser('Change Manager');
    $requester = releaseTeamNotificationUser('Pemohon');
    $assigned = releaseTeamNotificationUser('Tim Rilis', ['name' => 'Anggota Rilis Aplikasi']);
    $other = releaseTeamNotificationUser('Tim Rilis', ['name' => 'Anggota Rilis Lain']);
    $member = releaseTeamNotificationMember($assigned, [
        'name' => 'Tim Rilis Aplikasi',
        'role_title' => 'Aplikasi',
        'team_group' => 'aplikasi',
    ]);
    releaseTeamNotificationMember($other);
    $rfc = releaseTeamNotificationRfc($requester);

    app(RfcDispositionService::class)->assign(
        $rfc,
        $manager,
        [$member->id],
        'Laksanakan perubahan pada jendela pemeliharaan malam ini.',
    );

    $notification = $assigned->notifications()->sole();

    expect($notification->type)->toBe(RfcReleaseAssignedNotification::class)
        ->and(data_get($notification->data, 'rfc_id'))->toBe($rfc->id)
        ->and(data_get($notification->data, 'rfc_number'))->toBe($rfc->displayIdentifier())
        ->and(data_get($notification->data, 'message'))
        ->toBe("RFC {$rfc->displayIdentifier()} ditugaskan kepada Anda")
        ->and(data_get($notification->data, 'url'))
        ->toBe(route('change-requests.show', ['rfc' => $rfc->id]))
        ->and(data_get($notification->data, 'status'))->toBeNull()
        ->and($requester->notifications()->where('type', RfcDispositionNotification::class)->count())->toBe(1)
        ->and($other->notifications()->count())->toBe(0);
});

it('hanya mengirim satu notifikasi status saat pemohon juga anggota Tim Rilis yang ditugaskan', function () {
    $manager = releaseTeamNotificationUser('Change Manager');
    $requester = releaseTeamNotificationUser('Pemohon');
    $requester->assignRole('Tim Rilis');
    $member = releaseTeamNotificationMember($requester);
    $rfc = releaseTeamNotificationRfc($requester);

    ReleaseTask::factory()->forRfc($rfc)->assignedTo($member)->create([
        'assigned_by_id' => $manager->id,
    ]);

    app(RfcNotifier::class)->statusChanged(
        $rfc->fresh(),
        RfcStatus::REJECTED,
        'Ditolak setelah evaluasi.',
        $manager,
    );

    expect($requester->notifications()->where('type', RfcStatusChangedNotification::class)->count())
        ->toBe(1);
});

it('mengirim notifikasi penugasan saat Change Manager menyetujui dan mendisposisikan sekaligus', function () {
    $manager = releaseTeamNotificationUser('Change Manager');
    $requester = releaseTeamNotificationUser('Pemohon');
    $assigned = releaseTeamNotificationUser('Tim Rilis');
    $member = releaseTeamNotificationMember($assigned);
    $rfc = releaseTeamNotificationRfc($requester, [
        'status' => RfcStatus::TICKET_CREATED->value,
    ]);

    app(RfcChangeManagerReviewService::class)->submit(
        $rfc,
        $manager,
        [
            'risk_level' => 'Sedang',
            'impact_level' => 'Sedang',
            'urgency_level' => 'Normal',
            'classification' => 'Normal Change',
            'analysis_notes' => 'Rencana mitigasi penggantian server cadangan dan pengujian pada staging.',
        ],
        DecisionStatus::APPROVED->value,
        'Disetujui berdasarkan hasil evaluasi teknis.',
        $member->id,
        'Laksanakan perubahan pada jendela pemeliharaan malam ini.',
    );

    expect($assigned->notifications()->where('type', RfcReleaseAssignedNotification::class)->count())->toBe(1);
});

it('menampilkan notifikasi penugasan dan teks khusus Tim Rilis di halaman notifikasi', function () {
    $manager = releaseTeamNotificationUser('Change Manager');
    $requester = releaseTeamNotificationUser('Pemohon');
    $assigned = releaseTeamNotificationUser('Tim Rilis');
    $member = releaseTeamNotificationMember($assigned);
    $rfc = releaseTeamNotificationRfc($requester);

    app(RfcDispositionService::class)->assign(
        $rfc,
        $manager,
        [$member->id],
        'Laksanakan perubahan pada jendela pemeliharaan malam ini.',
    );

    $notification = $assigned->notifications()->sole();

    $this->actingAs($assigned)
        ->get(route('notifications.index'))
        ->assertOk()
        ->assertSee("RFC {$rfc->displayIdentifier()} ditugaskan kepada Anda")
        ->assertSee('Diskusi RFC dan pemberitahuan lain terkait RFC yang ditugaskan kepada Anda.')
        ->assertSee('Komentar dan balasan pada RFC yang ditugaskan kepada Anda.')
        ->assertSee('Perubahan status, pengingat, dan pemberitahuan lain terkait tugas Anda.')
        ->assertDontSee('terkait permintaan perubahan Anda.');

    Livewire::actingAs($assigned)
        ->test(Notifications::class)
        ->call('markAsRead', $notification->id)
        ->assertRedirect(route('change-requests.show', ['rfc' => $rfc->id]));

    expect($notification->fresh()->read_at)->not->toBeNull();
});

it('tidak mengirim notifikasi ke anggota dengan keanggotaan Tim Rilis nonaktif', function () {
    $manager = releaseTeamNotificationUser('Change Manager');
    $requester = releaseTeamNotificationUser('Pemohon');
    $inactiveMemberUser = releaseTeamNotificationUser('Tim Rilis');
    $member = releaseTeamNotificationMember($inactiveMemberUser, ['is_active' => false]);
    $rfc = releaseTeamNotificationRfc($requester);

    ReleaseTask::factory()->forRfc($rfc)->assignedTo($member)->create([
        'assigned_by_id' => $manager->id,
    ]);

    app(RfcNotifier::class)->dispositionAssigned($rfc);
    app(RfcCommentService::class)->add($rfc, $requester, 'Komentar untuk pengujian keanggotaan nonaktif.');

    expect($inactiveMemberUser->notifications()->count())->toBe(0)
        ->and($requester->notifications()->where('type', RfcDispositionNotification::class)->count())->toBe(1)
        ->and($manager->notifications()->count())->toBe(1);
});
