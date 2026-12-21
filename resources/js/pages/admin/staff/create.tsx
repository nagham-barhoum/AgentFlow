import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm } from '@inertiajs/react';
import { type FormEventHandler } from 'react';

export default function CreateStaff({ status }: { status?: string | null }) {
    const form = useForm({ name: '', email: '', password: '' });
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Dashboard', href: route('dashboard') },
        { title: 'Add employee', href: route('admin.staff.create') },
    ];

    const submit: FormEventHandler = (event) => {
        event.preventDefault();
        form.post(route('admin.staff.store'), {
            onSuccess: () => form.reset(),
            onError: () => form.reset('password'),
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Add employee" />
            <div className="space-y-6 p-4 md:p-6">
                <h1 className="text-xl font-semibold">Add employee</h1>
                {status && (
                    <p role="status" className="text-sm font-medium">
                        {status}
                    </p>
                )}
                <form onSubmit={submit} className="grid max-w-md gap-5">
                    <div className="grid gap-2">
                        <Label htmlFor="staff-name">Name</Label>
                        <Input
                            id="staff-name"
                            value={form.data.name}
                            onChange={(event) => form.setData('name', event.target.value)}
                            aria-invalid={Boolean(form.errors.name)}
                            maxLength={255}
                            required
                        />
                        <InputError message={form.errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="staff-email">Email</Label>
                        <Input
                            id="staff-email"
                            type="email"
                            value={form.data.email}
                            onChange={(event) => form.setData('email', event.target.value)}
                            aria-invalid={Boolean(form.errors.email)}
                            maxLength={255}
                            required
                        />
                        <InputError message={form.errors.email} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="staff-password">Initial password</Label>
                        <Input
                            id="staff-password"
                            type="password"
                            autoComplete="new-password"
                            value={form.data.password}
                            onChange={(event) => form.setData('password', event.target.value)}
                            aria-invalid={Boolean(form.errors.password)}
                            required
                        />
                        <InputError message={form.errors.password} />
                    </div>
                    <Button type="submit" className="justify-self-start" disabled={form.processing}>
                        Create account
                    </Button>
                </form>
            </div>
        </AppLayout>
    );
}
