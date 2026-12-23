import { Head, Link, useForm, useHttp } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Preview = { title: string; body: string };

type PageProps = {
    template: {
        event: string;
        channel: string;
        title: string | null;
        body: string;
        is_active: boolean;
    };
    placeholders: string[];
    preview: Preview;
    updateUrl: string;
    previewUrl: string;
    indexUrl: string;
};

export default function Edit({
    template,
    placeholders,
    preview: initialPreview,
    updateUrl,
    previewUrl,
    indexUrl,
}: PageProps) {
    const isSms = template.channel === 'sms';
    const form = useForm({
        title: template.title ?? '',
        body: template.body,
        is_active: template.is_active,
    });
    const http = useHttp<{ title: string; body: string }, Preview>({
        title: template.title ?? '',
        body: template.body,
    });
    const [preview, setPreview] = useState(initialPreview);
    const { title, body } = form.data;

    // The server renders the preview so it matches what is really sent.
    useEffect(() => {
        const timer = window.setTimeout(() => {
            http.transform(() => ({ title, body }));
            void http.post(previewUrl, { onSuccess: setPreview });
        }, 400);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [title, body]);

    return (
        <>
            <Head title="Edit template" />

            <div className="max-w-2xl space-y-6 p-4">
                <Heading
                    title="Edit template"
                    description={`${template.event} · ${template.channel}`}
                />

                <form
                    className="space-y-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.patch(updateUrl, { preserveScroll: true });
                    }}
                >
                    {!isSms && (
                        <div className="grid gap-2">
                            <Label htmlFor="title">Title</Label>
                            <Input
                                id="title"
                                value={title}
                                onChange={(event) =>
                                    form.setData('title', event.target.value)
                                }
                            />
                            {form.errors.title && (
                                <p className="text-sm text-destructive">
                                    {form.errors.title}
                                </p>
                            )}
                        </div>
                    )}

                    <div className="grid gap-2">
                        <Label htmlFor="body">Body</Label>
                        <textarea
                            id="body"
                            rows={5}
                            value={body}
                            onChange={(event) =>
                                form.setData('body', event.target.value)
                            }
                            className="rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <p className="text-xs text-muted-foreground">
                            Placeholders:{' '}
                            {placeholders.map((name) => `{${name}}`).join(', ')}
                            {isSms && ` · ${body.length}/320 characters`}
                        </p>
                        {form.errors.body && (
                            <p className="text-sm text-destructive">
                                {form.errors.body}
                            </p>
                        )}
                    </div>

                    <label className="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            checked={form.data.is_active}
                            onChange={(event) =>
                                form.setData('is_active', event.target.checked)
                            }
                        />
                        Active
                    </label>

                    <div className="flex gap-2">
                        <Button type="submit" disabled={form.processing}>
                            Save
                        </Button>
                        <Button variant="ghost" asChild>
                            <Link href={indexUrl}>Back to templates</Link>
                        </Button>
                    </div>
                </form>

                <section className="space-y-2 rounded-lg border p-4">
                    <h2 className="font-medium">Preview with sample data</h2>
                    {!isSms && <p className="font-medium">{preview.title}</p>}
                    <p className="text-sm">{preview.body}</p>
                </section>
            </div>
        </>
    );
}
