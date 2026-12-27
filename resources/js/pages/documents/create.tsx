import { DocumentPdfField } from '@/components/document-pdf-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import { Upload } from 'lucide-react';
import { type FormEventHandler } from 'react';

const fieldClass = 'border-input bg-background focus-visible:ring-ring w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2';

export default function CreateDocument({ categories, maxFileKb }: { categories: string[]; maxFileKb: number }) {
    const listUrl = route('documents.index');
    const form = useForm({ title: '', category: 'general', description: '', file: null as File | null });
    const submit: FormEventHandler<HTMLFormElement> = (event) => {
        event.preventDefault();
        if (!form.processing && form.data.file && form.data.title.trim()) {
            form.post(route('documents.store'), { forceFormData: true });
        }
    };
    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Documents', href: listUrl },
                { title: 'Upload document', href: route('documents.create') },
            ]}
        >
            <Head title="Upload document" />
            <section className="max-w-xl space-y-5 p-4 md:p-6">
                <div className="space-y-1">
                    <h1 className="text-xl font-semibold">Upload document</h1>
                    <p className="text-muted-foreground text-sm">This PDF will be saved as version 1 and visible to admins and staff.</p>
                </div>
                <form onSubmit={submit} encType="multipart/form-data">
                    <fieldset disabled={form.processing} className="grid min-w-0 gap-5">
                        <div className="space-y-2">
                            <Label htmlFor="title">Title</Label>
                            <Input
                                id="title"
                                required
                                maxLength={255}
                                dir="auto"
                                value={form.data.title}
                                onChange={(event) => form.setData('title', event.target.value)}
                            />
                            <InputError message={form.errors.title} />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="category">Category</Label>
                            <select
                                className={fieldClass}
                                id="category"
                                value={form.data.category}
                                onChange={(event) => form.setData('category', event.target.value)}
                            >
                                {categories.map((value) => (
                                    <option key={value} value={value}>
                                        {value === 'faq' ? 'FAQ' : value.charAt(0).toUpperCase() + value.slice(1)}
                                    </option>
                                ))}
                            </select>
                            <InputError message={form.errors.category} />
                        </div>
                        <div className="space-y-2">
                            <Label htmlFor="description">Description (optional)</Label>
                            <textarea
                                className={fieldClass}
                                id="description"
                                rows={4}
                                maxLength={5000}
                                dir="auto"
                                value={form.data.description}
                                onChange={(event) => form.setData('description', event.target.value)}
                            />
                            <InputError message={form.errors.description} />
                        </div>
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
                        <div className="flex flex-wrap gap-2">
                            <Button type="submit" disabled={!form.data.title.trim() || !form.data.file || form.processing}>
                                <Upload />
                                {form.processing ? 'Uploading…' : 'Upload document'}
                            </Button>
                            {!form.processing && (
                                <Button variant="outline" asChild>
                                    <Link href={listUrl}>Cancel</Link>
                                </Button>
                            )}
                        </div>
                    </fieldset>
                </form>
            </section>
        </AppLayout>
    );
}
