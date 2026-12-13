export type StudentSummary = {
    id: number;
    student_no: string;
    first_name: string;
    last_name: string;
    contact_no: string | null;
    is_active: boolean;
    user: {
        id: number;
        username: string;
        name: string;
        is_active: boolean;
        role: string;
    };
};
