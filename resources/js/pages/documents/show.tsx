import { DocumentPdfField } from '@/components/document-pdf-field';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { documentLabel, fileSize } from '@/lib/documents';
import { Head, Link, useForm } from '@inertiajs/react';
import { Archive, ArchiveRestore, ArrowLeft, Download, Eye, FileText, Upload } from 'lucide-react';
import { useState } from 'react';

interface Version {
    id: number;
    version_number: number;
    original_name: string;
    file_size: number;
    change_notes: string | null;
    uploader: string | null;
    created_at: string | null;
}
interface DocumentDetails {
    id: number;
    title: string;
    description: string | null;
    category: string;
    status: 'active' | 'archived';
    creator: string | null;
    created_at: string | null;
    versions: Version[];
}

const time = new Intl.DateTimeFormat('en-GB', { dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Riyadh' });
function Timestamp({ value }: { value: string | null }) {
    return value ? <time dateTime={value}>{time.format(new Date(value))}</time> : <>Date unavailable</>;
}

interface Props {
    document: DocumentDetails;
    canChangeStatus: boolean;
    canUploadVersion: boolean;
    maxFileKb: number;
    message: string | null;
}

function StatusAction({ doc }: { doc: DocumentDetails }) {
    const [open, setOpen] = useState(false);
    const archived = doc.status === 'archived';
    const action = archived ? 'Restore' : 'Archive';
    const Icon = archived ? ArchiveRestore : Archive;
    const form = useForm({ status: archived ? 'active' : 'archived' });
    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (form.processing) return;
                form.clearErrors();
                setOpen(next);
            }}
        >
            <DialogTrigger asChild>
                <Button type="button" variant={archived ? 'default' : 'outline'}>
                    <Icon />
                    {action} document
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle className="[overflow-wrap:anywhere]">
                        {action} “<bdi>{doc.title}</bdi>”?
                    </DialogTitle>
                    <DialogDescription>
                        {archived
                            ? 'This document will return to the active list. Admins can upload new versions again. The current version will stay the same.'
                            : 'This document will leave the active list. All versions will remain available to preview and download. Restore the document to upload another version.'}
                    </DialogDescription>
                </DialogHeader>
                <InputError role="alert" message={form.errors.status} />
                <DialogFooter>
                    <DialogClose asChild>
                        <Button type="button" variant="outline" disabled={form.processing}>
                            Cancel
                        </Button>
                    </DialogClose>
                    <Button
                        type="button"
                        disabled={form.processing}
                        onClick={() => {
                            if (!form.processing)
                                form.patch(route('documents.status.update', doc.id), { preserveScroll: true, onSuccess: () => setOpen(false) });
                        }}
                    >
                        {form.processing ? (archived ? 'Restoring…' : 'Archiving…') : action + ' document'}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

function DocumentActions({
    doc,
    maxFileKb,
    canUploadVersion,
    canChangeStatus,
}: {
    doc: DocumentDetails;
    maxFileKb: number;
    canUploadVersion: boolean;
    canChangeStatus: boolean;
}) {
    const documentId = doc.id;
    const [open, setOpen] = useState(false);
    const form = useForm({ file: null as File | null, change_notes: '' });
    const close = () => {
        form.reset();
        form.clearErrors();
        setOpen(false);
    };
    if (!open || !canUploadVersion)
        return (
            <div className="flex flex-wrap gap-2">
                {canUploadVersion && (
                    <Button onClick={() => setOpen(true)}>
                        <Upload />
                        Upload new version
                    </Button>
                )}
                {canChangeStatus && <StatusAction key={doc.status} doc={doc} />}
            </div>
        );
    return (
        <form
            className="space-y-4 rounded-lg border p-4"
            encType="multipart/form-data"
            onSubmit={(event) => {
                event.preventDefault();
                if (form.processing || !form.data.file) return;
                form.post(route('documents.versions.store', documentId), { forceFormData: true, onSuccess: close, preserveScroll: 'errors' });
            }}
        >
            <div className="space-y-1">
                <h2 className="font-semibold">Upload new version</h2>
                <p className="text-muted-foreground text-sm">
                    This PDF will become the current version. Earlier files will remain in the version history.
                </p>
            </div>
            <fieldset disabled={form.processing} className="grid min-w-0 gap-4">
                <DocumentPdfField
                    maxFileKb={maxFileKb}
                    processing={form.processing}
                    percentage={form.progress?.percentage}
                    error={form.errors.file}
                    onSelect={(file, error) => {
                        form.setData('file', file);
                        if (error) form.setError('file', error);
                        else form.clearErrors('file');
                    }}
                />
                <div className="space-y-2">
                    <Label htmlFor="change-notes">Change notes (optional)</Label>
                    <textarea
                        id="change-notes"
                        dir="auto"
                        rows={3}
                        maxLength={5000}
                        className="border-input bg-background focus-visible:ring-ring w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2"
                        placeholder="What changed in this version?"
                        value={form.data.change_notes}
                        onChange={(event) => form.setData('change_notes', event.target.value)}
                    />
                    <InputError role="alert" message={form.errors.change_notes} />
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button type="submit" disabled={!form.data.file || form.processing}>
                        <Upload />
                        {form.processing ? 'Uploading…' : 'Upload version'}
                    </Button>
                    <Button type="button" variant="outline" onClick={close}>
                        Cancel
                    </Button>
                </div>
            </fieldset>
        </form>
    );
}

export default function ShowDocument({ document: doc, canUploadVersion, canChangeStatus, maxFileKb, message }: Props) {
    const list = route('documents.index');
    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Documents', href: list },
                { title: doc.title, href: route('documents.show', doc.id) },
            ]}
        >
            <Head title={doc.title} />
            <section className="w-full max-w-4xl space-y-6 p-4 [overflow-wrap:anywhere] md:p-6">
                <header className="space-y-3">
                    <div className="flex flex-wrap items-center gap-2">
                        <Badge variant="outline">{documentLabel(doc.category)}</Badge>
                        <Badge variant="secondary">{documentLabel(doc.status)}</Badge>
                    </div>
                    <h1 className="text-2xl font-semibold" dir="auto">
                        {doc.title}
                    </h1>
                    <p className="text-muted-foreground text-sm">
                        Created by <bdi>{doc.creator ?? 'Deleted user'}</bdi> · <Timestamp value={doc.created_at} /> (Riyadh)
                    </p>
                    <p className="text-sm leading-relaxed whitespace-pre-wrap" dir="auto">
                        {doc.description || 'No description provided.'}
                    </p>
                </header>
                {message && (
                    <p role="status" className="text-sm font-medium">
                        {message}
                    </p>
                )}
                {doc.status === 'archived' && (
                    <p className="bg-muted/50 rounded-lg border p-3 text-sm">
                        This document is archived. You can still preview and download all versions.
                    </p>
                )}
                {(canChangeStatus || canUploadVersion) && (
                    <DocumentActions
                        key={doc.id + '-' + doc.status}
                        doc={doc}
                        maxFileKb={maxFileKb}
                        canChangeStatus={canChangeStatus}
                        canUploadVersion={canUploadVersion}
                    />
                )}
                <section aria-labelledby="history" className="space-y-3">
                    <div className="flex flex-wrap items-baseline justify-between gap-2 border-t pt-5">
                        <h2 id="history" className="font-semibold">
                            Version history ({doc.versions.length})
                        </h2>
                        <span className="text-muted-foreground text-xs">Newest first · Riyadh time</span>
                    </div>
                    {!doc.versions.length && <p className="text-muted-foreground rounded-lg border p-5 text-sm">No versions available.</p>}
                    <ol className="space-y-3">
                        {doc.versions.map((version, index) => {
                            const params = { document: doc.id, version: version.id };
                            const name = 'Version ' + version.version_number;
                            return (
                                <li key={version.id} className="space-y-3 rounded-lg border p-4 text-sm">
                                    <div className="flex flex-wrap items-center justify-between gap-3">
                                        <div className="flex items-center gap-2">
                                            <h3 className="font-semibold">{name}</h3>
                                            {index === 0 && (
                                                <Badge variant="secondary" className="bg-emerald-500/10 text-emerald-700 dark:text-emerald-300">
                                                    Current
                                                </Badge>
                                            )}
                                        </div>
                                        <div className="flex flex-wrap gap-2">
                                            <Button variant="outline" size="sm" asChild>
                                                <a
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    href={route('documents.versions.preview', params)}
                                                    aria-label={'Preview ' + name + ' in a new tab'}
                                                >
                                                    <Eye />
                                                    Preview
                                                </a>
                                            </Button>
                                            <Button variant="outline" size="sm" asChild>
                                                <a href={route('documents.versions.download', params)} aria-label={'Download ' + name}>
                                                    <Download />
                                                    Download
                                                </a>
                                            </Button>
                                        </div>
                                    </div>
                                    <div className="space-y-1">
                                        <p className="flex items-center gap-2">
                                            <FileText className="text-muted-foreground size-4 shrink-0" aria-hidden />
                                            <bdi>{version.original_name}</bdi>
                                            <span className="text-muted-foreground shrink-0">{fileSize(version.file_size)}</span>
                                        </p>
                                        <p className="text-muted-foreground">
                                            Uploaded by <bdi>{version.uploader ?? 'Deleted user'}</bdi> · <Timestamp value={version.created_at} />
                                        </p>
                                    </div>
                                    <p dir="auto" className="bg-muted/50 rounded-md px-3 py-2 whitespace-pre-wrap">
                                        {version.change_notes || (version.version_number === 1 ? 'Initial upload' : 'No change notes provided.')}
                                    </p>
                                </li>
                            );
                        })}
                    </ol>
                </section>
                <Button variant="outline" asChild>
                    <Link href={list}>
                        <ArrowLeft />
                        Back to documents
                    </Link>
                </Button>
            </section>
        </AppLayout>
    );
}
