import type { PortalClass } from '@/types/portal';

type PortalTermGradesProps = {
    classes: PortalClass[];
};

export default function PortalTermGrades({ classes }: PortalTermGradesProps) {
    if (classes.length === 0) {
        return (
            <div className="rounded-lg border border-dashed p-6 text-sm text-muted-foreground">
                No approved term grades are available yet.
            </div>
        );
    }

    return (
        <div className="space-y-4">
            {classes.map((classItem) => (
                <section
                    key={classItem.id}
                    className="overflow-hidden rounded-lg border"
                >
                    <div className="border-b bg-muted/30 px-4 py-3">
                        <h2 className="font-semibold">{classItem.subject}</h2>
                        <p className="text-sm text-muted-foreground">
                            {classItem.section} · {classItem.school_year} ·{' '}
                            {classItem.semester}
                        </p>
                    </div>
                    <div className="overflow-x-auto">
                        <table className="w-full text-left text-sm">
                            <thead className="text-muted-foreground">
                                <tr className="border-b">
                                    <th className="px-4 py-2 font-medium">
                                        Term
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Grade
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Status
                                    </th>
                                    <th className="px-4 py-2 font-medium">
                                        Approved
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                {classItem.terms.map((term) => (
                                    <tr
                                        key={`${classItem.id}-${term.term}`}
                                        className="border-b last:border-0"
                                    >
                                        <td className="px-4 py-3">
                                            {term.term}
                                        </td>
                                        <td className="px-4 py-3 font-medium">
                                            {term.grade}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={
                                                    term.status_color === 'Green'
                                                        ? 'text-green-700 dark:text-green-400'
                                                        : term.status_color ===
                                                            'Yellow'
                                                          ? 'text-amber-700 dark:text-amber-400'
                                                          : term.status_color ===
                                                              'Red'
                                                            ? 'text-red-700 dark:text-red-400'
                                                            : 'text-muted-foreground'
                                                }
                                            >
                                                {term.status_label ?? 'Approved'}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-muted-foreground">
                                            {term.approved_at ?? '—'}
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </section>
            ))}
        </div>
    );
}
