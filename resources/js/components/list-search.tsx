import { Form, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type ListSearchProps = {
    /** URL the search form submits to (the list page itself). */
    action: string;
    /** Current search term, kept in the input after navigation. */
    search: string | null;
    placeholder: string;
};

/**
 * GET search form for admin list pages. Submitting reloads the list with
 * `?search=...` (page 1), and the server keeps the term in pagination links.
 */
export default function ListSearch({
    action,
    search,
    placeholder,
}: ListSearchProps) {
    return (
        <Form
            method="get"
            action={action}
            options={{ preserveScroll: true, preserveState: true }}
            className="flex flex-wrap items-end gap-2"
        >
            {({ processing }) => (
                <>
                    <div className="grid min-w-64 flex-1 gap-2 sm:max-w-sm">
                        <Label htmlFor="list-search" className="sr-only">
                            Search
                        </Label>
                        <Input
                            // Remount when the term changes (e.g. after
                            // clicking Clear) so defaultValue is honoured.
                            key={search ?? ''}
                            id="list-search"
                            name="search"
                            type="search"
                            autoComplete="off"
                            placeholder={placeholder}
                            defaultValue={search ?? ''}
                        />
                    </div>
                    <Button
                        type="submit"
                        disabled={processing}
                        variant="outline"
                    >
                        Search
                    </Button>
                    {search && (
                        <Button variant="ghost" asChild>
                            <Link href={action} preserveScroll>
                                Clear
                            </Link>
                        </Button>
                    )}
                </>
            )}
        </Form>
    );
}
