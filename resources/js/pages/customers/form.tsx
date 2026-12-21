import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { type Customer } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { type FormEventHandler } from 'react';

export default function CustomerForm({ customer }: { customer?: Customer }) {
    const title = customer ? 'Edit customer' : 'Add customer';
    const listUrl = route('customers.index');
    const backUrl = customer ? route('customers.show', customer.id) : listUrl;
    const formUrl = customer ? route('customers.edit', customer.id) : route('customers.create');
    const form = useForm({
        name: customer?.name ?? '',
        email: customer?.email ?? '',
        phone: customer?.phone ?? '',
    });

    const submit: FormEventHandler<HTMLFormElement> = (event) => {
        event.preventDefault();

        if (customer) {
            form.put(route('customers.update', customer.id));
        } else {
            form.post(route('customers.store'));
        }
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Customers', href: listUrl }, { title, href: formUrl }]}>
            <Head title={title} />
            <section className="space-y-5 p-4 md:p-6">
                <h1 className="text-xl font-semibold">{title}</h1>
                <form onSubmit={submit} className="grid max-w-md gap-5">
                    <div className="grid gap-2">
                        <Label htmlFor="customer-name">Name</Label>
                        <Input
                            id="customer-name"
                            value={form.data.name}
                            onChange={(event) => form.setData('name', event.target.value)}
                            maxLength={150}
                            required
                            aria-invalid={Boolean(form.errors.name)}
                        />
                        <InputError message={form.errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="customer-email">Email (optional)</Label>
                        <Input
                            id="customer-email"
                            type="email"
                            value={form.data.email}
                            onChange={(event) => form.setData('email', event.target.value)}
                            maxLength={254}
                            aria-invalid={Boolean(form.errors.email)}
                        />
                        <InputError message={form.errors.email} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="customer-phone">Phone (optional)</Label>
                        <Input
                            id="customer-phone"
                            type="tel"
                            value={form.data.phone}
                            onChange={(event) => form.setData('phone', event.target.value)}
                            maxLength={32}
                            aria-invalid={Boolean(form.errors.phone)}
                        />
                        <InputError message={form.errors.phone} />
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button type="submit" disabled={form.processing}>
                            {customer ? 'Save changes' : 'Add customer'}
                        </Button>
                        <Button asChild variant="outline">
                            <Link href={backUrl}>Cancel</Link>
                        </Button>
                    </div>
                </form>
            </section>
        </AppLayout>
    );
}
