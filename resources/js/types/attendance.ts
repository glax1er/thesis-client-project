export type AttendanceStatus = 'present' | 'absent' | 'late' | 'excused';

export type AttendanceStudent = {
    enrollment_id: number;
    student_no: string;
    name: string;
    status: AttendanceStatus | null;
    remarks: string | null;
};

export type AttendanceSummary = {
    class_offering_id: number;
    subject: string;
    section: string;
    present: number;
    absent: number;
    late: number;
    excused: number;
    counted_days: number;
    rate: string | null;
};

export type AttendanceMonthRow = Omit<AttendanceSummary, 'class_offering_id' | 'subject' | 'section'> & {
    enrollment_id: number;
    student_no: string;
    name: string;
};
