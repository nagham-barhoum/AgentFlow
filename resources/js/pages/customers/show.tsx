import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type Customer } from '@/types';
import { Head, Link } from '@inertiajs/react';

export default function ShowCustomer({ customer, status }: { customer: Customer; status?: string | null }) {
    const listUrl = route('customers.index');

    return (
        <AppLayout breadcrumbs={[{ title: 'Customers', href: listUrl }, { title: customer.name, href: route('customers.show', customer.id) }]}>
            <Head title={customer.name} />
            <section className="space-y-5 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="break-all text-xl font-semibold">{customer.name}</h1>
                    <Button asChild>
                        <Link href={route('customers.edit', customer.id)}>Edit customer</Link>
                    </Button>
                </div>
                {status && (
                    <p role="status" className="text-sm font-medium">
                        {status}
                    </p>
                )}
                <dl className="grid max-w-lg gap-4 rounded-lg border p-4 text-sm sm:grid-cols-2">
                    <div className="space-y-1">
                        <dt className="text-muted-foreground">Email</dt>
                        <dd className="break-all">{customer.email ?? '—'}</dd>
                    </div>
                    <div className="space-y-1">
                        <dt className="text-muted-foreground">Phone</dt>
                        <dd>{customer.phone ?? '—'}</dd>
                    </div>
                </dl>
                <Link href={listUrl} className="text-sm underline underline-offset-4">
                    Back to customers
                </Link>
            </section>
        </AppLayout>
    );
}
