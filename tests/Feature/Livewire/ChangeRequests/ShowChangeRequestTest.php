<?php

use App\Enums\DecisionStatus;
use App\Enums\RfcStatus;
use App\Enums\RiskEvent;
use App\Livewire\ChangeRequests\CreateChangeRequest;
use App\Livewire\ChangeRequests\ShowChangeRequest;
use App\Models\Application;
use App\Models\Authority;
use App\Models\ChangeRequest;
use App\Models\Decision;
use App\Models\Opd;
use App\Models\ReleaseTask;
use App\Models\ReleaseTeamMember;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    Storage::fake('local');
});

it('allows requester to view their own RFC', function () {
    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $rfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $requester->id,
        'title' => 'Pembaruan Server B',
    ]);

    $this->actingAs($requester);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc])
        ->assertOk()
        ->assertSee('Pembaruan Server B')
        ->assertSee($rfc->rfc_number);
});

it('blocks requester from viewing another users RFC with 403', function () {
    $requester1 = User::factory()->create();
    $requester1->assignRole('Pemohon');

    $requester2 = User::factory()->create(); // Attacker
    $requester2->assignRole('Pemohon');

    $rfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $requester1->id,
    ]);

    $this->actingAs($requester2);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc])
        ->assertForbidden(); // Memastikan respons HTTP 403
});

it('shows the edit button only for the owner with an editable status', function () {
    // Perilaku lama: tombol edit disembunyikan karena fitur edit belum ada.
    // Sekarang tombol harus muncul hanya untuk pemilik draft/needs_revision dan tidak untuk RFC terhapus.
    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $otherRequester = User::factory()->create();
    $otherRequester->assignRole('Pemohon');

    $draftRfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $requester->id,
        'status' => RfcStatus::DRAFT->value,
    ]);

    $revisionRfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $requester->id,
        'status' => RfcStatus::NEEDS_REVISION->value,
        'rejection_note' => 'Lengkapi dokumen pendukung.',
    ]);

    $submittedRfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $requester->id,
        'status' => RfcStatus::SUBMITTED->value,
    ]);

    $approvedRfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $requester->id,
        'status' => RfcStatus::APPROVED->value,
    ]);

    $deletedDraftRfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $requester->id,
        'status' => RfcStatus::DRAFT->value,
    ]);
    $deletedDraftRfc->delete();

    $this->actingAs($requester);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $draftRfc])
        ->assertSee('Edit RFC')
        ->assertDontSee('Revisi RFC');

    Livewire::test(ShowChangeRequest::class, ['rfc' => $revisionRfc])
        ->assertSee('Revisi RFC')
        ->assertDontSee('Edit RFC');

    Livewire::test(ShowChangeRequest::class, ['rfc' => $submittedRfc])
        ->assertDontSee('Edit RFC')
        ->assertDontSee('Revisi RFC');

    Livewire::test(ShowChangeRequest::class, ['rfc' => $approvedRfc])
        ->assertDontSee('Edit RFC')
        ->assertDontSee('Revisi RFC');

    Livewire::test(ShowChangeRequest::class, ['rfc' => $deletedDraftRfc])
        ->assertDontSee('Edit RFC')
        ->assertDontSee('Revisi RFC');

    $this->actingAs($otherRequester);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $draftRfc])
        ->assertForbidden();
});

it('tidak menampilkan panel persetujuan pimpinan pada detail RFC', function () {
    $rfc = ChangeRequest::factory()->create([
        'status' => RfcStatus::TICKET_CREATED->value,
        'head_of_department_approved' => true,
        'head_of_department_approved_at' => now()->subDay(),
    ]);

    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    $this->actingAs($manager);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc])
        ->assertOk()
        ->assertDontSee('Persetujuan Pimpinan (Eselon II)')
        ->assertDontSee('Disetujui Pimpinan (Eselon II)')
        ->assertDontSee('Waktu Persetujuan');
});

it('menyembunyikan panel persetujuan pimpinan dari pemohon pemilik RFC', function () {
    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $rfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $requester->id,
        'status' => RfcStatus::TICKET_CREATED->value,
        'head_of_department_approved' => true,
        'head_of_department_approved_at' => now()->subDay(),
    ]);

    $this->actingAs($requester);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc])
        ->assertOk()
        ->assertDontSee('Persetujuan Pimpinan (Eselon II)')
        ->assertDontSee('Disetujui Pimpinan (Eselon II)')
        ->assertDontSee('Waktu Persetujuan');
});

