import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { type Customer } from '@/types';
import { Head, Link, useForm } from '@inertiajs/react';
import { type FormEventHandler } from 'react';

interface CustomersProps {
    customers: {
        data: Customer[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    search: string | null;
}

export default function CustomerIndex({ customers, search }: CustomersProps) {
    const form = useForm({ search: search ?? '' });
    const submit: FormEventHandler<HTMLFormElement> = (event) => {
        event.preventDefault();
        form.get(route('customers.index'), { preserveScroll: true });
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Customers', href: route('customers.index') }]}>
            <Head title="Customers" />
            <section className="space-y-5 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-xl font-semibold">Customers</h1>
                    <Button asChild>
                        <Link href={route('customers.create')}>Add customer</Link>
                    </Button>
                </div>
                <form onSubmit={submit} className="max-w-lg space-y-2">
                    <Label htmlFor="customer-search">Search by name, email or phone</Label>
                    <div className="flex flex-wrap gap-2">
                        <Input
                            id="customer-search"
                            type="search"
                            className="min-w-36 flex-1"
                            value={form.data.search}
                            onChange={(event) => form.setData('search', event.target.value)}
                            maxLength={254}
                        />
                        <Button type="submit" variant="outline" disabled={form.processing}>
                            Search
                        </Button>
                        {search && (
                            <Button variant="ghost" asChild>
                                <Link href={route('customers.index')}>Clear</Link>
                            </Button>
                        )}
                    </div>
                    <InputError message={form.errors.search} />
                </form>
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-left text-sm">
                        <caption className="sr-only">Customer records</caption>
                        <thead className="bg-muted/50">
                            <tr>
                                <th scope="col" className="px-4 py-3 font-medium">
                                    Name
                                </th>
                                <th scope="col" className="px-4 py-3 font-medium">
                                    Email
                                </th>
                                <th scope="col" className="px-4 py-3 font-medium">
                                    Phone
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {customers.data.map((customer) => (
                                <tr key={customer.id} className="border-t">
                                    <td className="px-4 py-3">
                                        <Link href={route('customers.show', customer.id)} className="font-medium underline underline-offset-4">
                                            {customer.name}
                                        </Link>
                                    </td>
                                    <td className="px-4 py-3">{customer.email ?? '—'}</td>
                                    <td className="px-4 py-3">{customer.phone ?? '—'}</td>
                                </tr>
                            ))}
                            {customers.data.length === 0 && (
                                <tr>
                                    <td colSpan={3} className="text-muted-foreground px-4 py-6">
                                        {search ? 'No customers match your search.' : 'No customers yet.'}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                {(customers.last_page > 1 || customers.prev_page_url) && (
                    <nav aria-label="Customer pages" className="flex flex-wrap items-center gap-3">
                        {customers.prev_page_url && (
                            <Button variant="outline" asChild>
                                <Link href={customers.prev_page_url}>Previous</Link>
                            </Button>
                        )}
                        <span className="text-muted-foreground text-sm">
                            Page {customers.current_page} of {customers.last_page}
                        </span>
                        {customers.next_page_url && (
                            <Button variant="outline" asChild>
                                <Link href={customers.next_page_url}>Next</Link>
                            </Button>
                        )}
                    </nav>
                )}
            </section>
        </AppLayout>
    );
}
