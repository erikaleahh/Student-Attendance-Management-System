export type UserRole = 'admin' | 'teacher' | 'student';

export type AttendanceStatus = 'present' | 'absent' | 'late' | 'excused';

export interface Section {
    id: number;
    name: string;
    grade_level?: string | null;
    students_count?: number;
}

export interface Subject {
    id: number;
    code?: string | null;
    name: string;
    schedules_count?: number;
}

export interface Teacher {
    id: number;
    name: string;
    email: string;
    is_active?: boolean;
}

export interface Student {
    id: number;
    student_number?: string | null;
    name: string;
    email?: string | null;
    section_id?: number | null;
    section?: Section | null;
    user_id?: number | null;
    has_login?: boolean;
}

export interface Schedule {
    id: number;
    section_id: number;
    subject_id: number;
    teacher_id: number;
    day_of_week: string;
    start_time: string;
    end_time: string;
    room?: string | null;
    section?: Section | null;
    subject?: Subject | null;
    teacher?: Teacher | null;
}

export interface AttendanceRecord {
    id?: number;
    student_id: number;
    schedule_id?: number;
    date?: string;
    status: AttendanceStatus | '';
    remarks?: string | null;
    student?: Student;
    schedule?: Schedule;
    recorded_by?: { id: number; name: string } | null;
    updated_at?: string;
}

export interface AuditLogEntry {
    id: number;
    action: string;
    reason?: string | null;
    old_status?: string | null;
    new_status?: string | null;
    created_at: string;
    actor?: { id: number; name: string; role?: UserRole } | null;
    student?: { id: number; name: string } | null;
    schedule?: Schedule | null;
    attendance_date?: string | null;
}

export interface SystemUser {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    is_active: boolean;
    is_confirmed?: boolean;
    must_change_password?: boolean;
    created_at?: string;
}
