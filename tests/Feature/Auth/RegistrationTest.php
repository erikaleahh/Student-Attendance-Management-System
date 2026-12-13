<?php

use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Notifications\NewUserRegisteredNotification;
use App\Notifications\RegistrationConfirmedNotification;
use App\Support\NumberGenerator;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register without a password and await admin activation', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
    ]);

    $this->assertGuest();
    $response->assertRedirect('/login');

    $user = User::where('email', 'test@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->is_active)->toBeFalse()
        ->and($user->must_change_password)->toBeTrue();
});

test('students can register without password and await admin password', function () {
    $section = Section::create([
        'section_name' => 'Grade 10 - Rizal',
        'year_level' => 'Grade 10',
        'school_year' => '2026-2027',
    ]);

    $response = $this->post(route('register.store'), [
        'role' => 'student',
        'first_name' => 'Juan',
        'last_name' => 'Dela Cruz',
        'middle_name' => 'Santos',
        'gender' => 'Male',
        'section_id' => $section->id,
        'email' => 'juan.student@example.com',
    ]);

    $this->assertGuest();
    $response->assertRedirect('/login');

    $user = User::where('email', 'juan.student@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('student')
        ->and($user->name)->toBe('Juan Dela Cruz')
        ->and($user->is_active)->toBeFalse()
        ->and($user->must_change_password)->toBeTrue();

    $student = Student::where('user_id', $user->id)->first();
    expect($student)->not->toBeNull()
        ->and($student->first_name)->toBe('Juan')
        ->and($student->last_name)->toBe('Dela Cruz')
        ->and($student->middle_name)->toBe('Santos')
        ->and($student->gender)->toBe('Male')
        ->and($student->section_id)->toBe($section->id)
        ->and($student->student_number)->not->toBeEmpty();
});

test('teachers can register without password and await admin password', function () {
    $response = $this->post(route('register.store'), [
        'role' => 'teacher',
        'first_name' => 'Maria',
        'last_name' => 'Clara',
        'email' => 'maria.teacher@example.com',
    ]);

    $this->assertGuest();
    $response->assertRedirect('/login');

    $user = User::where('email', 'maria.teacher@example.com')->first();
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe('teacher')
        ->and($user->name)->toBe('Maria Clara')
        ->and($user->is_active)->toBeFalse()
        ->and($user->must_change_password)->toBeTrue();

    $teacher = Teacher::where('user_id', $user->id)->first();
    expect($teacher)->not->toBeNull()
        ->and($teacher->first_name)->toBe('Maria')
        ->and($teacher->last_name)->toBe('Clara')
        ->and($teacher->employee_number)->toStartWith('T-');
});

test('users cannot self-register as admin', function () {
    $response = $this->post(route('register.store'), [
        'role' => 'admin',
        'first_name' => 'Fake',
        'last_name' => 'Admin',
        'email' => 'fake.admin@example.com',
    ]);

    $response->assertSessionHasErrors('role');
    $this->assertGuest();
    expect(User::where('email', 'fake.admin@example.com')->exists())->toBeFalse();
});

test('admin auto-generated passwords contain only numbers', function () {
    $password = NumberGenerator::password();
    expect($password)->toMatch('/^\d{10}$/');

    $admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false]);
    $target = User::factory()->create(['role' => 'student', 'must_change_password' => false]);

    $response = $this->actingAs($admin)->put("/school/users/{$target->id}/password");
    $response->assertSessionHas('generated');

    $generated = session('generated');
    expect($generated['password'])->toMatch('/^\d{10}$/');
});

test('admins are notified when a new user registers', function () {
    Notification::fake();

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);

    $this->post(route('register.store'), [
        'role' => 'student',
        'first_name' => 'Ana',
        'last_name' => 'Reyes',
        'email' => 'ana.reyes@example.com',
    ]);

    Notification::assertSentTo($admin, NewUserRegisteredNotification::class);
});

test('admin confirming registration activates user and emails numeric password', function () {
    Notification::fake();

    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
    $pending = User::factory()->create([
        'role' => 'student',
        'is_active' => false,
        'must_change_password' => true,
        'email' => 'pending.student@example.com',
    ]);

    $response = $this->actingAs($admin)->put("/school/users/{$pending->id}/confirm");
    $response->assertRedirect();
    $response->assertSessionHas('generated');

    $generated = session('generated');
    expect($generated['password'])->toMatch('/^\d{10}$/');

    $pending->refresh();
    expect($pending->is_active)->toBeTrue()
        ->and($pending->must_change_password)->toBeTrue()
        ->and(Student::where('user_id', $pending->id)->exists())->toBeTrue();

    Notification::assertSentTo(
        $pending,
        RegistrationConfirmedNotification::class,
        fn (RegistrationConfirmedNotification $n) => $n->temporaryPassword === $generated['password'],
    );
});

test('non-admins cannot confirm registrations', function () {
    $teacher = User::factory()->create(['role' => 'teacher', 'is_active' => true, 'must_change_password' => false]);
    $pending = User::factory()->create(['role' => 'student', 'is_active' => false]);

    $this->actingAs($teacher)
        ->put("/school/users/{$pending->id}/confirm")
        ->assertForbidden();
});
