<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\AttendanceSession;
use App\Models\ClassSchedule;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use App\Notifications\RegistrationConfirmedNotification;
use App\Support\NumberGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SchoolApiController extends Controller
{
    private const ATTENDED = "SUM(attendances.status IN ('Present','Late'))";

    private function attendanceBase(User $user)
    {
        return Attendance::query()
            ->join('attendance_sessions as s', 's.id', '=', 'attendances.session_id')
            ->join('class_schedules as c', 'c.id', '=', 's.schedule_id')
            ->join('students as st', 'st.id', '=', 'attendances.student_id')
            ->when($user->role === 'teacher', fn ($q) => $q->where('c.teacher_id', $user->teacher?->id ?? 0));
    }

    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();
        $today = now()->toDateString();

        if ($user->role === 'teacher') {
            $teacherId = $user->teacher?->id ?? 0;
            $sectionIds = ClassSchedule::where('teacher_id', $teacherId)->pluck('section_id')->unique();
            $counts = [
                'My schedules' => ClassSchedule::where('teacher_id', $teacherId)->count(),
                'My sections' => $sectionIds->count(),
                'My students' => Student::whereIn('section_id', $sectionIds)->count(),
            ];
        } else {
            $counts = [
                'Sections' => Section::count(),
                'Students' => Student::count(),
                'Teachers' => Teacher::count(),
                'Subjects' => Subject::count(),
                'Schedules' => ClassSchedule::count(),
                'Attendance records' => Attendance::count(),
            ];
        }

        $todayCounts = $this->attendanceBase($user)
            ->whereDate('s.session_date', $today)
            ->selectRaw('attendances.status as status, COUNT(*) as n')
            ->groupBy('attendances.status')
            ->pluck('n', 'status');

        $sessionsToday = AttendanceSession::whereDate('session_date', $today)
            ->when($user->role === 'teacher', fn ($q) => $q->whereHas(
                'schedule',
                fn ($s) => $s->where('teacher_id', $user->teacher?->id ?? 0),
            ))->count();

        $trend = $this->attendanceBase($user)
            ->whereDate('s.session_date', '>=', now()->subDays(6)->toDateString())
            ->selectRaw('s.session_date as d, COUNT(*) as total, '.self::ATTENDED.' as attended')
            ->groupBy('s.session_date')->orderBy('s.session_date')->get()
            ->map(fn ($r) => [
                'date' => (string) $r->d,
                'total' => (int) $r->total,
                'rate' => $r->total ? round($r->attended / $r->total * 100, 1) : 0,
            ]);

        $overall = $this->attendanceBase($user)
            ->whereDate('s.session_date', '>=', now()->subDays(29)->toDateString())
            ->selectRaw('COUNT(*) as total, '.self::ATTENDED.' as attended')->first();

        $recentActivity = AttendanceLog::with(['attendance.student', 'attendance.session.schedule.subject'])
            ->when($user->role === 'teacher', fn ($q) => $q->whereHas(
                'attendance.session.schedule',
                fn ($s) => $s->where('teacher_id', $user->teacher?->id ?? 0),
            ))
            ->latest('created_at')->limit(5)->get()
            ->map(fn ($log) => [
                'id' => $log->id,
                'action' => $log->action,
                'student' => $log->attendance?->student
                    ? "{$log->attendance->student->first_name} {$log->attendance->student->last_name}"
                    : 'Student',
                'subject' => $log->attendance?->session?->schedule?->subject?->subject_name ?? 'Class',
                'status' => $log->new_status,
                'when' => $log->created_at?->diffForHumans() ?? '',
            ]);

        $upcomingClasses = ClassSchedule::with(['subject:id,subject_name', 'section:id,section_name'])
            ->where('day', now()->englishDayOfWeek)
            ->when($user->role === 'teacher', fn ($q) => $q->where('teacher_id', $user->teacher?->id ?? 0))
            ->orderBy('start_time')->limit(5)->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'subject' => $c->subject?->subject_name ?? 'Subject',
                'section' => $c->section?->section_name ?? 'Section',
                'time' => substr((string) $c->start_time, 0, 5).' - '.substr((string) $c->end_time, 0, 5),
                'room' => $c->room,
            ]);

        return response()->json([
            'counts' => $counts,
            'today' => $todayCounts,
            'sessionsToday' => $sessionsToday,
            'rate30' => $overall && $overall->total ? round($overall->attended / $overall->total * 100, 1) : null,
            'trend' => $trend,
            'recentActivity' => $recentActivity,
            'upcomingClasses' => $upcomingClasses,
        ]);
    }

    public function myAttendance(Request $request): JsonResponse
    {
        $student = $request->user()->student;
        $records = collect();
        $classes = collect();

        if ($student) {
            $records = Attendance::with('session.schedule.subject')
                ->where('student_id', $student->id)->get()
                ->sortByDesc(fn ($a) => $a->session->session_date)->values()
                ->map(fn ($a) => [
                    'id' => $a->id,
                    'date' => $a->session->session_date->toDateString(),
                    'subject' => $a->session->schedule->subject->subject_name,
                    'status' => $a->status,
                    'schedule_id' => $a->session->schedule_id,
                ]);

            $byScheduleStatus = $records->groupBy('schedule_id');

            $classes = ClassSchedule::with(['subject', 'teacher'])
                ->where('section_id', $student->section_id)
                ->orderBy('day')->orderBy('start_time')->get()
                ->map(function ($s) use ($byScheduleStatus) {
                    $counts = ($byScheduleStatus[$s->id] ?? collect())->countBy('status');

                    return [
                        'id' => $s->id,
                        'subject' => $s->subject->subject_name,
                        'code' => $s->subject->subject_code,
                        'teacher' => "{$s->teacher->first_name} {$s->teacher->last_name}",
                        'day' => $s->day,
                        'time' => substr($s->start_time, 0, 5).' - '.substr($s->end_time, 0, 5),
                        'room' => $s->room,
                        'present' => $counts['Present'] ?? 0,
                        'absent' => $counts['Absent'] ?? 0,
                        'late' => $counts['Late'] ?? 0,
                        'excused' => $counts['Excused'] ?? 0,
                    ];
                });
        }

        return response()->json([
            'linked' => (bool) $student,
            'student' => $student ? "{$student->last_name}, {$student->first_name}" : null,
            'section' => $student?->section?->section_name,
            'summary' => $records->countBy('status'),
            'classes' => $classes,
            'records' => $records,
        ]);
    }

    public function students(Request $request): JsonResponse
    {
        $user = $request->user();
        $isTeacher = $user->role === 'teacher';
        $sectionIds = $isTeacher
            ? ClassSchedule::where('teacher_id', $user->teacher?->id ?? 0)->pluck('section_id')->unique()
            : collect();

        return response()->json([
            'students' => Student::with('section:id,section_name')
                ->where('is_active', true)
                ->when($isTeacher, fn ($q) => $q->whereIn('section_id', $sectionIds))
                ->orderBy('last_name')->orderBy('first_name')->get(),
            'sections' => Section::orderBy('section_name')
                ->when($isTeacher, fn ($q) => $q->whereIn('id', $sectionIds))
                ->get(['id', 'section_name']),
        ]);
    }

    public function storeStudent(Request $request): JsonResponse
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'gender' => 'nullable|in:Male,Female,Other',
            'section_id' => 'required|exists:sections,id',
            'email' => 'nullable|email|max:150|unique:users,email',
        ]);

        $password = ! empty($data['email']) ? NumberGenerator::password() : null;

        $user = DB::transaction(function () use ($data, $password): ?User {
            $createdUser = null;

            if ($password) {
                $createdUser = User::create([
                    'name' => "{$data['first_name']} {$data['last_name']}",
                    'email' => $data['email'],
                    'password' => $password,
                    'role' => 'student',
                    'must_change_password' => true,
                ]);
            }

            Student::create([
                'student_number' => NumberGenerator::student(),
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'gender' => $data['gender'] ?? null,
                'section_id' => $data['section_id'],
                'user_id' => $createdUser?->id,
            ]);

            return $createdUser;
        });

        $emailSent = $user && $password
            ? $this->sendCredentials($user, $password, 'Your Student Account Credentials', 'Your student account has been created by an administrator.')
            : false;

        return response()->json([
            'email_sent' => $emailSent,
            'generated' => $password ? [
                'name' => "{$data['first_name']} {$data['last_name']}",
                'email' => $data['email'],
                'password' => $password,
            ] : null,
        ], 201);
    }

    public function updateStudentSection(Request $request, Student $student): JsonResponse
    {
        $data = $request->validate([
            'section_id' => 'nullable|exists:sections,id',
        ]);

        $student->update(['section_id' => $data['section_id'] ?? null]);

        return response()->json(['ok' => true]);
    }

    public function createStudentLogin(Request $request, Student $student): JsonResponse
    {
        if ($student->user_id) {
            throw ValidationException::withMessages(['login' => ['This student already has a login.']]);
        }

        $data = $request->validate([
            'email' => 'required|email|max:150|unique:users,email',
        ]);

        $password = NumberGenerator::password();

        $user = DB::transaction(function () use ($data, $student, $password): User {
            $user = User::create([
                'name' => "{$student->first_name} {$student->last_name}",
                'email' => $data['email'],
                'password' => $password,
                'role' => 'student',
                'must_change_password' => true,
            ]);

            $student->update(['user_id' => $user->id]);

            return $user;
        });

        $emailSent = $this->sendCredentials($user, $password, 'Your Student Account Credentials', 'Your student login has been created by an administrator.');

        return response()->json([
            'email_sent' => $emailSent,
            'generated' => [
                'name' => "{$student->first_name} {$student->last_name}",
                'email' => $data['email'],
                'password' => $password,
            ],
        ]);
    }

    public function destroyStudent(Student $student): JsonResponse
    {
        DB::transaction(function () use ($student): void {
            $student->update(['is_active' => false]);
            $student->user?->update(['is_active' => false]);
            $student->user?->tokens()->delete();
        });

        return response()->json(['ok' => true]);
    }

    public function attendance(Request $request): JsonResponse
    {
        $user = $request->user();
        $schedules = ClassSchedule::with(['subject', 'section'])
            ->when($user->role === 'teacher', fn ($q) => $q->where('teacher_id', $user->teacher?->id ?? 0))
            ->get()->map(fn ($s) => [
                'id' => $s->id,
                'day' => $s->day,
                'label' => "{$s->section->section_name} | {$s->subject->subject_name} | {$s->day} ".substr($s->start_time, 0, 5),
            ]);

        $date = $request->query('date', now()->toDateString());
        $scheduleId = $request->query('schedule_id');
        $students = [];

        if ($scheduleId) {
            $schedule = ClassSchedule::findOrFail($scheduleId);

            if ($user->role === 'teacher' && $schedule->teacher_id !== $user->teacher?->id) {
                abort(403);
            }

            $session = AttendanceSession::where('schedule_id', $schedule->id)
                ->whereDate('session_date', $date)->first();
            $existing = $session
                ? $session->attendances()->pluck('status', 'student_id')
                : collect();

            $students = Student::where('section_id', $schedule->section_id)
                ->where('is_active', true)
                ->orderBy('last_name')->orderBy('first_name')->get()
                ->map(fn ($st) => [
                    'id' => $st->id,
                    'student_number' => $st->student_number,
                    'name' => "{$st->last_name}, {$st->first_name}",
                    'status' => $existing[$st->id] ?? null,
                ]);
        }

        return response()->json([
            'schedules' => $schedules,
            'students' => $students,
            'filters' => ['schedule_id' => $scheduleId ? (int) $scheduleId : null, 'date' => $date],
        ]);
    }

    public function saveAttendance(Request $request): JsonResponse
    {
        $data = $request->validate([
            'schedule_id' => 'required|exists:class_schedules,id',
            'date' => 'required|date',
            'reason' => 'nullable|string|max:255',
            'records' => 'required|array|min:1',
            'records.*.student_id' => 'required|exists:students,id',
            'records.*.status' => 'required|in:Present,Absent,Late,Excused,Incomplete',
        ]);

        $user = $request->user();
        $schedule = ClassSchedule::findOrFail($data['schedule_id']);

        if (Carbon::parse($data['date'])->englishDayOfWeek !== $schedule->day) {
            throw ValidationException::withMessages([
                'attendance' => ["This class is scheduled on {$schedule->day}. {$data['date']} is a ".Carbon::parse($data['date'])->englishDayOfWeek.'.'],
            ]);
        }

        if (Carbon::parse($data['date'])->isFuture()) {
            throw ValidationException::withMessages(['attendance' => ['You cannot take attendance for a future date.']]);
        }

        if ($user->role === 'teacher' && $schedule->teacher_id !== $user->teacher?->id) {
            abort(403);
        }

        $validIds = Student::where('section_id', $schedule->section_id)->pluck('id');
        if (collect($data['records'])->pluck('student_id')->diff($validIds)->isNotEmpty()) {
            throw ValidationException::withMessages(['attendance' => ['Some students do not belong to this section.']]);
        }

        $session = AttendanceSession::where('schedule_id', $schedule->id)
            ->whereDate('session_date', $data['date'])->first();
        $existing = $session ? $session->attendances()->get()->keyBy('student_id') : collect();

        $changed = collect($data['records'])->filter(
            fn ($r) => isset($existing[$r['student_id']]) && $existing[$r['student_id']]->status !== $r['status']
        );

        if ($changed->isNotEmpty()) {
            $tooOld = Carbon::parse($data['date'])->lt(now()->subDays(7)->startOfDay());

            if ($user->role === 'teacher' && $tooOld) {
                throw ValidationException::withMessages([
                    'attendance' => ['Teachers can only edit attendance within 7 days. Please ask the admin.'],
                ]);
            }

            if (blank($data['reason'] ?? null)) {
                throw ValidationException::withMessages(['reason' => ['A reason is required when changing existing attendance.']]);
            }
        }

        DB::transaction(function () use ($data, $user, $schedule, $session, $existing): void {
            $session ??= AttendanceSession::create([
                'schedule_id' => $schedule->id,
                'session_date' => $data['date'],
                'created_by' => $user->id,
            ]);

            foreach ($data['records'] as $row) {
                $attendance = $existing[$row['student_id']] ?? null;

                if (! $attendance) {
                    $attendance = Attendance::create([
                        'student_id' => $row['student_id'],
                        'session_id' => $session->id,
                        'status' => $row['status'],
                    ]);

                    AttendanceLog::create([
                        'attendance_id' => $attendance->id,
                        'changed_by' => $user->id,
                        'action' => 'created',
                        'new_status' => $row['status'],
                    ]);
                } elseif ($attendance->status !== $row['status']) {
                    $old = $attendance->status;

                    $attendance->update([
                        'status' => $row['status'],
                        'edited_by' => $user->id,
                        'edited_at' => now(),
                    ]);

                    AttendanceLog::create([
                        'attendance_id' => $attendance->id,
                        'changed_by' => $user->id,
                        'action' => 'updated',
                        'old_status' => $old,
                        'new_status' => $row['status'],
                        'reason' => $data['reason'],
                    ]);
                }
            }
        });

        return response()->json(['ok' => true]);
    }

    public function records(Request $request): JsonResponse
    {
        $user = $request->user();

        $records = Attendance::with(['student', 'editor:id,name', 'session.schedule.subject'])
            ->when($user->role === 'teacher', fn ($q) => $q->whereHas(
                'session.schedule',
                fn ($s) => $s->where('teacher_id', $user->teacher?->id ?? 0),
            ))
            ->latest('id')->limit(200)->get()->map(fn ($a) => [
                'id' => $a->id,
                'date' => $a->session->session_date->toDateString(),
                'student' => "{$a->student->last_name}, {$a->student->first_name}",
                'subject' => $a->session->schedule->subject->subject_name,
                'status' => $a->status,
                'edited' => (bool) $a->edited_at,
                'edited_by' => $a->editor?->name,
                'edited_at' => $a->edited_at?->format('Y-m-d H:i'),
            ]);

        return response()->json(['records' => $records]);
    }

    public function auditLog(): JsonResponse
    {
        $logs = AttendanceLog::with(['user:id,name', 'attendance.student', 'attendance.session.schedule.subject'])
            ->where('action', 'updated')
            ->latest()->limit(300)->get()
            ->map(fn ($l) => [
                'id' => $l->id,
                'when' => $l->created_at->format('Y-m-d H:i'),
                'who' => $l->user?->name,
                'action' => $l->action,
                'student' => "{$l->attendance->student->last_name}, {$l->attendance->student->first_name}",
                'subject' => $l->attendance->session->schedule->subject->subject_name,
                'date' => $l->attendance->session->session_date->toDateString(),
                'old_status' => $l->old_status,
                'new_status' => $l->new_status,
                'reason' => $l->reason,
            ]);

        return response()->json(['logs' => $logs]);
    }

    private function reportRows(Request $request)
    {
        return $this->attendanceBase($request->user())
            ->when($request->filled('section_id'), fn ($q) => $q->where('c.section_id', $request->input('section_id')))
            ->when($request->filled('subject_id'), fn ($q) => $q->where('c.subject_id', $request->input('subject_id')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('s.session_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('s.session_date', '<=', $request->input('to')))
            ->groupBy('st.id', 'st.student_number', 'st.first_name', 'st.last_name')
            ->selectRaw(
                "st.id, st.student_number, st.first_name, st.last_name,
                 SUM(attendances.status = 'Present') as present,
                 SUM(attendances.status = 'Absent') as absent,
                 SUM(attendances.status = 'Late') as late,
                 SUM(attendances.status = 'Excused') as excused,
                 COUNT(*) as total"
            )
            ->orderBy('st.last_name')->orderBy('st.first_name')
            ->get()
            ->map(function ($r) {
                $total = (int) $r->total;

                return [
                    'id' => $r->id,
                    'student_number' => $r->student_number,
                    'name' => "{$r->last_name}, {$r->first_name}",
                    'present' => (int) $r->present,
                    'absent' => (int) $r->absent,
                    'late' => (int) $r->late,
                    'excused' => (int) $r->excused,
                    'total' => $total,
                    'rate' => $total ? round(((int) $r->present + (int) $r->late) / $total * 100, 1) : 0,
                ];
            });
    }

    public function reports(Request $request): JsonResponse
    {
        $user = $request->user();
        $teacherId = $user->teacher?->id ?? 0;
        $isTeacher = $user->role === 'teacher';

        return response()->json([
            'rows' => $this->reportRows($request),
            'sections' => Section::orderBy('section_name')
                ->when($isTeacher, fn ($q) => $q->whereIn(
                    'id',
                    ClassSchedule::where('teacher_id', $teacherId)->select('section_id'),
                ))
                ->get(['id', 'section_name']),
            'subjects' => Subject::orderBy('subject_name')
                ->when($isTeacher, fn ($q) => $q->whereIn(
                    'id',
                    ClassSchedule::where('teacher_id', $teacherId)->select('subject_id'),
                ))
                ->get(['id', 'subject_name']),
            'filters' => [
                'section_id' => $request->filled('section_id') ? (int) $request->input('section_id') : null,
                'subject_id' => $request->filled('subject_id') ? (int) $request->input('subject_id') : null,
                'from' => $request->input('from'),
                'to' => $request->input('to'),
            ],
        ]);
    }

    public function exportReports(Request $request): StreamedResponse
    {
        $rows = $this->reportRows($request);

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Student no.', 'Name', 'Present', 'Absent', 'Late', 'Excused', 'Total', 'Rate %']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $this->safeCsvCell($r['student_number']),
                    $this->safeCsvCell($r['name']),
                    $r['present'],
                    $r['absent'],
                    $r['late'],
                    $r['excused'],
                    $r['total'],
                    $r['rate'],
                ]);
            }
            fclose($out);
        }, 'attendance-report-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    public function setup(): JsonResponse
    {
        return response()->json([
            'sections' => Section::orderBy('section_name')->get(),
            'teachers' => Teacher::with('user:id,email')->where('is_active', true)->orderBy('last_name')->get(),
        ]);
    }

    public function storeSection(Request $request): JsonResponse
    {
        $data = $request->validate([
            'section_name' => 'required|string|max:100',
            'year_level' => 'required|string|max:50',
            'school_year' => 'required|string|max:20',
        ]);

        Section::create($data);

        return response()->json(['ok' => true], 201);
    }

    public function storeTeacher(Request $request): JsonResponse
    {
        $data = $request->validate([
            'first_name' => 'required|string|max:100',
            'last_name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
        ]);

        $password = NumberGenerator::password();

        $user = DB::transaction(function () use ($data, $password): User {
            $user = User::create([
                'name' => "{$data['first_name']} {$data['last_name']}",
                'email' => $data['email'],
                'password' => $password,
                'role' => 'teacher',
                'must_change_password' => true,
            ]);

            Teacher::create([
                'employee_number' => NumberGenerator::teacher(),
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'user_id' => $user->id,
            ]);

            return $user;
        });

        $emailSent = $this->sendCredentials($user, $password, 'Your Teacher Account Credentials', 'Your teacher account has been created by an administrator.');

        return response()->json([
            'email_sent' => $emailSent,
            'generated' => [
                'name' => "{$data['first_name']} {$data['last_name']}",
                'email' => $data['email'],
                'password' => $password,
            ],
        ], 201);
    }

    public function destroyTeacher(Teacher $teacher): JsonResponse
    {
        DB::transaction(function () use ($teacher): void {
            $teacher->update(['is_active' => false]);
            $teacher->user?->update(['is_active' => false]);
            $teacher->user?->tokens()->delete();
        });

        return response()->json(['ok' => true]);
    }

    public function subjects(): JsonResponse
    {
        return response()->json([
            'subjects' => Subject::withCount('schedules')->orderBy('subject_name')->get(),
        ]);
    }

    public function storeSubject(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject_code' => 'required|string|max:50|unique:subjects,subject_code',
            'subject_name' => 'required|string|max:150',
            'units' => 'required|numeric|min:0|max:99',
        ]);

        Subject::create($data);

        return response()->json(['ok' => true], 201);
    }

    public function destroySubject(Subject $subject): JsonResponse
    {
        if ($subject->schedules()->exists()) {
            throw ValidationException::withMessages([
                'delete' => ['This subject is used by a schedule. Delete the schedule first.'],
            ]);
        }

        $subject->delete();

        return response()->json(['ok' => true]);
    }

    public function schedules(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = ClassSchedule::with(['subject', 'teacher', 'section'])->orderBy('day')->orderBy('start_time');

        if ($user->role === 'teacher') {
            $query->where('teacher_id', $user->teacher?->id ?? 0);
        }

        $schedules = $query->get()->map(fn ($s) => [
            'id' => $s->id,
            'section' => $s->section->section_name,
            'subject' => $s->subject->subject_name,
            'teacher' => "{$s->teacher->last_name}, {$s->teacher->first_name}",
            'teacher_id' => $s->teacher_id,
            'day' => $s->day,
            'start_time' => substr($s->start_time, 0, 5),
            'end_time' => substr($s->end_time, 0, 5),
            'room' => $s->room,
        ]);

        $isAdmin = $user->role === 'admin';

        return response()->json([
            'schedules' => $schedules,
            'isAdmin' => $isAdmin,
            'subjects' => $isAdmin ? Subject::orderBy('subject_name')->get(['id', 'subject_name']) : [],
            'teachers' => $isAdmin
                ? Teacher::where('is_active', true)->orderBy('last_name')->get()->map(fn ($t) => ['id' => $t->id, 'name' => "{$t->last_name}, {$t->first_name}"])
                : [],
            'sections' => $isAdmin ? Section::orderBy('section_name')->get(['id', 'section_name']) : [],
        ]);
    }

    public function storeSchedule(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject_id' => 'required|exists:subjects,id',
            'teacher_id' => 'required|exists:teachers,id',
            'section_id' => 'required|exists:sections,id',
            'day' => 'required|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'room' => 'nullable|string|max:100',
        ]);

        if ($message = $this->scheduleConflict($data['teacher_id'], $data['section_id'], $data['day'], $data['start_time'], $data['end_time'])) {
            throw ValidationException::withMessages(['start_time' => [$message]]);
        }

        ClassSchedule::create($data);

        return response()->json(['ok' => true], 201);
    }

    public function updateSchedule(Request $request, ClassSchedule $schedule): JsonResponse
    {
        $user = $request->user();
        if ($user->role === 'teacher' && $schedule->teacher_id !== $user->teacher?->id) {
            abort(403);
        }

        $data = $request->validate([
            'day' => 'required|in:Monday,Tuesday,Wednesday,Thursday,Friday,Saturday,Sunday',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'room' => 'nullable|string|max:100',
        ]);

        if ($message = $this->scheduleConflict($schedule->teacher_id, $schedule->section_id, $data['day'], $data['start_time'], $data['end_time'], $schedule->id)) {
            throw ValidationException::withMessages(['start_time' => [$message]]);
        }

        $schedule->update($data);

        return response()->json(['ok' => true]);
    }

    public function destroySchedule(ClassSchedule $schedule): JsonResponse
    {
        if ($schedule->sessions()->exists()) {
            throw ValidationException::withMessages([
                'delete' => ['This schedule already has attendance sessions and cannot be deleted.'],
            ]);
        }

        $schedule->delete();

        return response()->json(['ok' => true]);
    }

    private function scheduleConflict(int $teacherId, int $sectionId, string $day, string $start, string $end, ?int $ignoreId = null): ?string
    {
        $overlap = fn () => ClassSchedule::where('day', $day)
            ->where('start_time', '<', $end)
            ->where('end_time', '>', $start)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId));

        if ($overlap()->where('teacher_id', $teacherId)->exists()) {
            return 'This teacher already has a class that overlaps this time.';
        }

        if ($overlap()->where('section_id', $sectionId)->exists()) {
            return 'This section already has a class that overlaps this time.';
        }

        return null;
    }

    public function users(): JsonResponse
    {
        return response()->json([
            'users' => User::with(['student:id,user_id,student_number', 'teacher:id,user_id,employee_number'])
                ->orderBy('role')->orderBy('name')->get()
                ->map(fn ($u) => [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'role' => $u->role,
                    'is_active' => $u->is_active,
                    'linked' => $u->student?->student_number ?? $u->teacher?->employee_number,
                ]),
        ]);
    }

    public function confirmRegistration(User $user): JsonResponse
    {
        $password = NumberGenerator::password();

        DB::transaction(function () use ($user, $password): void {
            $user->update([
                'is_active' => true,
                'password' => $password,
                'must_change_password' => true,
            ]);

            $parts = preg_split('/\s+/', trim($user->name), 2);
            $firstName = $parts[0] ?? $user->name;
            $lastName = $parts[1] ?? $firstName;

            if ($user->role === 'student' && ! $user->student()->exists()) {
                Student::create([
                    'student_number' => NumberGenerator::student(),
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'user_id' => $user->id,
                ]);
            } elseif ($user->role === 'teacher' && ! $user->teacher()->exists()) {
                Teacher::create([
                    'employee_number' => NumberGenerator::teacher(),
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'user_id' => $user->id,
                ]);
            }

            $user->student?->update(['is_active' => true]);
            $user->teacher?->update(['is_active' => true]);
        });

        $emailSent = $this->sendCredentials($user, $password);

        return response()->json([
            'email_sent' => $emailSent,
            'generated' => [
                'name' => $user->name,
                'email' => $user->email,
                'password' => $password,
            ],
        ]);
    }

    public function updateRole(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            throw ValidationException::withMessages(['user' => ['You cannot change your own role.']]);
        }

        $data = $request->validate(['role' => 'required|in:admin,teacher,student']);
        $user->update($data);
        $user->tokens()->delete();

        return response()->json(['ok' => true]);
    }

    public function toggleActive(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            throw ValidationException::withMessages(['user' => ['You cannot deactivate your own account.']]);
        }

        $active = ! $user->is_active;

        DB::transaction(function () use ($user, $active): void {
            $user->update(['is_active' => $active]);
            $user->student?->update(['is_active' => $active]);
            $user->teacher?->update(['is_active' => $active]);
            if (! $active) {
                $user->tokens()->delete();
            }
        });

        return response()->json(['ok' => true]);
    }

    public function resetPassword(User $user): JsonResponse
    {
        $password = NumberGenerator::password();

        $user->update([
            'password' => $password,
            'must_change_password' => true,
        ]);
        $user->tokens()->delete();

        $emailSent = $this->sendCredentials(
            $user,
            $password,
            'Your Temporary Password',
            'An administrator has generated a new temporary password for your account.',
        );

        return response()->json([
            'email_sent' => $emailSent,
            'generated' => [
                'name' => $user->name,
                'email' => $user->email,
                'password' => $password,
            ],
        ]);
    }

    private function sendCredentials(
        User $user,
        string $password,
        string $subject = 'Your Account Has Been Confirmed',
        ?string $intro = null,
    ): bool {
        try {
            $user->notify(new RegistrationConfirmedNotification($password, $subject, $intro));

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    public function destroyUser(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            throw ValidationException::withMessages(['user' => ['You cannot delete your own account.']]);
        }

        if ($user->student?->attendances()->exists()) {
            throw ValidationException::withMessages(['user' => ['This student has attendance records and cannot be deleted.']]);
        }

        if ($user->teacher?->schedules()->exists()) {
            throw ValidationException::withMessages(['user' => ['This teacher has class schedules and cannot be deleted.']]);
        }

        $hasActivity = AttendanceSession::where('created_by', $user->id)->exists()
            || AttendanceLog::where('changed_by', $user->id)->exists();

        if ($hasActivity) {
            throw ValidationException::withMessages(['user' => ['This user has attendance history and cannot be deleted. Deactivate them instead.']]);
        }

        DB::transaction(function () use ($user): void {
            $user->student?->delete();
            $user->teacher?->delete();
            $user->delete();
        });

        return response()->json(['ok' => true]);
    }

    private function safeCsvCell(mixed $value): string
    {
        $str = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $str) ? "'".$str : $str;
    }
}
