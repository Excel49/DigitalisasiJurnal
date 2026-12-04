<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\JournalRevision;
use App\Models\User;
use App\Services\JournalService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class PortalJurnalTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_PNG_SIG_1 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    private const VALID_PNG_SIG_2 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAYAAABytg0kAAAAEklEQVR42mP8z8BQzwAEjDAGACfRA/2N2iL9AAAAAElFTkSuQmCC';

    private User $siswaA;
    private User $siswaB;
    private User $guru;
    private User $admin;
    private JournalService $journalService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        $this->siswaA = User::where('nomor_induk', '24251001')->firstOrFail();
        $this->siswaB = User::where('nomor_induk', '24251002')->firstOrFail();
        $this->guru = User::where('nomor_induk', '19850101')->firstOrFail();
        $this->admin = User::where('nomor_induk', 'ADM001')->firstOrFail();
        $this->journalService = app(JournalService::class);
    }

    public function test_login_page_never_exposes_demo_accounts_or_credentials(): void
    {
        $response = $this->get('/login');
        $response->assertOk();
        $response->assertDontSee('24251001');
        $response->assertDontSee('siswa123');
        $response->assertDontSee('19850101');
        $response->assertDontSee('guru123');
        $response->assertDontSee('ADM001');
        $response->assertDontSee('admin123');
        $response->assertDontSee('Auto-Fill');
    }

    public function test_valid_login_and_invalid_credentials_rejection_for_all_roles(): void
    {
        // Login valid Siswa
        $this->post('/login', ['nomor_induk' => '24251001', 'password' => 'siswa123'])
            ->assertRedirect(route('siswa.dashboard'));
        $this->assertAuthenticatedAs($this->siswaA);
        $this->post('/logout');

        // Login valid Guru
        $this->post('/login', ['nomor_induk' => '19850101', 'password' => 'guru123'])
            ->assertRedirect(route('guru.dashboard'));
        $this->assertAuthenticatedAs($this->guru);
        $this->post('/logout');

        // Login valid Admin
        $this->post('/login', ['nomor_induk' => 'ADM001', 'password' => 'admin123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);
        $this->post('/logout');

        // Kredensial salah ditolak untuk ketiga peran
        $this->post('/login', ['nomor_induk' => '24251001', 'password' => 'salah'])
            ->assertSessionHasErrors('nomor_induk');
        $this->post('/login', ['nomor_induk' => '19850101', 'password' => 'salah'])
            ->assertSessionHasErrors('nomor_induk');
        $this->post('/login', ['nomor_induk' => 'ADM001', 'password' => 'salah'])
            ->assertSessionHasErrors('nomor_induk');
        $this->assertGuest();
    }

    public function test_rejects_end_time_less_or_equal_start_time_and_short_description(): void
    {
        // Jam selesai <= jam mulai
        $this->actingAs($this->siswaA)
            ->post(route('siswa.journals.store'), [
                'tanggal' => '2026-12-04',
                'jam_mulai' => '14:00',
                'jam_selesai' => '14:00',
                'kategori' => 'Praktik Industri / PKL',
                'uraian' => 'Melakukan instalasi kabel jaringan ruang rapat lantai 3',
                'pemdis_name' => 'Budi Santoso',
                'signature_data' => self::VALID_PNG_SIG_1,
            ])
            ->assertSessionHasErrors('jam_selesai');

        // Uraian < 10 karakter
        $this->actingAs($this->siswaA)
            ->post(route('siswa.journals.store'), [
                'tanggal' => '2026-12-04',
                'jam_mulai' => '08:00',
                'jam_selesai' => '16:00',
                'kategori' => 'Praktik Industri / PKL',
                'uraian' => 'Pendek',
                'pemdis_name' => 'Budi Santoso',
                'signature_data' => self::VALID_PNG_SIG_1,
            ])
            ->assertSessionHasErrors('uraian');
    }

    public function test_journal_creation_requires_valid_pemdis_name_and_signature_data(): void
    {
        // Tanda tangan kosong ditolak
        $this->actingAs($this->siswaA)
            ->post(route('siswa.journals.store'), [
                'tanggal' => '2026-12-04',
                'jam_mulai' => '08:00',
                'jam_selesai' => '16:00',
                'kategori' => 'Pemeliharaan Perangkat',
                'uraian' => 'Membersihkan server rack dan pengecekan suhu ruang server',
                'pemdis_name' => 'Budi Santoso',
                'signature_data' => '',
            ])
            ->assertSessionHasErrors('signature_data');

        // Nama Pemdis kosong ditolak
        $this->actingAs($this->siswaA)
            ->post(route('siswa.journals.store'), [
                'tanggal' => '2026-12-04',
                'jam_mulai' => '08:00',
                'jam_selesai' => '16:00',
                'kategori' => 'Pemeliharaan Perangkat',
                'uraian' => 'Membersihkan server rack dan pengecekan suhu ruang server',
                'pemdis_name' => ' ',
                'signature_data' => self::VALID_PNG_SIG_1,
            ])
            ->assertSessionHasErrors('pemdis_name');

        // Tanda tangan berbahaya ditolak
        $this->actingAs($this->siswaA)
            ->post(route('siswa.journals.store'), [
                'tanggal' => '2026-12-04',
                'jam_mulai' => '08:00',
                'jam_selesai' => '16:00',
                'kategori' => 'Pemeliharaan Perangkat',
                'uraian' => 'Membersihkan server rack dan pengecekan suhu ruang server',
                'pemdis_name' => 'Budi Santoso',
                'signature_data' => 'javascript:alert(1)',
            ])
            ->assertSessionHasErrors('signature_data');
    }

    public function test_menunggu_guru_and_disetujui_final_journals_are_locked_and_zero_permanent_delete_enforced(): void
    {
        $approved = Journal::where('user_id', $this->siswaA->id)
            ->where('status', Journal::STATUS_DISETUJUI_FINAL)
            ->firstOrFail();

        $waiting = Journal::where('user_id', $this->siswaA->id)
            ->where('status', Journal::STATUS_MENUNGGU_GURU)
            ->firstOrFail();

        $updatePayload = [
            'tanggal' => '2026-12-04',
            'jam_mulai' => '08:00',
            'jam_selesai' => '16:00',
            'kategori' => 'Praktik Industri / PKL',
            'uraian' => 'Mencoba mengedit jurnal yang sudah terkunci oleh sistem',
            'reason' => 'Coba ubah',
            'pemdis_name' => 'Budi Santoso',
            'signature_data' => self::VALID_PNG_SIG_2,
        ];

        $this->actingAs($this->siswaA)
            ->put(route('siswa.journals.update', $waiting), $updatePayload)
            ->assertSessionHasErrors('journal');

        $this->actingAs($this->siswaA)
            ->patch(route('siswa.journals.soft-delete', $waiting), ['reason' => 'Hapus paksa'])
            ->assertSessionHasErrors('journal');

        $this->actingAs($this->siswaA)
            ->put(route('siswa.journals.update', $approved), $updatePayload)
            ->assertSessionHasErrors('journal');

        $this->actingAs($this->siswaA)
            ->patch(route('siswa.journals.soft-delete', $approved), ['reason' => 'Hapus paksa'])
            ->assertSessionHasErrors('journal');

        // Zero Permanent Delete pada level Eloquent Model
        $this->expectException(LogicException::class);
        $waiting->delete();
    }

    public function test_revision_flow_records_old_snapshot_increments_version_and_requires_new_signature(): void
    {
        $created = $this->journalService->createJournal($this->siswaA, [
            'tanggal' => '2026-12-04',
            'jam_mulai' => '08:00',
            'jam_selesai' => '15:00',
            'kategori' => 'Pengembangan Sistem',
            'uraian' => 'Membuat rancangan tabel laporan harian PKL',
            'kendala' => null,
            'pemdis_name' => 'Budi Santoso',
            'signature_data' => self::VALID_PNG_SIG_1,
        ]);

        // Guru mengubah ke Revisi_Guru
        $this->actingAs($this->guru)
            ->patch(route('guru.journals.revise', $created), [
                'guru_note' => 'Mohon tambahkan rincian relasi antar tabel',
            ])
            ->assertRedirect();

        $created->refresh();
        $this->assertSame(Journal::STATUS_REVISI_GURU, $created->status);

        // Siswa mencoba edit tanpa TTD baru -> ditolak
        $this->actingAs($this->siswaA)
            ->put(route('siswa.journals.update', $created), [
                'tanggal' => '2026-12-04',
                'jam_mulai' => '08:00',
                'jam_selesai' => '15:30',
                'kategori' => 'Pengembangan Sistem',
                'uraian' => 'Membuat rancangan tabel users, journals, dan journal_revisions beserta foreign key',
                'kendala' => '',
                'reason' => 'Menambahkan rincian relasi tabel sesuai catatan guru',
                'pemdis_name' => 'Budi Santoso',
                'signature_data' => '',
            ])
            ->assertSessionHasErrors('signature_data');

        // Siswa mengedit dengan TTD baru yang valid
        $this->actingAs($this->siswaA)
            ->put(route('siswa.journals.update', $created), [
                'tanggal' => '2026-12-04',
                'jam_mulai' => '08:00',
                'jam_selesai' => '15:30',
                'kategori' => 'Pengembangan Sistem',
                'uraian' => 'Membuat rancangan tabel users, journals, dan journal_revisions beserta foreign key',
                'kendala' => '',
                'reason' => 'Menambahkan rincian relasi tabel sesuai catatan guru',
                'pemdis_name' => 'Budi Santoso',
                'signature_data' => self::VALID_PNG_SIG_2,
            ])
            ->assertRedirect(route('siswa.dashboard'));

        $created->refresh();
        $this->assertSame(2, $created->version);
        $this->assertSame(Journal::STATUS_MENUNGGU_GURU, $created->status);
        $this->assertSame(self::VALID_PNG_SIG_2, $created->signature_data);

        // Pastikan snapshot versi lama (termasuk TTD lama) tercatat di journal_revisions
        $rev = JournalRevision::where('journal_id', $created->id)->first();
        $this->assertNotNull($rev);
        $this->assertSame('EDIT', $rev->action_type);
        $this->assertSame(1, $rev->version_number);
        $this->assertSame('Membuat rancangan tabel laporan harian PKL', $rev->snapshot['uraian']);
        $this->assertSame(self::VALID_PNG_SIG_1, $rev->snapshot['signature_data']);
    }

    public function test_soft_delete_preserves_row_hides_from_guru_and_shows_in_owner_and_admin_archives(): void
    {
        $revisiJournal = Journal::where('user_id', $this->siswaB->id)
            ->where('status', Journal::STATUS_REVISI_GURU)
            ->firstOrFail();

        $this->actingAs($this->siswaB)
            ->patch(route('siswa.journals.soft-delete', $revisiJournal), [
                'reason' => 'Salah menginput tanggal pelaksanaan kegiatan',
            ])
            ->assertRedirect(route('siswa.dashboard', ['tab' => 'riwayat']));

        $revisiJournal->refresh();
        $this->assertTrue($revisiJournal->is_deleted);
        $this->assertSame('Salah menginput tanggal pelaksanaan kegiatan', $revisiJournal->deleted_reason);

        // Tidak muncul di query Guru
        $guruActive = $this->journalService->getActiveJournals($this->guru);
        $this->assertFalse($guruActive->contains('id', $revisiJournal->id));

        // Muncul di arsip terhapus milik Siswa B dan Admin
        $siswaBDeleted = $this->journalService->getDeletedJournals($this->siswaB);
        $this->assertTrue($siswaBDeleted->contains('id', $revisiJournal->id));

        $adminDeleted = $this->journalService->getDeletedJournals($this->admin);
        $this->assertTrue($adminDeleted->contains('id', $revisiJournal->id));
    }

    public function test_anti_idor_and_rbac_isolation_between_students_and_guru(): void
    {
        $revisiMilikB = Journal::where('user_id', $this->siswaB->id)
            ->where('status', Journal::STATUS_REVISI_GURU)
            ->firstOrFail();

        // Siswa A mencoba membuka mode edit atau menghapus jurnal milik Siswa B -> 403
        $this->actingAs($this->siswaA)
            ->get(route('siswa.dashboard', ['edit' => $revisiMilikB->id]))
            ->assertForbidden();

        $this->actingAs($this->siswaA)
            ->patch(route('siswa.journals.soft-delete', $revisiMilikB), ['reason' => 'Sabotase'])
            ->assertForbidden();

        // Siswa B menghapus jurnalnya sendiri, lalu Siswa A mencoba mengintip arsip Siswa B
        $this->journalService->softDeleteJournal($this->siswaB, $revisiMilikB, 'Arsip pribadi B');

        $siswaADeleted = $this->journalService->getDeletedJournals($this->siswaA);
        $this->assertFalse($siswaADeleted->contains('user_id', $this->siswaB->id));

        // Percobaan akses langsung targetUserId siswa lain di service melempar AuthorizationException
        try {
            $this->journalService->getRevisions($this->siswaA, $this->siswaB->id);
            $this->fail('Seharusnya melempar AuthorizationException untuk IDOR revisi.');
        } catch (AuthorizationException) {
            $this->assertTrue(true);
        }

        // Guru dilarang mengakses endpoint Admin maupun fungsi audit arsip hapus / revisi
        $this->actingAs($this->guru)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->expectException(AuthorizationException::class);
        $this->journalService->getDeletedJournals($this->guru);
    }

    public function test_xss_payload_in_uraian_is_properly_escaped_when_rendered(): void
    {
        $xssPayload = '<script>window.__pwned=1</script><img src=x onerror="alert(1)"> Dokumentasi jaringan kantor';

        $this->journalService->createJournal($this->siswaA, [
            'tanggal' => '2026-12-04',
            'jam_mulai' => '08:00',
            'jam_selesai' => '16:00',
            'kategori' => 'Administrasi & Dokumentasi',
            'uraian' => $xssPayload,
            'kendala' => null,
            'pemdis_name' => 'Budi Santoso',
            'signature_data' => self::VALID_PNG_SIG_1,
        ]);

        $res = $this->actingAs($this->guru)->get(route('guru.dashboard'));
        $res->assertOk();
        $res->assertDontSee('<script>window.__pwned=1</script>', false);
        $res->assertSee('&lt;script&gt;window.__pwned=1&lt;/script&gt;', false);
    }
}
