<?php

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\ClassSchedule;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;

test('api responses include security headers', function () {
    $this->getJson('/api/register-options')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
});

test('api login and register are rate limited', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/login', [
            'email' => 'rate@example.com',
            'password' => 'wrong',
        ])->assertUnprocessable();
    }

    $this->postJson('/api/login', [
        'email' => 'rate@example.com',
        'password' => 'wrong',
    ])->assertTooManyRequests();

    for ($i = 0; $i < 5; $i++) {
        $this->postJson('/api/register', [
            'role' => 'student',
            'first_name' => 'Rate',
            'last_name' => "User{$i}",
            'email' => "rate{$i}@example.com",
        ])->assertCreated();
    }

    $this->postJson('/api/register', [
        'role' => 'student',
        'first_name' => 'Rate',
        'last_name' => 'Blocked',
        'email' => 'rateblocked@example.com',
    ])->assertTooManyRequests();
});

test('sanctum tokens carry prefix and are revoked on deactivation, role change, and password reset', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
    $user = User::factory()->create(['role' => 'student', 'is_active' => true, 'must_change_password' => false]);

    $login = $this->postJson('/api/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertOk()->json();

    expect($login['token'])->toContain('|sams_');

    // Role change revokes existing tokens
    $this->actingAs($admin, 'sanctum')
        ->putJson("/api/school/users/{$user->id}/role", ['role' => 'teacher'])
        ->assertOk();
    expect($user->tokens()->count())->toBe(0);

    // Deactivation revokes tokens
    $user->createToken('spa');
    $this->actingAs($admin, 'sanctum')
        ->putJson("/api/school/users/{$user->id}/status")
        ->assertOk();
    expect($user->tokens()->count())->toBe(0);

    // Password reset revokes tokens
    $user->update(['is_active' => true]);
    $user->createToken('spa');
    $this->actingAs($admin, 'sanctum')
        ->putJson("/api/school/users/{$user->id}/password")
        ->assertOk();
    expect($user->tokens()->count())->toBe(0);
});

test('must_change_password users cannot access protected api endpoints until password is changed', function () {
    $studentUser = User::factory()->create([
        'role' => 'student',
        'is_active' => true,
        'must_change_password' => true,
    ]);
    $token = $studentUser->createToken('spa')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/my-attendance')
        ->assertForbidden()
        ->assertJson(['must_change_password' => true]);

    $this->withToken($token)
        ->getJson('/api/me')
        ->assertOk();

    // Another device's token vs current device's token on password change
    $otherToken = $studentUser->createToken('other-device')->plainTextToken;

    $this->withToken($token)
        ->putJson('/api/change-password', [
            'current_password' => 'password',
            'password' => 'NewPassword123',
            'password_confirmation' => 'NewPassword123',
        ])->assertOk();

    app('auth')->forgetGuards();

    // Current device's token survives
    $this->withToken($token)
        ->getJson('/api/my-attendance')
        ->assertOk();

    // Other device's token was revoked
    app('auth')->forgetGuards();
    $this->withToken($otherToken)
        ->getJson('/api/me')
        ->assertUnauthorized();

    // Logout is exempt even when must_change_password is true
    $lockedUser = User::factory()->create([
        'role' => 'student',
        'is_active' => true,
        'must_change_password' => true,
    ]);
    $lockedToken = $lockedUser->createToken('spa')->plainTextToken;

    $this->withToken($lockedToken)
        ->postJson('/api/logout')
        ->assertOk();
});

test('proxy X-Forwarded-For client IPs are rate-limited independently', function () {
    for ($i = 0; $i < 5; $i++) {
        $this->withHeaders(['X-Forwarded-For' => '203.0.113.10'])
            ->postJson('/api/login', [
                'email' => 'proxy-test@example.com',
                'password' => 'wrong',
            ])->assertUnprocessable();
    }

    $this->withHeaders(['X-Forwarded-For' => '203.0.113.10'])
        ->postJson('/api/login', [
            'email' => 'proxy-test@example.com',
            'password' => 'wrong',
        ])->assertTooManyRequests();

    // Different client IP behind the same proxy is not locked out
    $this->withHeaders(['X-Forwarded-For' => '203.0.113.11'])
        ->postJson('/api/login', [
            'email' => 'proxy-test@example.com',
            'password' => 'wrong',
        ])->assertUnprocessable();

    // Multi-hop proxy chains (e.g. Railway edge hops rotating on the right) still group by client IP
    for ($i = 0; $i < 5; $i++) {
        $this->withHeaders(['X-Forwarded-For' => "203.0.113.20, 198.51.100.{$i}, 100.64.0.{$i}"])
            ->postJson('/api/login', [
                'email' => 'multihop-test@example.com',
                'password' => 'wrong',
            ])->assertUnprocessable();
    }

    $this->withHeaders(['X-Forwarded-For' => '203.0.113.20, 198.51.100.99, 100.64.0.99'])
        ->postJson('/api/login', [
            'email' => 'multihop-test@example.com',
            'password' => 'wrong',
        ])->assertTooManyRequests();
});

test('api enforces role isolation and sanitizes csv formula injection', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
    $studentUser = User::factory()->create(['role' => 'student', 'is_active' => true, 'must_change_password' => false]);
    $teacherUser = User::factory()->create(['role' => 'teacher', 'is_active' => true, 'must_change_password' => false]);

    $this->actingAs($studentUser, 'sanctum')->getJson('/api/school/dashboard')->assertForbidden();
    $this->actingAs($teacherUser, 'sanctum')->getJson('/api/school/users')->assertForbidden();

    $section = Section::create(['section_name' => 'Sec A', 'year_level' => '1', 'school_year' => '2026-2027']);
    $subject = Subject::create(['subject_code' => 'CS101', 'subject_name' => 'CS', 'units' => 3]);
    $teacher = Teacher::create(['employee_number' => 'T-0001', 'first_name' => 'T', 'last_name' => 'One', 'user_id' => $teacherUser->id]);
    $schedule = ClassSchedule::create([
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'section_id' => $section->id,
        'day' => 'Monday',
        'start_time' => '08:00',
        'end_time' => '09:00',
    ]);
    $evilStudent = Student::create([
        'student_number' => '2026-0001',
        'first_name' => 'Evil',
        'last_name' => '=CMD()',
        'section_id' => $section->id,
    ]);
    $session = AttendanceSession::create([
        'schedule_id' => $schedule->id,
        'session_date' => '2026-12-07',
        'created_by' => $admin->id,
    ]);
    Attendance::create([
        'student_id' => $evilStudent->id,
        'session_id' => $session->id,
        'status' => 'Present',
    ]);

    $csv = $this->actingAs($admin, 'sanctum')
        ->get('/api/school/reports/export')
        ->assertOk()
        ->streamedContent();

    expect($csv)->toContain("'=CMD(), Evil")
        ->and($csv)->not->toContain('"=CMD(), Evil');
});