it('menyembunyikan panel persetujuan pimpinan dari tim rilis yang ditugaskan', function () {
    $rfc = ChangeRequest::factory()->create([
        'status' => RfcStatus::APPROVED->value,
        'head_of_department_approved' => true,
        'head_of_department_approved_at' => now()->subDay(),
    ]);

    $timRilis = User::factory()->create();
    $timRilis->assignRole('Tim Rilis');

    $member = ReleaseTeamMember::factory()->create([
        'user_id' => $timRilis->id,
        'is_active' => true,
    ]);

    ReleaseTask::factory()->create([
        'change_request_id' => $rfc->id,
        'release_team_member_id' => $member->id,
        'execution_status' => 'pending',
    ]);

    $this->actingAs($timRilis);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc])
        ->assertOk()
        ->assertSee('Progres Pengerjaan')
        ->assertDontSee('Persetujuan Pimpinan (Eselon II)')
        ->assertDontSee('Disetujui Pimpinan (Eselon II)');
});

it('allows change manager to bypass ownership check', function () {
    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $manager = User::factory()->create();
    // Policy view() memberi akses lintas pemilik melalui rfc.view_all, bukan rfc.assess_risk.
    $manager->assignRole('Change Manager');

    $rfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $requester->id,
    ]);

    $this->actingAs($manager);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc])
        ->assertOk(); // Manager tidak terblokir 403
});

it('shows submitted request details and hides the old purpose section', function () {
    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $opd = Opd::factory()->create(['name' => 'Dinas Komunikasi dan Informatika']);
    $application = Application::factory()->create([
        'name' => 'Sistem Persuratan Digital',
        'opd_id' => $opd->id,
    ]);

    $this->actingAs($requester);

    Livewire::test(CreateChangeRequest::class)
        ->set('title', 'Migrasi Sistem Persuratan')
        ->set('application_id', (string) $application->id)
        ->set('change_type', 'normal')
        ->set('description', "Modul persuratan akan dimigrasikan ke server baru.\nTujuannya menjaga ketersediaan layanan.")
        ->set('risk_event', RiskEvent::DATACENTER_DISRUPTION->value)
        ->set('reason_for_change', "Server lama sudah tidak layak.\nPerlu migrasi ke server baru.")
        ->set('legal_basis', "Peraturan Wali Kota tentang Penyelenggaraan SPBE.\nInstruksi migrasi pusat data.")
        ->set('change_risk', "Layanan surat dapat terhenti sementara.\nRisiko kehilangan data perlu dimitigasi.")
        ->set('impact_description', "Layanan surat berhenti sementara.\nPengguna diberi notifikasi.")
        ->set('head_of_department_approved', true)
        ->set('attachments', [UploadedFile::fake()->create('nota-dinas.pdf', 100, 'application/pdf')])
        ->call('save', RfcStatus::TICKET_CREATED->value)
        ->assertHasNoErrors();

    $rfc = ChangeRequest::latest('id')->firstOrFail();

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc])
        ->assertOk()
        ->assertSee('Sistem Persuratan Digital')
        ->assertSee('Server lama sudah tidak layak.')
        ->assertSee('Perlu migrasi ke server baru.')
        ->assertSee('Layanan surat berhenti sementara.')
        ->assertSee('Pengguna diberi notifikasi.')
        ->assertDontSee('Persetujuan Pimpinan (Eselon II)')
        ->assertDontSee('Tujuan Perubahan')
        ->assertDontSee('Deskripsi Lengkap');
});

it('shows the rejection reason to the owner of a rejected RFC', function () {
    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $rfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $requester->id,
        'status' => RfcStatus::REJECTED->value,
        'rejection_note' => 'Dokumen pendukung belum lengkap dan tidak dapat diverifikasi.',
    ]);

    $this->actingAs($requester);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc])
        ->assertOk()
        ->assertSee('Alasan Penolakan')
        ->assertSee('Dokumen pendukung belum lengkap dan tidak dapat diverifikasi.');
});

