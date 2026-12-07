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

        // Snapshot versi 1 menyimpan kegiatan lama beserta photo_path lama & TTD lama
        $rev = JournalRevision::where('journal_id', $created->id)->first();
        $this->assertNotNull($rev);
        $this->assertSame('EDIT', $rev->action_type);
        $this->assertSame(1, $rev->version_number);
        $this->assertCount(1, $rev->snapshot['activities']);
        $this->assertSame($oldPhotoPath, $rev->snapshot['activities'][0]['photo_path']);
        $this->assertSame(self::VALID_PNG_SIG_1, $rev->snapshot['signature_data']);
        Storage::disk('public')->assertExists($oldPhotoPath);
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

        // Dashboard Guru utama menampilkan daftar siswa bimbingannya (Rizky & Siti) tetapi TIDAK menampilkan siswa milik Guru lain
        $dashRes = $this->actingAs($this->guru)->get(route('guru.dashboard'));
        $dashRes->assertOk();
        $dashRes->assertSee('Daftar Siswa Bimbingan PKL');
        $dashRes->assertSee($this->siswaA->nama);
        $dashRes->assertSee($this->siswaA->perusahaan);
        $dashRes->assertSee((string) $this->siswaA->email);
        $dashRes->assertSee((string) $this->siswaA->no_telepon);
        $dashRes->assertSee($this->siswaB->nama);
        $dashRes->assertDontSee($siswaOtherGuru->nama);

        // Halaman detail siswa bimbingan menampilkan data lengkap siswa & jurnalnya
        $detailRes = $this->actingAs($this->guru)->get(route('guru.students.show', $this->siswaA));
        $detailRes->assertOk();
        $detailRes->assertSee('Informasi &amp; Biodata Siswa PKL', false);
        $detailRes->assertSee($this->siswaA->nama);
        $detailRes->assertSee($this->siswaA->nomor_induk);
        $detailRes->assertSee($this->siswaA->kelas);
        $detailRes->assertSee((string) $this->siswaA->perusahaan);
        $detailRes->assertSee((string) $this->siswaA->email);
        $detailRes->assertSee((string) $this->siswaA->no_telepon);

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
}
