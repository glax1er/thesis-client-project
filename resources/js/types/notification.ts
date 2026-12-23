export type InboxNotification = {
    id: number;
    title: string;
    body: string;
    created_relative: string | null;
    is_read: boolean;
    read_url: string;
};
