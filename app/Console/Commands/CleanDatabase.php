<?php

namespace App\Console\Commands;

use App\Models\Attendance;
use App\Models\AttendanceLog;
use App\Models\AttendanceSession;
use App\Models\ClassSchedule;
use App\Models\Section;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanDatabase extends Command
{
    protected $signature = 'app:clean {--force : Skip confirmation prompt}';

    protected $description = 'Clear all school, attendance, and non-admin user data while keeping admin accounts';

    public function handle(): int
    {
        if (! $this->option('force') && ! $this->confirm('This will delete all school, attendance, and non-admin user records. Keep admin accounts and continue?')) {
            $this->info('Cancelled.');

            return self::SUCCESS;
        }

        DB::transaction(function (): void {
            AttendanceLog::query()->delete();
            Attendance::query()->delete();
            AttendanceSession::query()->delete();
            ClassSchedule::query()->delete();
            Student::query()->delete();
            Teacher::query()->delete();
            Subject::query()->delete();
            Section::query()->delete();
            User::where('role', '!=', 'admin')->delete();
        });

        $this->info('Database cleaned. Admin account(s) preserved.');

        return self::SUCCESS;
    }
}
