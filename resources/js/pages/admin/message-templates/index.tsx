import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';

type TemplateRow = {
    id: number;
    event: string;
    channel: string;
    title: string | null;
    is_active: boolean;
    edit_url: string;
};

export default function Index({ templates }: { templates: TemplateRow[] }) {
    return (
        <>
            <Head title="Message templates" />

            <div className="space-y-6 p-4">
                <Heading
                    title="Message templates"
                    description="Wording of in-app and SMS notifications."
                />

                {templates.length === 0 ? (
                    <p className="text-sm text-muted-foreground">
                        No templates yet. Run the notification template seeder.
                    </p>
                ) : (
                    <div className="overflow-x-auto rounded-lg border">
                        <table className="w-full text-left text-sm">
                            <thead className="bg-muted/50">
                                <tr>
                                    {[
                                        'Event',
                                        'Channel',
                                        'Title',
                                        'Status',
                                    ].map((heading) => (
                                        <th
                                            key={heading}
                                            className="px-4 py-2 font-medium"
                                        >
                                            {heading}
                                        </th>
                                    ))}
                                    <th className="px-4 py-2">
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {templates.map((template) => (
                                    <tr key={template.id} className="border-t">
                                        <td className="px-4 py-2">
                                            {template.event}
                                        </td>
                                        <td className="px-4 py-2">
                                            {template.channel}
                                        </td>
                                        <td className="px-4 py-2">
                                            {template.title ?? '—'}
                                        </td>
                                        <td className="px-4 py-2">
                                            {template.is_active
                                                ? 'Active'
                                                : 'Inactive'}
                                        </td>
                                        <td className="px-4 py-2 text-right">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <Link href={template.edit_url}>
                                                    Edit
                                                </Link>
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </>
    );
}
