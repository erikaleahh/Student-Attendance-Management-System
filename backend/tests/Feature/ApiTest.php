<?php

use App\Models\Section;
use App\Models\User;
use App\Notifications\RegistrationConfirmedNotification;
use Illuminate\Support\Facades\Notification;

test('api login, registration, confirmation, and dashboard work with sanctum tokens', function () {
    Notification::fake();

    $section = Section::create([
        'section_name' => 'BSIT 4 CSP',
        'year_level' => '4th Year',
        'school_year' => '2026-2027',
    ]);

    $this->getJson('/api/register-options')
        ->assertOk()
        ->assertJsonCount(1, 'sections');

    $this->postJson('/api/register', [
        'role' => 'student',
        'first_name' => 'Angelo',
        'last_name' => 'Ang',
        'section_id' => $section->id,
        'email' => 'angelo.api@example.com',
    ])->assertCreated();

    $pending = User::where('email', 'angelo.api@example.com')->firstOrFail();
    expect($pending->is_active)->toBeFalse();

    // Admin confirms via API
    $admin = User::factory()->create(['role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
    $adminLogin = $this->postJson('/api/login', [
        'email' => $admin->email,
        'password' => 'password',
    ])->assertOk()->json();

    $confirmRes = $this->withToken($adminLogin['token'])
        ->putJson("/api/school/users/{$pending->id}/confirm")
        ->assertOk()
        ->json();

    $tempPassword = $confirmRes['generated']['password'];
    expect($tempPassword)->toMatch('/^\d{10}$/');

    // Admin dashboard API works
    $this->withToken($adminLogin['token'])
        ->getJson('/api/school/dashboard')
        ->assertOk()
        ->assertJsonStructure(['counts', 'sessionsToday', 'rate30', 'trend', 'recentActivity', 'upcomingClasses']);

    // Confirmed student can log in and is prompted to change password
    $studentLogin = $this->postJson('/api/login', [
        'email' => 'angelo.api@example.com',
        'password' => $tempPassword,
    ])->assertOk()->json();

    expect($studentLogin['user']['must_change_password'])->toBeTrue();

    // Logout revokes token
    $this->withToken($studentLogin['token'])
        ->postJson('/api/logout')
        ->assertOk();

    // Admin resetting password emails the new numeric temporary password
    $resetRes = $this->withToken($adminLogin['token'])
        ->putJson("/api/school/users/{$pending->id}/password")
        ->assertOk()
        ->json();

    expect($resetRes['email_sent'])->toBeTrue()
        ->and($resetRes['generated']['password'])->toMatch('/^\d{10}$/');

    Notification::assertSentTo(
        $pending,
        RegistrationConfirmedNotification::class,
        fn (RegistrationConfirmedNotification $n) => $n->temporaryPassword === $resetRes['generated']['password'],
    );
});
