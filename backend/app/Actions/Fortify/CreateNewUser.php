<?php

namespace App\Actions\Fortify;

use App\Concerns\ProfileValidationRules;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use App\Notifications\NewUserRegisteredNotification;
use App\Support\NumberGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use ProfileValidationRules;

    /**
     * Validate and create a newly registered user (student or teacher).
     *
     * @param  array<string, mixed>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'role' => ['sometimes', 'string', 'in:student,teacher'],
            'name' => ['required_without:first_name', 'nullable', 'string', 'max:255'],
            'first_name' => ['required_without:name', 'nullable', 'string', 'max:100'],
            'last_name' => ['required_without:name', 'nullable', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', 'in:Male,Female,Other'],
            'section_id' => ['nullable', 'exists:sections,id'],
            'email' => $this->emailRules(),
        ])->validate();

        $role = $input['role'] ?? 'student';
        [$firstName, $lastName] = $this->resolveNames($input);

        $user = DB::transaction(function () use ($input, $role, $firstName, $lastName): User {
            $user = User::create([
                'name' => trim("{$firstName} {$lastName}"),
                'email' => $input['email'],
                'password' => NumberGenerator::password(),
                'role' => $role,
                'is_active' => false,
                'must_change_password' => true,
            ]);

            if ($role === 'teacher') {
                Teacher::create([
                    'employee_number' => NumberGenerator::teacher(),
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'user_id' => $user->id,
                    'is_active' => false,
                ]);
            } else {
                Student::create([
                    'student_number' => NumberGenerator::student(),
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'middle_name' => $input['middle_name'] ?? null,
                    'gender' => $input['gender'] ?? null,
                    'section_id' => ! empty($input['section_id']) ? $input['section_id'] : null,
                    'user_id' => $user->id,
                    'is_active' => false,
                ]);
            }

            return $user;
        });

        $admins = User::where('role', 'admin')
            ->where('is_active', true)
            ->get();

        if ($admins->isNotEmpty()) {
            try {
                Notification::send($admins, new NewUserRegisteredNotification($user));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $user;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{0: string, 1: string}
     */
    private function resolveNames(array $input): array
    {
        if (! empty($input['first_name']) || ! empty($input['last_name'])) {
            $firstName = trim((string) ($input['first_name'] ?? ''));
            $lastName = trim((string) ($input['last_name'] ?? $firstName));

            return [$firstName, $lastName];
        }

        $parts = preg_split('/\s+/', trim((string) ($input['name'] ?? '')), 2);
        $firstName = $parts[0] ?? '';
        $lastName = $parts[1] ?? $firstName;

        return [$firstName, $lastName];
    }
}
