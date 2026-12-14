<?php

namespace Tests\Feature;

use App\Models\Journal;
use App\Models\JournalRevision;
use App\Models\User;
use App\Services\JournalService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class PortalJurnalTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_PNG_SIG_1 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    private const VALID_PNG_SIG_2 = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAIAAAACCAYAAABytg0kAAAAEklEQVR42mP8z8BQzwAEjDAGACfRA/2N2iL9AAAAAElFTkSuQmCC';
    private const RAW_PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private User $siswaA;
    private User $siswaB;
    private User $guru;
    private User $admin;
    private JournalService $journalService;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $this->siswaA = User::where('nomor_induk', '24251001')->firstOrFail();
        $this->siswaB = User::where('nomor_induk', '24251002')->firstOrFail();
        $this->guru = User::where('nomor_induk', '19850101')->firstOrFail();
        $this->admin = User::where('nomor_induk', 'ADM001')->firstOrFail();
        $this->journalService = app(JournalService::class);
    }

    private function fakePhoto(string $filename = 'dokumentasi.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $filename,
            (string) base64_decode(self::RAW_PNG_BASE64, true)
        );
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
        $this->post('/login', ['nomor_induk' => '24251001', 'password' => 'siswa123'])
            ->assertRedirect(route('siswa.dashboard'));
        $this->assertAuthenticatedAs($this->siswaA);
        $this->post('/logout');

        $this->post('/login', ['nomor_induk' => '19850101', 'password' => 'guru123'])
            ->assertRedirect(route('guru.dashboard'));
        $this->assertAuthenticatedAs($this->guru);
        $this->post('/logout');

        $this->post('/login', ['nomor_induk' => 'ADM001', 'password' => 'admin123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);
        $this->post('/logout');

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
        // Jam selesai <= jam mulai pada kegiatan #1
        $this->actingAs($this->siswaA)
            ->post(route('siswa.journals.store'), [
                'tanggal' => '2026-12-04',
                'activities' => [
                    [
                        'kategori' => 'Praktik Industri / PKL',
                        'jam_mulai' => '14:00',
                        'jam_selesai' => '14:00',
                        'uraian' => 'Melakukan instalasi kabel jaringan ruang rapat lantai 3',
                        'photo' => $this->fakePhoto('kegiatan1.png'),
                    ],
                ],
                'pemdis_name' => 'Budi Santoso',
                'signature_data' => self::VALID_PNG_SIG_1,
            ])
            ->assertSessionHasErrors('activities.0.jam_selesai');

        // Uraian < 10 karakter
        $this->actingAs($this->siswaA)
            ->post(route('siswa.journals.store'), [
                'tanggal' => '2026-12-04',
                'activities' => [
                    [
                        'kategori' => 'Praktik Industri / PKL',
                        'jam_mulai' => '08:00',
                        'jam_selesai' => '16:00',
                        'uraian' => 'Pendek',
                        'photo' => $this->fakePhoto('kegiatan1.png'),
                    ],
                ],
                'pemdis_name' => 'Budi Santoso',
                'signature_data' => self::VALID_PNG_SIG_1,
            ])
            ->assertSessionHasErrors('activities.0.uraian');
    }

    public function test_multiple_activities_creation_and_every_activity_must_have_photo(): void
    {
        // Kegiatan #1 ada foto, Kegiatan #2 TIDAK ada foto -> wajib ditolak!
        $this->actingAs($this->siswaA)
            ->post(route('siswa.journals.store'), [
                'tanggal' => '2026-12-04',
                'activities' => [
                    [
                        'kategori' => 'Pemeliharaan Perangkat',
                        'jam_mulai' => '08:00',
                        'jam_selesai' => '12:00',
                        'uraian' => 'Membersihkan server rack dan pengecekan suhu ruang operasional',
                        'photo' => $this->fakePhoto('pagi.png'),
                    ],
                    [
                        'kategori' => 'Administrasi & Dokumentasi',
                        'jam_mulai' => '13:00',
                        'jam_selesai' => '16:00',
                        'uraian' => 'Mencatat nomor seri perangkat switch baru ke dalam buku inventaris',
                        // photo sengaja dikosongkan
                    ],
                ],
                'pemdis_name' => 'Budi Santoso',
                'signature_data' => self::VALID_PNG_SIG_1,
            ])
            ->assertSessionHasErrors('activities.1.photo');

        // Kedua kegiatan masing-masing melampirkan foto valid -> sukses tersimpan!
        $this->actingAs($this->siswaA)
            ->post(route('siswa.journals.store'), [
                'tanggal' => '2026-12-04',
                'activities' => [
                    [
                        'kategori' => 'Pemeliharaan Perangkat',
                        'jam_mulai' => '08:00',
                        'jam_selesai' => '12:00',
                        'uraian' => 'Membersihkan server rack dan pengecekan suhu ruang operasional',
                        'kendala' => 'Kipas exhaust berdebu',
                        'photo' => $this->fakePhoto('pagi.png'),
                    ],
                    [
                        'kategori' => 'Administrasi & Dokumentasi',
                        'jam_mulai' => '13:00',
                        'jam_selesai' => '16:30',
                        'uraian' => 'Mencatat nomor seri perangkat switch baru ke dalam buku inventaris',
                        'kendala' => '',
                        'photo' => $this->fakePhoto('siang.png'),
                    ],
                ],
                'pemdis_name' => 'Budi Santoso',
                'signature_data' => self::VALID_PNG_SIG_1,
            ])
            ->assertRedirect(route('siswa.dashboard'));

        $latest = Journal::with('activities')->latest('id')->firstOrFail();
        $this->assertCount(2, $latest->current_activities);
        $this->assertSame('08:00', $latest->jam_mulai);
        $this->assertSame('16:30', $latest->jam_selesai);

        foreach ($latest->current_activities as $act) {
            Storage::disk('public')->assertExists($act->photo_path);
        }
    }

    public function test_journal_creation_requires_valid_pemdis_name_and_signature_data(): void
    {
        $validActivity = [
            [
                'kategori' => 'Pemeliharaan Perangkat',
                'jam_mulai' => '08:00',
                'jam_selesai' => '16:00',
                'uraian' => 'Membersihkan server rack dan pengecekan suhu ruang server',
                'photo' => $this->fakePhoto('foto.png'),
            ],
        ];

        $this->actingAs($this->siswaA)
            ->post(route('siswa.journals.store'), [
                'tanggal' => '2026-12-04',
                'activities' => $validActivity,
                'pemdis_name' => 'Budi Santoso',
                'signature_data' => '',
            ])
            ->assertSessionHasErrors('signature_data');

        $this->actingAs($this->siswaA)
            ->post(route('siswa.journals.store'), [
                'tanggal' => '2026-12-04',
                'activities' => $validActivity,
                'pemdis_name' => ' ',
                'signature_data' => self::VALID_PNG_SIG_1,
            ])
            ->assertSessionHasErrors('pemdis_name');

        $this->actingAs($this->siswaA)
            ->post(route('siswa.journals.store'), [
                'tanggal' => '2026-12-04',
                'activities' => $validActivity,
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
            'activities' => [
                [
                    'kategori' => 'Praktik Industri / PKL',
                    'jam_mulai' => '08:00',
                    'jam_selesai' => '16:00',
                    'uraian' => 'Mencoba mengedit jurnal yang sudah terkunci oleh sistem',
                    'photo' => $this->fakePhoto('baru.png'),
                ],
            ],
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

        $this->expectException(LogicException::class);
        $waiting->delete();
    }

    public function test_revision_flow_records_old_activities_and_photos_snapshot_increments_version_and_requires_new_signature(): void
    {
        $created = $this->journalService->createJournal($this->siswaA, [
            'tanggal' => '2026-12-04',
            'activities' => [
                [
                    'kategori' => 'Pengembangan Sistem',
                    'jam_mulai' => '08:00',
                    'jam_selesai' => '15:00',
                    'uraian' => 'Membuat rancangan tabel laporan harian PKL',
                    'kendala' => null,
                    'photo' => $this->fakePhoto('v1.png'),
                ],
            ],
            'pemdis_name' => 'Budi Santoso',
            'signature_data' => self::VALID_PNG_SIG_1,
        ]);

        $oldPhotoPath = $created->current_activities->first()->photo_path;

        // Guru mengubah ke Revisi_Guru
        $this->actingAs($this->guru)
            ->patch(route('guru.journals.revise', $created), [
                'guru_note' => 'Mohon tambahkan kegiatan pengujian dan perjelas relasi tabel',
            ])
            ->assertRedirect();

        // Siswa mengedit menjadi 2 kegiatan (1 mempertahankan foto lama, 1 kegiatan baru berfoto baru) + TTD baru
        $this->actingAs($this->siswaA)
            ->put(route('siswa.journals.update', $created), [
                'tanggal' => '2026-12-04',
                'activities' => [
                    [
                        'kategori' => 'Pengembangan Sistem',
                        'jam_mulai' => '08:00',
                        'jam_selesai' => '12:00',
                        'uraian' => 'Membuat rancangan tabel users, journals, dan journal_activities beserta foreign key',
                        'kendala' => '',
                        'existing_photo_path' => $oldPhotoPath,
                    ],
                    [
                        'kategori' => 'Pengembangan Sistem',
                        'jam_mulai' => '13:00',
                        'jam_selesai' => '16:00',
                        'uraian' => 'Melakukan pengujian integrasi form multi-kegiatan dengan unggahan foto',
                        'kendala' => '',
                        'photo' => $this->fakePhoto('v2-kegiatan2.png'),
                    ],
                ],
                'reason' => 'Menambahkan kegiatan kedua dan memperjelas relasi tabel',
                'pemdis_name' => 'Budi Santoso',
                'signature_data' => self::VALID_PNG_SIG_2,
            ])
            ->assertRedirect(route('siswa.dashboard'));

        $created->refresh();
        $this->assertSame(2, $created->version);
        $this->assertSame(Journal::STATUS_MENUNGGU_GURU, $created->status);
        $this->assertCount(2, $created->current_activities);

        // Snapshot versi 1 menyimpan kegiatan lama beserta photo_path lama & file TTD lama di disk
        $rev = JournalRevision::where('journal_id', $created->id)->first();
        $this->assertNotNull($rev);
        $this->assertSame('EDIT', $rev->action_type);
        $this->assertSame(1, $rev->version_number);
        $this->assertCount(1, $rev->snapshot['activities']);
        $this->assertSame($oldPhotoPath, $rev->snapshot['activities'][0]['photo_path']);
        $this->assertStringStartsWith('journal-signatures/', (string) $rev->snapshot['signature_data']);
        $this->assertNotSame($created->signature_data, $rev->snapshot['signature_data']);
        Storage::disk('public')->assertExists($oldPhotoPath);
        Storage::disk('public')->assertExists($rev->snapshot['signature_data']);
        Storage::disk('public')->assertExists($created->signature_data);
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

        $guruActive = $this->journalService->getActiveJournals($this->guru);
        $this->assertFalse($guruActive->contains('id', $revisiJournal->id));

        $siswaBDeleted = $this->journalService->getDeletedJournals($this->siswaB);
        $this->assertTrue($siswaBDeleted->contains('id', $revisiJournal->id));

        $adminDeleted = $this->journalService->getDeletedJournals($this->admin);
        $this->assertTrue($adminDeleted->contains('id', $revisiJournal->id));
    }

    public function test_anti_idor_on_journals_revisions_and_activity_photo_endpoint(): void
    {
        $jMilikA = $this->journalService->createJournal($this->siswaA, [
            'tanggal' => '2026-12-04',
            'activities' => [
                [
                    'kategori' => 'Praktik Industri / PKL',
                    'jam_mulai' => '08:00',
                    'jam_selesai' => '15:00',
                    'uraian' => 'Dokumentasi konfigurasi firewall kantor pusat',
                    'photo' => $this->fakePhoto('rahasia-a.png'),
                ],
            ],
            'pemdis_name' => 'Budi Santoso',
            'signature_data' => self::VALID_PNG_SIG_1,
        ]);

        $photoPathMilikA = $jMilikA->current_activities->first()->photo_path;

        // Siswa A sendiri & Guru boleh melihat foto kegiatan aktif milik A
        $this->actingAs($this->siswaA)
            ->get(route('media.activity-photo', ['path' => $photoPathMilikA]))
            ->assertOk();

        $this->actingAs($this->guru)
            ->get(route('media.activity-photo', ['path' => $photoPathMilikA]))
            ->assertOk();

        // Siswa B mencoba mengakses foto kegiatan milik Siswa A -> 403 Anti-IDOR!
        $this->actingAs($this->siswaB)
            ->get(route('media.activity-photo', ['path' => $photoPathMilikA]))
            ->assertForbidden();

        // Guru dilarang mengakses audit arsip terhapus
        $this->expectException(AuthorizationException::class);
        $this->journalService->getDeletedJournals($this->guru);
    }

    public function test_xss_payload_in_activity_uraian_is_properly_escaped_when_rendered(): void
    {
        $xssPayload = '<script>window.__pwned=1</script><img src=x onerror="alert(1)"> Dokumentasi jaringan kantor';

        $this->journalService->createJournal($this->siswaA, [
            'tanggal' => '2026-12-04',
            'activities' => [
                [
                    'kategori' => 'Administrasi & Dokumentasi',
                    'jam_mulai' => '08:00',
                    'jam_selesai' => '16:00',
                    'uraian' => $xssPayload,
                    'photo' => $this->fakePhoto('aman.png'),
                ],
            ],
            'pemdis_name' => 'Budi Santoso',
            'signature_data' => self::VALID_PNG_SIG_1,
        ]);

        $res = $this->actingAs($this->guru)->get(route('guru.dashboard'));
        $res->assertOk();
        $res->assertDontSee('<script>window.__pwned=1</script>', false);
        $res->assertSee('&lt;script&gt;window.__pwned=1&lt;/script&gt;', false);
    }

    public function test_siswa_dashboard_input_and_history_pages_are_separated_with_burger_navigation(): void
    {
        $dashRes = $this->actingAs($this->siswaA)->get(route('siswa.dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee('burger-toggle-btn', false);
        $dashRes->assertSee('profile-menu-btn', false);
        $dashRes->assertSee('Absen PKL');
        $dashRes->assertSee('Input Jurnal');
        $dashRes->assertDontSee('Jurnal Terbaru Saya');
        $dashRes->assertDontSee('attendance-quick-banner', false);
        $dashRes->assertDontSee('id="journal-form"', false);

        $inputRes = $this->actingAs($this->siswaA)->get(route('siswa.journals.create'));
        $inputRes->assertOk();
        $inputRes->assertSee('id="journal-form"', false);

        $historyRes = $this->actingAs($this->siswaA)->get(route('siswa.journals.history'));
        $historyRes->assertOk();
        $historyRes->assertDontSee('id="journal-form"', false);
        $historyRes->assertSee('Riwayat Jurnal PKL');
    }

    public function test_user_can_update_profile_contact_photo_and_change_password(): void
    {
        $this->actingAs($this->siswaA)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Pengaturan Profil');

        $avatar = $this->fakePhoto('avatar-siswa.png');

        $this->actingAs($this->siswaA)
            ->put(route('profile.update'), [
                'email' => 'rizky.pkl@smkpi.sch.id',
                'no_telepon' => '0812-3456-7890',
                'profile_photo' => $avatar,
            ])
            ->assertRedirect(route('profile.edit'));

        $this->siswaA->refresh();
        $this->assertSame('rizky.pkl@smkpi.sch.id', $this->siswaA->email);
        $this->assertSame('0812-3456-7890', $this->siswaA->no_telepon);
        $this->assertNotNull($this->siswaA->profile_photo_path);
        Storage::disk('public')->assertExists($this->siswaA->profile_photo_path);

        $this->actingAs($this->siswaA)
            ->get(route('media.profile-photo', ['user' => $this->siswaA->id]))
            ->assertOk();

        // Password lama salah -> ditolak
        $this->actingAs($this->siswaA)
            ->put(route('profile.password'), [
                'current_password' => 'salah123',
                'password' => 'sandibaru123',
                'password_confirmation' => 'sandibaru123',
            ])
            ->assertSessionHasErrors('current_password');

        // Password lama benar -> berhasil diubah
        $this->actingAs($this->siswaA)
            ->put(route('profile.password'), [
                'current_password' => 'siswa123',
                'password' => 'sandibaru123',
                'password_confirmation' => 'sandibaru123',
            ])
            ->assertRedirect(route('profile.edit'));

        $this->post('/logout');

        $this->post('/login', [
            'nomor_induk' => '24251001',
            'password' => 'sandibaru123',
        ])->assertRedirect(route('siswa.dashboard'));
    }

    public function test_activity_supports_multiple_photos_daily_history_detail_view_and_photo_download(): void
    {
        $this->actingAs($this->siswaA)
            ->post(route('siswa.journals.store'), [
                'tanggal' => '2026-12-05',
                'activities' => [
                    [
                        'kategori' => 'Pemeliharaan Perangkat',
                        'jam_mulai' => '08:00',
                        'jam_selesai' => '12:00',
                        'uraian' => 'Pengecekan panel listrik server dan dokumentasi 3 sudut rak perangkat',
                        'kendala' => '',
                        'photos' => [
                            $this->fakePhoto('sudut-depan.png'),
                            $this->fakePhoto('sudut-belakang.png'),
                            $this->fakePhoto('label-kabel.png'),
                        ],
                    ],
                ],
                'pemdis_name' => 'Budi Santoso',
                'signature_data' => self::VALID_PNG_SIG_1,
            ])
            ->assertRedirect(route('siswa.dashboard'));

        $journal = Journal::with('activities')->latest('id')->firstOrFail();
        $act = $journal->current_activities->first();
        $this->assertCount(3, $act->all_photo_paths);
        $this->assertSame(3, $journal->total_photos_count);

        // Riwayat menampilkan daftar ringkas per hari yang mengarah ke halaman detail
        $historyRes = $this->actingAs($this->siswaA)->get(route('siswa.journals.history'));
        $historyRes->assertOk();
        $historyRes->assertSee('daily-journal-card', false);
        $historyRes->assertSee(route('siswa.journals.show', $journal), false);
        $historyRes->assertDontSee('Pengecekan panel listrik server dan dokumentasi 3 sudut rak perangkat');

        // Halaman detail menampilkan seluruh kegiatan & tombol unduh foto
        $detailRes = $this->actingAs($this->siswaA)->get(route('siswa.journals.show', $journal));
        $detailRes->assertOk();
        $detailRes->assertSee('Pengecekan panel listrik server dan dokumentasi 3 sudut rak perangkat');
        $detailRes->assertSee('download=1', false);

        // Anti-IDOR: Siswa B ditolak membuka halaman detail jurnal milik Siswa A
        $this->actingAs($this->siswaB)
            ->get(route('siswa.journals.show', $journal))
            ->assertForbidden();

        // Ketiga foto dapat dilihat & diunduh kembali
        foreach ($act->all_photo_paths as $idx => $path) {
            Storage::disk('public')->assertExists($path);

            $dlRes = $this->actingAs($this->siswaA)
                ->get(route('media.activity-photo', ['path' => $path, 'download' => 1]));
            $dlRes->assertOk();
            $this->assertStringContainsString(
                'attachment;',
                (string) $dlRes->headers->get('Content-Disposition')
            );
            $this->assertStringContainsString(
                'foto-' . ($idx + 1),
                (string) $dlRes->headers->get('Content-Disposition')
            );

            // Anti-IDOR unduh foto oleh Siswa B -> 403
            $this->actingAs($this->siswaB)
                ->get(route('media.activity-photo', ['path' => $path, 'download' => 1]))
                ->assertForbidden();
        }
    }

    public function test_https_reverse_proxy_and_relative_form_urls_prevent_mixed_content_warning(): void
    {
        $waitingJournal = Journal::where('status', Journal::STATUS_MENUNGGU_GURU)->firstOrFail();

        $res = $this->actingAs($this->guru)
            ->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->get('/guru/dashboard');

        $res->assertOk();
        $res->assertDontSee('data-url="http://', false);
        $res->assertDontSee('action="http://', false);
        $res->assertSee('data-url="/guru/journals/' . $waitingJournal->id . '/approve"', false);

        $approveRes = $this->actingAs($this->guru)
            ->withHeaders(['X-Forwarded-Proto' => 'https'])
            ->patch('/guru/journals/' . $waitingJournal->id . '/approve', [
                'guru_note' => 'Disetujui aman melalui HTTPS proxy.',
            ]);

        $approveRes->assertRedirect();
        $location = (string) $approveRes->headers->get('Location');
        $this->assertTrue(
            str_starts_with($location, 'https://') || str_starts_with($location, '/'),
            "Expected HTTPS or relative redirect Location, got: {$location}"
        );
    }

    public function test_guru_dashboard_lists_guided_students_and_student_detail_enforces_anti_idor(): void
    {
        $otherGuru = User::create([
            'kode_user' => 'U99',
            'nomor_induk' => '19880909',
            'nama' => 'Drs. Bambang Suryono',
            'password' => 'guru999',
            'role' => User::ROLE_GURU,
            'kelas' => 'Pembimbing PKL',
            'perusahaan' => 'SMK Prakarya Internasional Bandung',
        ]);

        $siswaOtherGuru = User::create([
            'kode_user' => 'U98',
            'nomor_induk' => '24259999',
            'nama' => 'Dimas Saputra Lain',
            'email' => 'dimas.lain@siswa.smk-pi.sch.id',
            'no_telepon' => '081999888777',
            'password' => 'siswa999',
            'role' => User::ROLE_SISWA,
            'guru_pembimbing_id' => $otherGuru->id,
            'kelas' => 'XI TKRO 2',
            'perusahaan' => 'PT Astra Internasional Bandung',
        ]);

        // 1. Halaman Validasi Jurnal (/guru/dashboard) menyatukan filter Menunggu Validasi, Perlu Revisi, dan Disetujui Final
        $dashRes = $this->actingAs($this->guru)->get(route('guru.dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee('Validasi Jurnal PKL Siswa');
        $dashRes->assertSee('Menunggu Validasi');
        $dashRes->assertSee('Perlu Revisi');
        $dashRes->assertSee('Disetujui Final');

        // 2. Halaman Siswa Bimbingan (/guru/siswa) berupa baris singkat (ID/NIS, Nama, Kelas & Jurusan, tombol Detail)
        $listRes = $this->actingAs($this->guru)->get(route('guru.students.index'));
        $listRes->assertOk();
        $listRes->assertSee('Daftar Siswa Bimbingan');
        $listRes->assertSee($this->siswaA->nomor_induk);
        $listRes->assertSee($this->siswaA->nama);
        $listRes->assertSee($this->siswaA->kelas);
        $listRes->assertSee(route('guru.students.show', $this->siswaA), false);
        $listRes->assertSee($this->siswaB->nama);
        $listRes->assertDontSee($siswaOtherGuru->nama);
        // Baris daftar siswa tetap ringkas (email & telepon hanya muncul setelah klik tombol Detail)
        $listRes->assertDontSee((string) $this->siswaA->no_telepon);

        // 3. Halaman Detail Informasi Siswa (/guru/siswa/{student}) menampilkan semua informasi siswa secara Read-Only
        $detailRes = $this->actingAs($this->guru)->get(route('guru.students.show', $this->siswaA));
        $detailRes->assertOk();
        $detailRes->assertSee('Informasi &amp; Biodata Siswa PKL', false);
        $detailRes->assertSee('Data Hanya Baca (Read-Only)');
        $detailRes->assertSee($this->siswaA->nama);
        $detailRes->assertSee($this->siswaA->nomor_induk);
        $detailRes->assertSee($this->siswaA->kode_user);
        $detailRes->assertSee($this->siswaA->kelas);
        $detailRes->assertSee((string) $this->siswaA->perusahaan);
        $detailRes->assertSee((string) $this->siswaA->email);
        $detailRes->assertSee((string) $this->siswaA->no_telepon);
        $detailRes->assertDontSee('name="nama"', false);
        $detailRes->assertDontSee('name="no_telepon"', false);

        // 4. Halaman Rekap Laporan terpadu (/guru/rekap) memuat unduhan PDF & Excel keseluruhan maupun per siswa
        $rekapRes = $this->actingAs($this->guru)->get(route('guru.rekap'));
        $rekapRes->assertOk();
        $rekapRes->assertSee('Rekap Laporan Data &amp; Jurnal PKL', false);
        $rekapRes->assertSee(route('guru.export.pdf'), false);
        $rekapRes->assertSee(route('guru.export.excel'), false);
        $rekapRes->assertSee(route('guru.students.export.pdf', $this->siswaA), false);
        $rekapRes->assertSee(route('guru.students.export.excel', $this->siswaA), false);
        $rekapRes->assertDontSee($siswaOtherGuru->nama);

        // Anti-IDOR: Guru utama tidak boleh membuka halaman detail siswa yang dibimbing oleh Guru lain
        $this->actingAs($this->guru)
            ->get(route('guru.students.show', $siswaOtherGuru))
            ->assertForbidden();

        // Siswa tidak boleh membuka halaman detail siswa bimbingan guru
        $this->actingAs($this->siswaA)
            ->get(route('guru.students.show', $this->siswaA))
            ->assertForbidden();
    }

    public function test_guru_can_export_overall_and_per_student_pdf_and_excel_reports(): void
    {
        $otherGuru = User::create([
            'kode_user' => 'U97',
            'nomor_induk' => '19870707',
            'nama' => 'Ibu Ratna Sari, M.Pd.',
            'password' => 'guru777',
            'role' => User::ROLE_GURU,
            'kelas' => 'Pembimbing PKL',
            'perusahaan' => 'SMK Prakarya Internasional Bandung',
        ]);

        $foreignStudent = User::create([
            'kode_user' => 'U96',
            'nomor_induk' => '24258888',
            'nama' => 'Fajar Nugraha Asing',
            'password' => 'siswa888',
            'role' => User::ROLE_SISWA,
            'guru_pembimbing_id' => $otherGuru->id,
            'kelas' => 'XI TP 1',
            'perusahaan' => 'PT Pindad Bandung',
        ]);

        // 1. Ekspor PDF Keseluruhan
        $overallPdf = $this->actingAs($this->guru)->get(route('guru.export.pdf'));
        $overallPdf->assertOk();
        $this->assertSame('application/pdf', $overallPdf->headers->get('Content-Type'));
        $pdfContent = $overallPdf->getContent();
        $this->assertStringStartsWith('%PDF-1.4', (string) $pdfContent);
        $this->assertStringEndsWith('%%EOF', trim((string) $pdfContent));

        // 2. Ekspor Excel (.xlsx) Keseluruhan
        $overallXlsx = $this->actingAs($this->guru)->get(route('guru.export.excel'));
        $overallXlsx->assertOk();
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $overallXlsx->headers->get('Content-Type')
        );

        $tmpAll = tempnam(sys_get_temp_dir(), 'test_all_xlsx_');
        file_put_contents($tmpAll, $overallXlsx->getContent());
        $zipAll = new \ZipArchive();
        $this->assertTrue($zipAll->open($tmpAll) === true);
        $sheet1Xml = (string) $zipAll->getFromName('xl/worksheets/sheet1.xml');
        $sheet2Xml = (string) $zipAll->getFromName('xl/worksheets/sheet2.xml');
        $zipAll->close();
        @unlink($tmpAll);

        $this->assertStringContainsString($this->siswaA->nama, $sheet1Xml);
        $this->assertStringContainsString($this->siswaB->nama, $sheet1Xml);
        $this->assertStringNotContainsString($foreignStudent->nama, $sheet1Xml);
        $this->assertStringContainsString('PT Sarana Pactindo Bandung', $sheet2Xml);

        // 3. Ekspor PDF Per Siswa
        $studentPdf = $this->actingAs($this->guru)->get(route('guru.students.export.pdf', $this->siswaA));
        $studentPdf->assertOk();
        $this->assertSame('application/pdf', $studentPdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-1.4', (string) $studentPdf->getContent());
        $this->assertStringContainsString(
            $this->siswaA->nomor_induk,
            (string) $studentPdf->headers->get('Content-Disposition')
        );

        // 4. Ekspor Excel (.xlsx) Per Siswa
        $studentXlsx = $this->actingAs($this->guru)->get(route('guru.students.export.excel', $this->siswaA));
        $studentXlsx->assertOk();
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $studentXlsx->headers->get('Content-Type')
        );

        $tmpStudent = tempnam(sys_get_temp_dir(), 'test_stu_xlsx_');
        file_put_contents($tmpStudent, $studentXlsx->getContent());
        $zipStu = new \ZipArchive();
        $this->assertTrue($zipStu->open($tmpStudent) === true);
        $stuSheet1 = (string) $zipStu->getFromName('xl/worksheets/sheet1.xml');
        $stuSheet2 = (string) $zipStu->getFromName('xl/worksheets/sheet2.xml');
        $zipStu->close();
        @unlink($tmpStudent);

        $this->assertStringContainsString($this->siswaA->nama, $stuSheet1);
        $this->assertStringNotContainsString($this->siswaB->nama, $stuSheet1);
        $this->assertStringContainsString('crimping ulang 6 kabel UTP Cat6', $stuSheet2);

        // 5. Proteksi Anti-IDOR Ekspor Siswa milik Guru lain & RBAC Siswa
        $this->actingAs($this->guru)
            ->get(route('guru.students.export.pdf', $foreignStudent))
            ->assertForbidden();
        $this->actingAs($this->guru)
            ->get(route('guru.students.export.excel', $foreignStudent))
            ->assertForbidden();
        $this->actingAs($this->siswaA)
            ->get(route('guru.export.pdf'))
            ->assertForbidden();
    }

    public function test_login_rate_limiting_and_inactive_user_rejection(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'nomor_induk' => '24251001',
                'password' => 'salah-terus',
            ])->assertSessionHasErrors('nomor_induk');
        }

        // Percobaan ke-6 langsung ditahan oleh RateLimiter walaupun kata sandi benar
        $throttled = $this->post('/login', [
            'nomor_induk' => '24251001',
            'password' => 'siswa123',
        ]);
        $throttled->assertSessionHasErrors('nomor_induk');
        $this->assertGuest();

        // Akun dinonaktifkan -> tidak dapat login
        $this->siswaB->update(['is_active' => false]);
        $this->post('/login', [
            'nomor_induk' => '24251002',
            'password' => 'siswa456',
        ])->assertSessionHasErrors('nomor_induk');
        $this->assertGuest();
    }

    public function test_strict_guru_guidance_hides_unassigned_students_and_blocks_foreign_guru_photo_access(): void
    {
        $unassignedSiswa = User::create([
            'kode_user' => 'U50',
            'nomor_induk' => '24255050',
            'nama' => 'Siswa Belum Ada Pembimbing',
            'email' => 'unassigned@siswa.smk-pi.sch.id',
            'password' => 'siswa5050',
            'role' => User::ROLE_SISWA,
            'guru_pembimbing_id' => null,
            'kelas' => 'XI TITL 1',
            'perusahaan' => 'PT PLN Bandung',
        ]);

        // H3: Siswa yang belum ditugaskan guru pembimbing TIDAK bocor ke daftar guru
        $this->actingAs($this->guru)
            ->get(route('guru.students.index'))
            ->assertOk()
            ->assertDontSee($unassignedSiswa->nama);

        $this->actingAs($this->guru)
            ->get(route('guru.students.show', $unassignedSiswa))
            ->assertForbidden();

        // H4: Guru lain ditolak saat mengakses foto kegiatan & file tanda tangan milik siswa bimbingan Guru utama
        $otherGuru = User::create([
            'kode_user' => 'U51',
            'nomor_induk' => '19890505',
            'nama' => 'Guru Lain Penguji',
            'password' => 'guru5151',
            'role' => User::ROLE_GURU,
            'kelas' => 'Pembimbing PKL',
            'perusahaan' => 'SMK Prakarya Internasional Bandung',
        ]);

        $journalA = $this->journalService->createJournal($this->siswaA, [
            'tanggal' => '2026-12-06',
            'activities' => [
                [
                    'kategori' => 'Praktik Industri / PKL',
                    'jam_mulai' => '08:00',
                    'jam_selesai' => '15:00',
                    'uraian' => 'Pengujian isolasi akses berkas foto antar guru pembimbing',
                    'photo' => $this->fakePhoto('isolasi-guru.png'),
                ],
            ],
            'pemdis_name' => 'Budi Santoso',
            'signature_data' => self::VALID_PNG_SIG_1,
        ]);

        $photoPath = $journalA->current_activities->first()->photo_path;
        $sigPath = $journalA->signature_data;

        $this->actingAs($this->guru)
            ->get(route('media.activity-photo', ['path' => $photoPath]))
            ->assertOk();
        $this->actingAs($this->guru)
            ->get(route('media.signature', ['path' => $sigPath]))
            ->assertOk();

        $this->actingAs($otherGuru)
            ->get(route('media.activity-photo', ['path' => $photoPath]))
            ->assertForbidden();
        $this->actingAs($otherGuru)
            ->get(route('media.signature', ['path' => $sigPath]))
            ->assertForbidden();
    }

    public function test_admin_can_manage_users_assign_guru_reset_password_import_csv_and_export_reports(): void
    {
        // 1. Tambah siswa baru oleh Admin & tugaskan ke Guru utama
        $this->actingAs($this->admin)
            ->post(route('admin.users.store'), [
                'nomor_induk' => '24253001',
                'nama' => 'Gilang Ramadhan Baru',
                'role' => User::ROLE_SISWA,
                'kelas' => 'XI TP 2',
                'perusahaan' => 'PT Dirgantara Indonesia',
                'guru_pembimbing_id' => $this->guru->id,
                'email' => 'gilang.baru@siswa.smk-pi.sch.id',
                'no_telepon' => '081355553001',
                'password' => 'awal123',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $gilang = User::where('nomor_induk', '24253001')->firstOrFail();
        $this->assertSame($this->guru->id, $gilang->guru_pembimbing_id);

        // 2. Reset kata sandi oleh Admin (L7)
        $this->actingAs($this->admin)
            ->patch(route('admin.users.reset-password', $gilang), [
                'new_password' => 'resetbaru123',
                'new_password_confirmation' => 'resetbaru123',
            ])
            ->assertRedirect(route('admin.users.edit', $gilang));

        // 3. Impor CSV massal (1 Guru baru + 1 Siswa baru yang merujuk NIP Guru tersebut)
        $csvContent = implode("\r\n", [
            'nomor_induk;nama;role;kelas;perusahaan;nip_guru_pembimbing;email;no_telepon;password',
            '19901111;Pak Dadan Supardan, S.T.;GURU;Pembimbing PKL;SMK Prakarya Internasional Bandung;;dadan@smk-pi.sch.id;081299991111;guru123',
            '24253002;Putri Maharani CSV;SISWA;XI TKRO 1;PT Toyota Auto2000 Bandung;19901111;putri.csv@siswa.smk-pi.sch.id;081355553002;siswa123',
        ]);
        $csvFile = UploadedFile::fake()->createWithContent('angkatan-baru.csv', $csvContent);

        $this->actingAs($this->admin)
            ->post(route('admin.users.import'), ['csv_file' => $csvFile])
            ->assertRedirect(route('admin.users.index'));

        $pakDadan = User::where('nomor_induk', '19901111')->firstOrFail();
        $putriCsv = User::where('nomor_induk', '24253002')->firstOrFail();
        $this->assertSame($pakDadan->id, $putriCsv->guru_pembimbing_id);

        // 4. Ekspor PDF & Excel oleh Admin (M5) serta verifikasi gambar TTD tersemat di PDF (M4)
        $adminPdf = $this->actingAs($this->admin)->get(route('admin.export.pdf'));
        $adminPdf->assertOk();
        $this->assertSame('application/pdf', $adminPdf->headers->get('Content-Type'));
        $this->assertStringContainsString('/ImSig', (string) $adminPdf->getContent());

        $adminXlsx = $this->actingAs($this->admin)->get(route('admin.export.excel'));
        $adminXlsx->assertOk();
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $adminXlsx->headers->get('Content-Type')
        );
    }

    public function test_siswa_print_single_journal_and_uraian_label_and_inline_popup_zone(): void
    {
        // Verifikasi zona pop-up validasi berada tepat di area tombol Pratinjau & Minta TTD Pemdis
        $inputPage = $this->actingAs($this->siswaA)->get(route('siswa.journals.create'));
        $inputPage->assertOk();
        $inputPage->assertSee('inline-action-popup', false);
        $inputPage->assertSee('client-form-error-text', false);

        // Buat 1 jurnal baru pada akun siswaA yang sudah memiliki 2 jurnal bawaan seeder (total = 3)
        $newJournal = $this->journalService->createJournal($this->siswaA, [
            'tanggal' => '2026-12-08',
            'activities' => [
                [
                    'kategori' => 'Pengembangan Sistem',
                    'jam_mulai' => '08:00',
                    'jam_selesai' => '16:00',
                    'uraian' => 'Menguji fitur cetak satuan satu jurnal saja agar tidak tercetak tiga sekaligus.',
                    'kendala' => 'Tidak ada kendala berarti saat pengujian cetak satuan.',
                    'photo' => $this->fakePhoto('cetak-satuan.png'),
                ],
            ],
            'pemdis_name' => 'Budi Santoso',
            'signature_data' => self::VALID_PNG_SIG_1,
        ]);

        // Mode Cetak Satuan (?journal_id=...) hanya mencetak 1 jurnal tersebut & memuat label "Uraian Kegiatan:"
        $singlePrint = $this->actingAs($this->siswaA)
            ->get(route('siswa.journals.print', ['journal_id' => $newJournal->id]));
        $singlePrint->assertOk();
        $singlePrint->assertSee('LEMBAR JURNAL KEGIATAN HARIAN PRAKTIK KERJA LAPANGAN (PKL)');
        $singlePrint->assertSee('Uraian Kegiatan:');
        $singlePrint->assertSee('Kendala:');
        $singlePrint->assertSee('Menguji fitur cetak satuan satu jurnal saja');
        $singlePrint->assertDontSee('crimping ulang 6 kabel UTP Cat6');
    }

    public function test_pkl_geofence_attendance_and_selfie_anti_titip_absen_and_rbac(): void
    {
        // 0. Halaman absensi siswa tidak lagi menampilkan input teks manual Latitude/Longitude (hanya hidden input dari GPS perangkat)
        $attPageHtml = (string) $this->actingAs($this->siswaA)
            ->get(route('siswa.attendance.index'))
            ->assertOk()
            ->getContent();
        $this->assertStringContainsString('type="hidden" id="setup-lat" name="latitude"', $attPageHtml);
        $this->assertStringContainsString('type="hidden" id="setup-lng" name="longitude"', $attPageHtml);
        $this->assertStringNotContainsString('placeholder="Contoh: -6.938920"', $attPageHtml);

        // 1. Siswa menyimpan titik koordinat tempat PKL (contoh: -6.938920, 107.605610) -> otomatis terkunci
        $this->actingAs($this->siswaA)
            ->post(route('siswa.attendance.location'), [
                'latitude' => '-6.938920',
                'longitude' => '107.605610',
            ])
            ->assertRedirect(route('siswa.attendance.index'));

        $this->siswaA->refresh();
        $this->assertTrue($this->siswaA->isPklLocationLocked());

        // Percobaan ubah koordinat lagi oleh siswa wajib ditolak karena sudah terkunci
        $this->actingAs($this->siswaA)
            ->post(route('siswa.attendance.location'), [
                'latitude' => '-6.900000',
                'longitude' => '107.600000',
            ])
            ->assertSessionHasErrors('koordinat');

        // 2. Percobaan Absen Masuk dari luar radius area PKL (> 150 m, misal ~2.5 km jauhnya) wajib ditolak
        $this->actingAs($this->siswaA)
            ->post(route('siswa.attendance.check-in'), [
                'latitude' => '-6.916000',
                'longitude' => '107.605610',
                'selfie_photo' => UploadedFile::fake()->image('selfie-jauh.jpg', 320, 240),
            ])
            ->assertSessionHasErrors('lokasi');

        // 3. Percobaan Absen Masuk di dalam area PKL tetapi TANPA selfie wajah wajib ditolak
        $this->actingAs($this->siswaA)
            ->post(route('siswa.attendance.check-in'), [
                'latitude' => '-6.938950',
                'longitude' => '107.605630',
            ])
            ->assertSessionHasErrors('selfie');

        // 4. Absen Masuk di dalam area PKL (~4 meter) DENGAN foto selfie wajah berhasil
        $this->actingAs($this->siswaA)
            ->post(route('siswa.attendance.check-in'), [
                'latitude' => '-6.938950',
                'longitude' => '107.605630',
                'selfie_photo' => UploadedFile::fake()->image('selfie-masuk.jpg', 320, 240),
            ])
            ->assertRedirect(route('siswa.attendance.index'));

        // 5. Absen Keluar / Pulang di dalam area PKL DENGAN foto selfie wajah berhasil
        $this->actingAs($this->siswaA)
            ->post(route('siswa.attendance.check-out'), [
                'latitude' => '-6.938960',
                'longitude' => '107.605640',
                'selfie_photo' => UploadedFile::fake()->image('selfie-pulang.jpg', 320, 240),
            ])
            ->assertRedirect(route('siswa.attendance.index'));

        $att = $this->siswaA->attendances()->firstOrFail();
        $this->assertNotNull($att->check_in_at);
        $this->assertNotNull($att->check_out_at);
        $this->assertLessThanOrEqual(150, $att->check_in_distance_meters);

        // 6. Anti-IDOR foto selfie: Siswa lain & Guru lain ditolak (403), Guru pembimbing sendiri & Admin diizinkan (200)
        $this->actingAs($this->siswaB)
            ->get(route('media.attendance-selfie', ['path' => $att->check_in_selfie_path]))
            ->assertForbidden();

        $this->actingAs($this->guru)
            ->get(route('media.attendance-selfie', ['path' => $att->check_in_selfie_path]))
            ->assertOk();

        $this->actingAs($this->admin)
            ->get(route('media.attendance-selfie', ['path' => $att->check_in_selfie_path]))
            ->assertOk();
    }

    public function test_antislop_ui_semantics_theme_toggle_and_all_routes_render_cleanly(): void
    {
        // 1. Guest Login: theme toggle, high-priority logo, deferred JS, zero em-dashes
        $loginRes = $this->get(route('login'));
        $loginRes->assertOk();
        $loginHtml = (string) $loginRes->getContent();
        $this->assertStringContainsString('data-theme-toggle', $loginHtml);
        $this->assertStringContainsString('fetchpriority="high"', $loginHtml);
        $this->assertStringContainsString('defer></script>', $loginHtml);
        $this->assertStringNotContainsString('—', $loginHtml);
        $this->assertStringNotContainsString('&mdash;', $loginHtml);

        // 2. Seluruh layar utama Siswa: Dashboard, Absensi, Input (paired label for=), Riwayat, Detail, Cetak, Profil
        $siswaRoutes = [
            route('siswa.dashboard'),
            route('siswa.attendance.index'),
            route('siswa.journals.create'),
            route('siswa.journals.history'),
            route('siswa.journals.print'),
            route('profile.edit'),
        ];
        foreach ($siswaRoutes as $url) {
            $res = $this->actingAs($this->siswaA)->get($url);
            $res->assertOk();
            $html = (string) $res->getContent();
            $this->assertStringContainsString('data-theme-toggle', $html);
            $this->assertStringContainsString('id="modal-img-loading"', $html);
            $this->assertStringContainsString('id="modal-img-error"', $html);
            $this->assertStringNotContainsString('—', $html);
            $this->assertStringNotContainsString('&mdash;', $html);
        }

        $inputHtml = (string) $this->actingAs($this->siswaA)->get(route('siswa.journals.create'))->getContent();
        $this->assertStringContainsString('for="act-0-kategori"', $inputHtml);
        $this->assertStringContainsString('id="act-0-kategori"', $inputHtml);
        $this->assertStringContainsString('for="act-0-uraian"', $inputHtml);
        $this->assertStringContainsString('id="act-0-uraian"', $inputHtml);

        $profileHtml = (string) $this->actingAs($this->siswaA)->get(route('profile.edit'))->getContent();
        $this->assertStringContainsString('for="ro-nama"', $profileHtml);
        $this->assertStringContainsString('id="ro-nama"', $profileHtml);

        // 3. Seluruh layar utama Guru Pembimbing
        foreach ([route('guru.dashboard'), route('guru.students.index'), route('guru.students.show', $this->siswaA), route('guru.rekap')] as $url) {
            $res = $this->actingAs($this->guru)->get($url);
            $res->assertOk();
            $html = (string) $res->getContent();
            $this->assertStringNotContainsString('—', $html);
            $this->assertStringNotContainsString('&mdash;', $html);
        }

        // 4. Seluruh layar utama Administrator Hubin
        foreach ([route('admin.dashboard'), route('admin.users.index'), route('admin.users.create'), route('admin.rekap')] as $url) {
            $res = $this->actingAs($this->admin)->get($url);
            $res->assertOk();
            $html = (string) $res->getContent();
            $this->assertStringNotContainsString('—', $html);
            $this->assertStringNotContainsString('&mdash;', $html);
        }
    }

    public function test_server_side_draft_journal_lifecycle_and_isolation_from_guru_admin_and_print(): void
    {
        $today = now()->format('Y-m-d');

        // 1. Siswa menyimpan kegiatan pagi sebagai Draft TANPA foto & TANPA tanda tangan Pemdis
        $draftRes = $this->actingAs($this->siswaA)->post(route('siswa.journals.draft'), [
            'tanggal' => $today,
            'activities' => [
                [
                    'kategori' => 'Praktik Industri / PKL',
                    'jam_mulai' => '08:00',
                    'jam_selesai' => '11:30',
                    'uraian' => 'Pengecekan panel router ruang server pagi',
                    'kendala' => '',
                ],
            ],
        ]);

        $draft = Journal::query()
            ->where('user_id', $this->siswaA->id)
            ->where('status', Journal::STATUS_DRAFT)
            ->firstOrFail();

        $draftRes->assertRedirect(route('siswa.journals.create', ['draft' => $draft->id]));
        $this->assertNull($draft->signature_data);
        $this->assertNull($draft->signed_at);
        $this->assertCount(1, $draft->current_activities);

        // 2. Dashboard Siswa menampilkan status Draft Tersimpan & tombol Lanjutkan Draft Hari Ini
        $dashHtml = (string) $this->actingAs($this->siswaA)->get(route('siswa.dashboard'))->getContent();
        $this->assertStringContainsString('Draft Tersimpan', $dashHtml);
        $this->assertStringContainsString('Lanjutkan Draft Hari Ini', $dashHtml);

        // 3. Membuka /siswa/jurnal/input otomatis memuat ulang draft hari ini
        $autoResumeHtml = (string) $this->actingAs($this->siswaA)->get(route('siswa.journals.create'))->getContent();
        $this->assertStringContainsString('Pengecekan panel router ruang server pagi', $autoResumeHtml);
        $this->assertStringContainsString('value="' . $draft->id . '"', $autoResumeHtml);

        // 4. Draft siswa TIDAK BOLEH bocor ke antrean Guru Pembimbing, Audit Admin, maupun lembar Cetak A4
        $guruHtml = (string) $this->actingAs($this->guru)->get(route('guru.dashboard'))->getContent();
        $this->assertStringNotContainsString('Pengecekan panel router ruang server pagi', $guruHtml);

        $adminHtml = (string) $this->actingAs($this->admin)->get(route('admin.dashboard'))->getContent();
        $this->assertStringNotContainsString('Pengecekan panel router ruang server pagi', $adminHtml);

        $printHtml = (string) $this->actingAs($this->siswaA)->get(route('siswa.journals.print'))->getContent();
        $this->assertStringNotContainsString('Pengecekan panel router ruang server pagi', $printHtml);

        // 5. Sore hari siswa menambahkan kegiatan ke-2 + foto lalu meminta 1x TTD Pemdis -> Draft dipromosikan ke Menunggu_Guru
        $submitRes = $this->actingAs($this->siswaA)->post(route('siswa.journals.store'), [
            'draft_id' => $draft->id,
            'tanggal' => $today,
            'activities' => [
                [
                    'kategori' => 'Praktik Industri / PKL',
                    'jam_mulai' => '08:00',
                    'jam_selesai' => '11:30',
                    'uraian' => 'Pengecekan panel router ruang server pagi hingga tuntas',
                    'kendala' => '',
                    'photos' => [$this->fakePhoto('pagi.png')],
                ],
                [
                    'kategori' => Journal::ALLOWED_CATEGORIES[1],
                    'jam_mulai' => '13:00',
                    'jam_selesai' => '16:00',
                    'uraian' => 'Penggantian konektor RJ45 dan pengujian ping antar gedung',
                    'kendala' => 'Satu kabel cadangan perlu diganti',
                    'photos' => [$this->fakePhoto('sore.png')],
                ],
            ],
            'pemdis_name' => 'Ir. Hendra Wijaya',
            'signature_data' => self::VALID_PNG_SIG_1,
        ]);

        $submitRes->assertRedirect(route('siswa.dashboard'));

        $draft->refresh();
        $this->assertSame(Journal::STATUS_MENUNGGU_GURU, $draft->status);
        $this->assertSame('Ir. Hendra Wijaya', $draft->pemdis_name);
        $this->assertNotNull($draft->signature_data);
        $this->assertNotNull($draft->signed_at);
        $this->assertCount(2, $draft->current_activities);

        // Sekarang jurnal sudah terlihat di antrean Guru Pembimbing
        $guruAfterHtml = (string) $this->actingAs($this->guru)->get(route('guru.dashboard'))->getContent();
        $this->assertStringContainsString('Penggantian konektor RJ45 dan pengujian ping antar gedung', $guruAfterHtml);
    }

    public function test_opsi3_revision_locks_original_date_preserves_pemdis_signature_and_mobile_navbar_order(): void
    {
        $waitingJournal = Journal::query()
            ->where('user_id', $this->siswaA->id)
            ->where('status', Journal::STATUS_MENUNGGU_GURU)
            ->firstOrFail();

        $this->actingAs($this->guru)
            ->patch(route('guru.journals.revise', $waitingJournal), [
                'guru_note' => 'Mohon perjelas rincian teknis perbaikan perangkat jaringan.',
            ])
            ->assertRedirect();

        $revJournal = $waitingJournal->fresh(['activities']);

        $originalDate = $revJournal->tanggal->format('Y-m-d');
        $originalPemdis = $revJournal->pemdis_name;
        $originalSig = $revJournal->signature_data;
        $originalVersion = $revJournal->version;
        $existingPhoto = $revJournal->current_activities->firstOrFail()->all_photo_paths[0];

        // 1. Halaman edit revisi menampilkan tanggal readonly & tombol langsung Kirim Perbaikan ke Guru
        $editPageHtml = (string) $this->actingAs($this->siswaA)
            ->get(route('siswa.journals.create', ['edit' => $revJournal->id]))
            ->getContent();
        $this->assertStringContainsString('Kirim Perbaikan ke Guru', $editPageHtml);
        $this->assertStringContainsString('readonly', $editPageHtml);

        // 2. Siswa mengirim perbaikan TANPA TTD ulang Pemdis (signature_data kosong) dan mencoba mengubah tanggal -> tanggal tetap terkunci pada tanggal asli!
        $tamperedDate = '2099-01-01';
        $updateRes = $this->actingAs($this->siswaA)->put(route('siswa.journals.update', $revJournal), [
            'tanggal' => $tamperedDate,
            'reason' => 'Memperjelas rincian teknis perbaikan sesuai arahan Guru Pembimbing',
            'activities' => [
                [
                    'kategori' => Journal::ALLOWED_CATEGORIES[0],
                    'jam_mulai' => '08:00',
                    'jam_selesai' => '15:30',
                    'uraian' => 'Melakukan kalibrasi ulang perangkat jaringan dan dokumentasi port switch',
                    'kendala' => 'Tidak ada kendala lanjutan',
                    'existing_photo_paths' => [$existingPhoto],
                ],
            ],
            'signature_data' => '',
        ]);

        $updateRes->assertRedirect(route('siswa.dashboard'));

        $revJournal->refresh();
        $this->assertSame($originalDate, $revJournal->tanggal->format('Y-m-d'));
        $this->assertSame($originalPemdis, $revJournal->pemdis_name);
        $this->assertSame($originalSig, $revJournal->signature_data);
        $this->assertSame(Journal::STATUS_MENUNGGU_GURU, $revJournal->status);
        $this->assertSame($originalVersion + 1, $revJournal->version);

        $this->assertDatabaseHas('journal_revisions', [
            'journal_id' => $revJournal->id,
            'version_number' => $originalVersion,
            'action_type' => JournalRevision::ACTION_EDIT,
        ]);

        // 3. Verifikasi urutan Bottom Navbar Mobile Siswa: Dashboard -> Absen -> Input Jurnal -> Riwayat (tanpa Profil di navbar bawah)
        $dashHtml = (string) $this->actingAs($this->siswaA)->get(route('siswa.dashboard'))->getContent();
        $this->assertMatchesRegularExpression(
            '/<nav class="mobile-bottom-nav[^"]*"[^>]*>.*<span>Dashboard<\/span>.*<span>Absen<\/span>.*<span>Input Jurnal<\/span>.*<span>Riwayat<\/span>.*<\/nav>/s',
            $dashHtml
        );
        preg_match('/<nav class="mobile-bottom-nav[^"]*"[^>]*>(.*?)<\/nav>/s', $dashHtml, $navMatch);
        $this->assertNotEmpty($navMatch[1] ?? '');
        $this->assertStringNotContainsString('<span>Profil</span>', $navMatch[1]);
        // Profil tetap tersedia di pojok kanan atas
        $this->assertStringContainsString('id="profile-menu-btn"', $dashHtml);
    }
}
