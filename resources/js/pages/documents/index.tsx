import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { documentLabel as label, fileSize as size } from '@/lib/documents';
import { Head, Link, useForm } from '@inertiajs/react';
import { Download, Eye, FileText, Upload } from 'lucide-react';

interface DocumentSummary {
    id: number;
    title: string;
    category: string;
    status: 'active' | 'archived';
    current_version: { version_number: number; original_name: string; file_size: number } | null;
}

interface Props {
    canCreate: boolean;
    message: string | null;
    documents: {
        data: DocumentSummary[];
        meta: { current_page: number; last_page: number; total: number };
        links: { prev: string | null; next: string | null };
    };
    filters: { search?: string | null; category?: string | null; status?: string | null };
    categories: string[];
    statuses: string[];
}

export default function DocumentIndex({ documents, filters, categories, statuses, canCreate, message }: Props) {
    const url = route('documents.index');
    const { data, meta, links } = documents;
    const filtered = Boolean(filters.search || filters.category || filters.status);
    const form = useForm({ search: filters.search ?? '', category: filters.category ?? '', status: filters.status ?? '' });
    return (
        <AppLayout breadcrumbs={[{ title: 'Documents', href: url }]}>
            <Head title="Documents" />
            <section className="min-w-0 space-y-5 p-4 md:p-6">
                <div className="flex flex-wrap items-center gap-3">
                    <h1 className="text-xl font-semibold">Documents</h1>
                    <Badge variant="secondary">{meta.total}</Badge>
                    {canCreate && (
                        <Button className="ml-auto" asChild>
                            <Link href={route('documents.create')}>
                                <Upload />
                                Upload document
                            </Link>
                        </Button>
                    )}
                </div>
                {message && (
                    <p role="status" className="text-sm font-medium">
                        {message}
                    </p>
                )}
                <form
                    role="search"
                    className="flex flex-wrap items-end gap-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        form.transform((values) => Object.fromEntries(Object.entries(values).filter(([, value]) => value.trim())));
                        form.get(url, { preserveScroll: true });
                    }}
                >
                    <div className="w-full space-y-2 sm:min-w-56 sm:flex-1">
                        <Label htmlFor="document-search">Search by title</Label>
                        <Input
                            type="search"
                            id="document-search"
                            maxLength={255}
                            value={form.data.search}
                            onChange={(event) => form.setData('search', event.target.value)}
                        />
                        <InputError message={form.errors.search} />
                    </div>
                    {(['category', 'status'] as const).map((field) => (
                        <div key={field} className="min-w-32 flex-1 space-y-2 sm:flex-none">
                            <Label htmlFor={'document-' + field}>{label(field)}</Label>
                            <select
                                className="border-input bg-background h-9 w-full rounded-md border px-3 text-sm"
                                id={'document-' + field}
                                value={form.data[field]}
                                onChange={(event) => form.setData(field, event.target.value)}
                            >
                                <option value="">{field === 'category' ? 'All categories' : 'All statuses'}</option>
                                {(field === 'category' ? categories : statuses).map((value) => (
                                    <option key={value} value={value}>
                                        {label(value)}
                                    </option>
                                ))}
                            </select>
                            <InputError message={form.errors[field]} />
                        </div>
                    ))}
                    <Button disabled={form.processing} type="submit">
                        Apply filters
                    </Button>
                    {filtered && (
                        <Button variant="ghost" asChild>
                            <Link href={url}>Clear</Link>
                        </Button>
                    )}
                </form>
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-left text-sm">
                        <caption className="sr-only">Documents and current versions</caption>
                        <thead className="bg-muted/50">
                            <tr>
                                {['Document', 'Category', 'Status', 'Version', 'Actions'].map((text) => (
                                    <th key={text} scope="col" className="px-4 py-3 font-medium">
                                        {text}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {data.map((doc) => {
                                const version = doc.current_version;
                                return (
                                    <tr key={doc.id} className="border-t">
                                        <td className="min-w-52 px-4 py-3">
                                            <div className="flex items-start gap-2">
                                                <FileText aria-hidden className="text-muted-foreground mt-0.5 size-4 shrink-0" />
                                                <div className="min-w-0 [overflow-wrap:anywhere]">
                                                    <Link className="font-medium underline underline-offset-4" href={route('documents.show', doc.id)}>
                                                        <bdi>{doc.title}</bdi>
                                                    </Link>
                                                    {version && (
                                                        <p className="text-muted-foreground mt-1 text-xs">
                                                            <bdi>{version.original_name}</bdi> · {size(version.file_size)}
                                                        </p>
                                                    )}
                                                </div>
                                            </div>
                                        </td>
                                        <td className="px-4 py-3">{label(doc.category)}</td>
                                        <td className="px-4 py-3">
                                            <Badge
                                                variant={doc.status === 'active' ? 'secondary' : 'outline'}
                                                className={
                                                    doc.status === 'active' ? 'bg-emerald-500/10 text-emerald-700 dark:text-emerald-300' : undefined
                                                }
                                            >
                                                {label(doc.status)}
                                            </Badge>
                                        </td>
                                        <td className="px-4 py-3">{version ? 'v' + version.version_number : 'No file'}</td>
                                        <td className="px-4 py-3">
                                            {version && (
                                                <div className="flex items-center gap-1">
                                                    <Button variant="outline" size="sm" asChild>
                                                        <a
                                                            href={route('documents.preview', doc.id)}
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                            aria-label={'Preview ' + doc.title + ' in a new tab'}
                                                        >
                                                            <Eye />
                                                            Preview
                                                        </a>
                                                    </Button>
                                                    <Button variant="ghost" size="icon" asChild>
                                                        <a
                                                            href={route('documents.download', doc.id)}
                                                            aria-label={'Download ' + doc.title}
                                                            title="Download"
                                                        >
                                                            <Download />
                                                        </a>
                                                    </Button>
                                                </div>
                                            )}
                                        </td>
                                    </tr>
                                );
                            })}
                            {!data.length && (
                                <tr>
                                    <td colSpan={5} className="text-muted-foreground px-4 py-10 text-center">
                                        {meta.current_page > meta.last_page ? (
                                            <Link className="underline" href={url}>
                                                Back to documents
                                            </Link>
                                        ) : filtered ? (
                                            'No documents match these filters.'
                                        ) : (
                                            'No documents yet.'
                                        )}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                {meta.last_page > 1 && meta.current_page <= meta.last_page && (
                    <nav aria-label="Document pages" className="flex items-center gap-3">
                        {links.prev && (
                            <Button variant="outline" asChild>
                                <Link href={links.prev}>Previous</Link>
                            </Button>
                        )}
                        <span className="text-muted-foreground text-sm">
                            Page {meta.current_page} of {meta.last_page}
                        </span>
                        {links.next && (
                            <Button variant="outline" asChild>
                                <Link href={links.next}>Next</Link>
                            </Button>
                        )}
                    </nav>
                )}
            </section>
        </AppLayout>
    );
}