it('hides the change manager internal note from the requester on RETURNED_TO_VERIFIER', function () {
    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $rfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $requester->id,
        'status' => RfcStatus::RETURNED_TO_VERIFIER->value,
    ]);

    $authority = Authority::factory()->create();
    Decision::create([
        'change_request_id' => $rfc->id,
        'authority_id' => $authority->id,
        'recorded_by_id' => User::factory()->create()->id,
        'snapshot_authority_name' => $authority->name,
        'snapshot_authority_position' => $authority->position,
        'decision_status' => DecisionStatus::RETURNED_TO_VERIFIER->value,
        'decision_date' => now(),
        'reason' => 'Catatan internal CM yang tidak boleh dilihat Pemohon.',
    ]);

    $this->actingAs($requester);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc])
        ->assertOk()
        ->assertDontSee('Catatan internal CM yang tidak boleh dilihat Pemohon.');
});

it('shows the requester name and unit to staff', function () {
    $opd = Opd::factory()->create(['name' => 'Dinas Pendidikan']);
    $requester = User::factory()->create([
        'name' => 'Pemohon Rahasia',
        'opd_id' => $opd->id,
    ]);
    $requester->assignRole('Pemohon');

    $admin = User::factory()->create();
    $admin->assignRole('Change Manager');

    $rfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $requester->id,
    ]);

    $this->actingAs($admin);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc])
        ->assertOk()
        ->assertSee('Nama Pemohon')
        ->assertSee('Pemohon Rahasia')
        ->assertSee('Unit Kerja')
        ->assertSee('Dinas Pendidikan');
});

it('hides the requester name and unit from the requester', function () {
    $opd = Opd::factory()->create(['name' => 'Dinas Pendidikan']);
    $requester = User::factory()->create([
        'name' => 'Pemohon Rahasia',
        'opd_id' => $opd->id,
    ]);
    $requester->assignRole('Pemohon');

    $rfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $requester->id,
    ]);

    $this->actingAs($requester);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc])
        ->assertOk()
        ->assertDontSee('Nama Pemohon')
        ->assertDontSee('Dinas Pendidikan');
});

it('menampilkan seluruh panel hasil evaluasi dan keputusan Change Manager kepada Tim Rilis yang ditugaskan', function () {
    $manager = User::factory()->create([
        'name' => 'Change Manager Keputusan',
        'position' => 'Pengendali Perubahan IT',
    ]);
    $manager->assignRole('Change Manager');

    $releaseUser = User::factory()->create();
    $releaseUser->assignRole('Tim Rilis');

    $member = ReleaseTeamMember::factory()->create([
        'user_id' => $releaseUser->id,
        'is_active' => true,
    ]);

    $rfc = ChangeRequest::factory()->create([
        'status' => RfcStatus::APPROVED->value,
        'title' => 'RFC Dengan Keputusan Change Manager',
    ]);

    $rfc->riskAssessment()->create([
        'assessed_by_id' => $manager->id,
        'system_criticality_score' => 3,
        'impact_scope_score' => 3,
        'rollback_readiness_score' => 2,
        'total_score' => 8,
        'risk_level' => 'Rendah',
        'impact_level' => 'Rendah',
        'urgency_level' => 'Normal',
        'classification' => 'Normal Change',
        'mitigation_plan' => 'Mitigasi contoh',
        'rollback_plan' => 'Rollback contoh',
    ]);

    ReleaseTask::factory()->create([
        'change_request_id' => $rfc->id,
        'release_team_member_id' => $member->id,
        'assigned_by_id' => $manager->id,
        'execution_status' => 'pending',
    ]);

    Decision::create([
        'change_request_id' => $rfc->id,
        'recorded_by_id' => $manager->id,
        'snapshot_authority_name' => $manager->name,
        'snapshot_authority_position' => $manager->position,
        'decision_status' => DecisionStatus::REVISION_REQUIRED->value,
        'decision_date' => now()->subDay(),
        'reason' => 'Alasan revisi lama yang tidak perlu dilihat Tim Rilis.',
    ]);

    Decision::create([
        'change_request_id' => $rfc->id,
        'recorded_by_id' => $manager->id,
        'snapshot_authority_name' => $manager->name,
        'snapshot_authority_position' => $manager->position,
        'decision_status' => DecisionStatus::APPROVED->value,
        'decision_date' => now(),
        'reason' => 'Disetujui, lanjutkan pengerjaan.',
    ]);

    $this->actingAs($releaseUser);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc->fresh()])
        ->assertOk()
        ->assertSee('Hasil Evaluasi & Keputusan')
        ->assertSee('Penilaian Risiko (Change Manager)')
        ->assertSee('Tingkat Risiko')
        ->assertSee('Dampak')
        ->assertSee('Klasifikasi')
        ->assertSee('Normal Change')
        ->assertSee('Keputusan Change Manager')
        ->assertSee('Disetujui')
        ->assertSee('Disetujui, lanjutkan pengerjaan.')
        ->assertSee('Alasan revisi lama yang tidak perlu dilihat Tim Rilis.')
        ->assertSee($manager->name)
        ->assertSee($manager->position)
        ->assertSeeHtml('href="#keputusan"')
        ->assertDontSeeHtml('id="disposisi"')
        ->assertSeeInOrder(['id="informasi"', 'id="keputusan"', 'id="progres"']);
});

