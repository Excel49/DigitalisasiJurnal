<?php

namespace App\Http\Controllers;

use App\Models\Journal;
use App\Models\User;
use App\Services\JournalService;
use App\Support\PdfExporter;
use App\Support\XlsxExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class GuruJournalController extends Controller
{
    public function __construct(
        private readonly JournalService $journalService,
        private readonly PdfExporter $pdfExporter,
        private readonly XlsxExporter $xlsxExporter,
    ) {}

    public function dashboard(Request $request): View
    {
        $user = $request->user();
        $statusFilter = (string) $request->query('status', 'ALL');
        $search = (string) $request->query('search', '');
        $studentFilterRaw = $request->query('student_id', 'ALL');
        $selectedStudentId = ($studentFilterRaw !== 'ALL' && is_numeric($studentFilterRaw))
            ? (int) $studentFilterRaw
            : null;

        $students = User::query()
            ->where('role', User::ROLE_SISWA)
            ->where('guru_pembimbing_id', $user->id)
            ->orderBy('nama')
            ->get(['id', 'nama', 'nomor_induk']);

        $journalStats = $this->journalService->getJournalStats($user);
        $journals = $this->journalService->paginateActiveJournals($user, [
            'status' => $statusFilter,
            'search' => $search,
            'user_id' => $selectedStudentId ?? 'ALL',
        ], 15);

        $stats = [
            'students' => $students->count(),
            'total' => $journalStats['total'],
            'waiting' => $journalStats['waiting'],
            'approved' => $journalStats['approved'],
            'revision' => $journalStats['revision'],
        ];

        return view('guru.dashboard', [
            'user' => $user,
            'students' => $students,
            'selectedStudentId' => $selectedStudentId ? (string) $selectedStudentId : 'ALL',
            'stats' => $stats,
            'statusFilter' => $statusFilter,
            'search' => $search,
            'journals' => $journals,
        ]);
    }

    public function students(Request $request): View
    {
        $guru = $request->user();
        $search = (string) $request->query('search', '');
        $students = $this->journalService->getGuidedStudents($guru, $search);

        return view('guru.students', [
            'user' => $guru,
            'students' => $students,
            'search' => $search,
        ]);
    }

    public function rekap(Request $request): View
    {
        $guru = $request->user();
        $search = (string) $request->query('search', '');
        $students = $this->journalService->getGuidedStudents($guru, $search);
        $journalStats = $this->journalService->getJournalStats($guru);

        $stats = [
            'students' => User::query()
                ->where('role', User::ROLE_SISWA)
                ->where('guru_pembimbing_id', $guru->id)
                ->count(),
            'total' => $journalStats['total'],
            'approved' => $journalStats['approved'],
            'waiting' => $journalStats['waiting'],
            'revision' => $journalStats['revision'],
        ];

        return view('guru.rekap', [
            'user' => $guru,
            'students' => $students,
            'stats' => $stats,
            'search' => $search,
        ]);
    }

    public function showStudent(Request $request, User $student): View
    {
        $guru = $request->user();
        $student = $this->journalService->getGuidedStudentDetail($guru, $student);
        $statusFilter = (string) $request->query('status', 'ALL');

        $journalStats = $this->journalService->getJournalStats($guru, $student->id);
        $allStudentJournals = $this->journalService->getActiveJournals($guru, [
            'user_id' => $student->id,
        ]);
        $filteredJournals = $this->journalService->paginateActiveJournals($guru, [
            'user_id' => $student->id,
            'status' => $statusFilter,
        ], 15);

        $totalActivities = $allStudentJournals->sum(
            fn (Journal $j) => $j->current_activities->count()
        );
        $totalPhotos = $allStudentJournals->sum(
            fn (Journal $j) => $j->total_photos_count
        );

        $studentAttendances = $student->attendances()
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $studentStats = [
            'total' => $journalStats['total'],
            'waiting' => $journalStats['waiting'],
            'approved' => $journalStats['approved'],
            'revision' => $journalStats['revision'],
            'activities' => $totalActivities,
            'photos' => $totalPhotos,
            'attendances_count' => $student->attendances()->whereNotNull('check_in_at')->count(),
            'latest_pemdis' => $allStudentJournals->first()?->pemdis_name,
            'last_date' => $allStudentJournals->first()?->tanggal?->format('d/m/Y'),
        ];

        return view('guru.student-show', [
            'user' => $guru,
            'student' => $student,
            'studentStats' => $studentStats,
            'statusFilter' => $statusFilter,
            'journals' => $filteredJournals,
            'attendances' => $studentAttendances,
        ]);
    }

    public function exportOverallPdf(Request $request): Response
    {
        $guru = $request->user();
        $students = $this->journalService->getGuidedStudents($guru);
        $journals = $this->journalService->getActiveJournals($guru);

        $pdfBytes = $this->pdfExporter->buildOverallPdf($guru, $students, $journals);
        $filename = 'rekap-keseluruhan-jurnal-pkl-' . now()->format('Y-m-d') . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportOverallExcel(Request $request): Response
    {
        $guru = $request->user();
        $students = $this->journalService->getGuidedStudents($guru);
        $journals = $this->journalService->getActiveJournals($guru);

        $xlsxBytes = $this->xlsxExporter->buildOverallWorkbook($guru, $students, $journals);
        $filename = 'rekap-keseluruhan-jurnal-pkl-' . now()->format('Y-m-d') . '.xlsx';

        return response($xlsxBytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportStudentPdf(Request $request, User $student): Response
    {
        $guru = $request->user();
        $student = $this->journalService->getGuidedStudentDetail($guru, $student);
        $journals = $this->journalService->getActiveJournals($guru, [
            'user_id' => $student->id,
        ]);

        $pdfBytes = $this->pdfExporter->buildStudentPdf($guru, $student, $journals);
        $slug = Str::slug($student->nama) ?: 'siswa';
        $filename = "jurnal-pkl-{$student->nomor_induk}-{$slug}-" . now()->format('Y-m-d') . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function exportStudentExcel(Request $request, User $student): Response
    {
        $guru = $request->user();
        $student = $this->journalService->getGuidedStudentDetail($guru, $student);
        $journals = $this->journalService->getActiveJournals($guru, [
            'user_id' => $student->id,
        ]);

        $xlsxBytes = $this->xlsxExporter->buildStudentWorkbook($guru, $student, $journals);
        $slug = Str::slug($student->nama) ?: 'siswa';
        $filename = "jurnal-pkl-{$student->nomor_induk}-{$slug}-" . now()->format('Y-m-d') . '.xlsx';

        return response($xlsxBytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    public function approve(Request $request, Journal $journal): RedirectResponse
    {
        $this->journalService->approveJournal(
            $request->user(),
            $journal,
            $request->input('guru_note')
        );

        if ($request->filled('return_student')) {
            return redirect()
                ->route('guru.students.show', array_filter([
                    'student' => (int) $request->query('return_student'),
                    'status' => $request->query('status'),
                ]))
                ->with('status_message', 'Jurnal berhasil disetujui final.');
        }

        return redirect()->route('guru.dashboard', $request->only(['status', 'search', 'student_id']))
            ->with('status_message', 'Jurnal berhasil disetujui final.');
    }

    public function revise(Request $request, Journal $journal): RedirectResponse
    {
        $this->journalService->requestRevision(
            $request->user(),
            $journal,
            (string) $request->input('guru_note', '')
        );

        if ($request->filled('return_student')) {
            return redirect()
                ->route('guru.students.show', array_filter([
                    'student' => (int) $request->query('return_student'),
                    'status' => $request->query('status'),
                ]))
                ->with('status_message', 'Permintaan revisi telah dikirim ke siswa.');
        }

        return redirect()->route('guru.dashboard', $request->only(['status', 'search', 'student_id']))
            ->with('status_message', 'Permintaan revisi telah dikirim ke siswa.');
    }
}
