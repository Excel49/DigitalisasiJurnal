<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiswaAttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $todayStr = now()->format('Y-m-d');

        $todayAttendance = Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('tanggal', $todayStr)
            ->first();

        $attendances = Attendance::query()
            ->where('user_id', $user->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $totalHadir = Attendance::query()
            ->where('user_id', $user->id)
            ->whereNotNull('check_in_at')
            ->count();

        $totalLengkap = Attendance::query()
            ->where('user_id', $user->id)
            ->whereNotNull('check_in_at')
            ->whereNotNull('check_out_at')
            ->count();

        return view('siswa.attendance', [
            'user' => $user,
            'todayAttendance' => $todayAttendance,
            'attendances' => $attendances,
            'stats' => [
                'hadir' => $totalHadir,
                'lengkap' => $totalLengkap,
                'radius' => $user->pkl_radius_meters ?: AttendanceService::DEFAULT_RADIUS_METERS,
            ],
        ]);
    }

    public function saveLocation(Request $request): RedirectResponse
    {
        $this->attendanceService->saveStudentPklLocation($request->user(), $request->all());

        return redirect()
            ->route('siswa.attendance.index')
            ->with('status_message', 'Titik koordinat tempat PKL berhasil disimpan dan dikunci. Sekarang Anda dapat melakukan Absen Masuk & Keluar di area PKL.');
    }

    public function checkIn(Request $request): RedirectResponse
    {
        $attendance = $this->attendanceService->recordAttendance($request->user(), 'check_in', $request->all());

        return redirect()
            ->route('siswa.attendance.index')
            ->with(
                'status_message',
                'Absen Masuk berhasil tercatat pada ' . $attendance->check_in_at->format('H:i') . ' WIB (jarak ' . $attendance->check_in_distance_meters . ' m dari titik PKL).'
            );
    }

    public function checkOut(Request $request): RedirectResponse
    {
        $attendance = $this->attendanceService->recordAttendance($request->user(), 'check_out', $request->all());

        return redirect()
            ->route('siswa.attendance.index')
            ->with(
                'status_message',
                'Absen Keluar / Pulang berhasil tercatat pada ' . $attendance->check_out_at->format('H:i') . ' WIB (jarak ' . $attendance->check_out_distance_meters . ' m dari titik PKL).'
            );
    }
}