it('menampilkan bagian detail RFC sesuai urutan navigasi', function () {
    $requester = User::factory()->create();
    $requester->assignRole('Pemohon');

    $manager = User::factory()->create();
    $manager->assignRole('Change Manager');

    $releaseUser = User::factory()->create();
    $releaseUser->assignRole('Tim Rilis');

    $member = ReleaseTeamMember::factory()->create([
        'user_id' => $releaseUser->id,
        'is_active' => true,
    ]);

    $rfc = ChangeRequest::factory()->create([
        'submitted_by_id' => $requester->id,
        'status' => RfcStatus::CLOSED->value,
        'closed_at' => now(),
        'closure_notes' => 'RFC ditutup untuk pengujian urutan bagian.',
    ]);

    $rfc->attachments()->create([
        'uploaded_by_id' => $requester->id,
        'original_name' => 'lampiran-pendukung.pdf',
        'path' => 'rfc-attachments/'.$rfc->id.'/lampiran-pendukung.pdf',
        'mime_type' => 'application/pdf',
        'size' => 1024,
    ]);

    $rfc->riskAssessment()->create([
        'assessed_by_id' => $manager->id,
        'system_criticality_score' => 3,
        'impact_scope_score' => 3,
        'rollback_readiness_score' => 2,
        'total_score' => 8,
        'risk_level' => 'Rendah',
        'impact_level' => 'Rendah',
        'urgency_level' => 'Normal',
        'classification' => 'Normal Change',
        'mitigation_plan' => 'Mitigasi contoh',
        'rollback_plan' => 'Rollback contoh',
    ]);

    Decision::create([
        'change_request_id' => $rfc->id,
        'recorded_by_id' => $manager->id,
        'snapshot_authority_name' => $manager->name,
        'snapshot_authority_position' => 'Pengendali Perubahan IT',
        'decision_status' => DecisionStatus::APPROVED->value,
        'decision_date' => now(),
        'reason' => 'Disetujui untuk pengujian urutan bagian.',
    ]);

    ReleaseTask::factory()->create([
        'change_request_id' => $rfc->id,
        'release_team_member_id' => $member->id,
        'assigned_by_id' => $manager->id,
        'execution_status' => 'successful',
        'instruction' => 'Instruksi disposisi untuk pengujian urutan bagian.',
    ]);

    $rfc->implementation()->create([
        'recorded_by_id' => $manager->id,
        'implementation_result' => 'success',
        'started_at' => now()->subHour(),
        'finished_at' => now(),
        'executor_name' => 'Tim Rilis Pengujian',
        'summary' => 'Implementasi selesai untuk pengujian urutan bagian.',
        'test_results' => 'Pengujian fungsional berhasil.',
        'evaluated_by_id' => $manager->id,
        'evaluated_at' => now(),
    ]);

    $this->actingAs($manager);

    Livewire::test(ShowChangeRequest::class, ['rfc' => $rfc->fresh()])
        ->assertOk()
        ->assertSeeInOrder([
            'id="informasi"',
            'id="lampiran"',
            'id="keputusan"',
            'id="progres"',
            'id="implementasi"',
            'id="penutupan"',
            'id="diskusi"',
        ])
        ->assertSeeInOrder([
            'href="#informasi"',
            'href="#lampiran"',
            'href="#keputusan"',
            'href="#progres"',
            'href="#implementasi"',
            'href="#penutupan"',
            'href="#diskusi"',
        ])
        ->assertDontSeeHtml('href="#disposisi"')
        ->assertDontSeeHtml('href="#riwayat"')
        ->assertSee('Diunggah oleh '.$requester->name);
});
