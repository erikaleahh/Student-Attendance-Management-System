<?php

namespace App\Http\Controllers;

use App\Models\AttendanceLog;
use App\Models\AttendanceSession;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Notifications\RegistrationConfirmedNotification;
use App\Support\NumberGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index()
    {
        return Inertia::render('school/Users', [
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

    public function updateRole(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'You cannot change your own role.']);
        }

        $data = $request->validate(['role' => 'required|in:admin,teacher,student']);
        $user->update($data);

        return back();
    }

    public function toggleActive(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'You cannot deactivate your own account.']);
        }

        $active = ! $user->is_active;

        DB::transaction(function () use ($user, $active): void {
            $user->update(['is_active' => $active]);
            $user->student?->update(['is_active' => $active]);
            $user->teacher?->update(['is_active' => $active]);
        });

        return back();
    }

    public function confirmRegistration(Request $request, User $user)
    {
        $password = NumberGenerator::password();

        DB::transaction(function () use ($user, $password): void {
            $user->update([
                'is_active' => true,
                'password' => $password,
                'must_change_password' => true,
            ]);

            $this->ensureLinkedProfile($user);
            $user->student?->update(['is_active' => true]);
            $user->teacher?->update(['is_active' => true]);
        });

        $user->notify(new RegistrationConfirmedNotification($password));

        return back()->with('generated', [
            'name' => $user->name,
            'email' => $user->email,
            'password' => $password,
        ]);
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }

        if ($user->student?->attendances()->exists()) {
            return back()->withErrors(['user' => 'This student has attendance records and cannot be deleted.']);
        }

        if ($user->teacher?->schedules()->exists()) {
            return back()->withErrors(['user' => 'This teacher has class schedules and cannot be deleted.']);
        }

        $hasActivity = AttendanceSession::where('created_by', $user->id)->exists()
            || AttendanceLog::where('changed_by', $user->id)->exists();

        if ($hasActivity) {
            return back()->withErrors(['user' => 'This user has attendance history and cannot be deleted. Deactivate them instead.']);
        }

        DB::transaction(function () use ($user): void {
            $user->student?->delete();
            $user->teacher?->delete();
            $user->delete();
        });

        return back();
    }

    private function ensureLinkedProfile(User $user): void
    {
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
    }

    public function resetPassword(Request $request, User $user)
    {
        $password = NumberGenerator::password();

        $user->update([
            'password' => $password,
            'must_change_password' => true,
        ]);

        return back()->with('generated', [
            'name' => $user->name,
            'email' => $user->email,
            'password' => $password,
        ]);
    }
}
