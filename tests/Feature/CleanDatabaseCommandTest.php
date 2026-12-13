<?php

use App\Models\Section;
use App\Models\Student;
use App\Models\User;

test('app:clean clears school and non-admin data while keeping admins', function () {
    $admin = User::factory()->create(['role' => 'admin']);
    $studentUser = User::factory()->create(['role' => 'student']);
    $section = Section::create([
        'section_name' => 'Grade 10 - A',
        'year_level' => 'Grade 10',
        'school_year' => '2026-2027',
    ]);
    Student::create([
        'student_number' => '2026-0001',
        'first_name' => 'Test',
        'last_name' => 'Student',
        'section_id' => $section->id,
        'user_id' => $studentUser->id,
    ]);

    $this->artisan('app:clean', ['--force' => true])
        ->assertSuccessful();

    expect(User::find($admin->id))->not->toBeNull()
        ->and(User::find($studentUser->id))->toBeNull()
        ->and(Student::count())->toBe(0)
        ->and(Section::count())->toBe(0);
});
