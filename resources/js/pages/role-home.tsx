import { Head } from '@inertiajs/react';
import { dashboard } from '@/routes';

export default function RoleHome({ title }: { title: string }) {
    return (
        <>
            <Head title={`${title} home`} />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <h1 className="text-2xl font-semibold">{title} home</h1>
                <p className="text-muted-foreground">
                    This page will become the {title.toLowerCase()} home screen.
                </p>
            </div>
        </>
    );
}

RoleHome.layout = {
    breadcrumbs: [
        {
            title: 'Home',
            href: dashboard(),
        },
    ],
};