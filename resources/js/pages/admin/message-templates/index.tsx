import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import StatusBadge from '@/components/status-badge';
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

            <div className="page">
                <Heading
                    title="Message templates"
                    description="Wording of in-app and SMS notifications."
                />

                {templates.length === 0 ? (
                    <p className="empty-state">
                        No templates yet. Run the notification template seeder.
                    </p>
                ) : (
                    <div className="table-wrap">
                        <table className="data-table">
                            <thead>
                                <tr>
                                    {[
                                        'Event',
                                        'Channel',
                                        'Title',
                                        'Status',
                                    ].map((heading) => (
                                        <th key={heading}>{heading}</th>
                                    ))}
                                    <th>
                                        <span className="sr-only">Actions</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {templates.map((template) => (
                                    <tr key={template.id}>
                                        <td>{template.event}</td>
                                        <td>{template.channel}</td>
                                        <td>{template.title ?? '—'}</td>
                                        <td>
                                            <StatusBadge
                                                active={template.is_active}
                                            />
                                        </td>
                                        <td className="text-right">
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
