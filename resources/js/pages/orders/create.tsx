import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { type OrderCustomer } from '@/types/orders';
import { Head, Link, useForm } from '@inertiajs/react';
import { type FormEventHandler } from 'react';

export default function CreateOrder({ customers }: { customers: OrderCustomer[] }) {
    const listUrl = route('orders.index');
    const form = useForm({ customer_id: '', expected_delivery_at: '' });

    const submit: FormEventHandler<HTMLFormElement> = (event) => {
        event.preventDefault();
        form.post(route('orders.store'));
    };

    return (
        <AppLayout breadcrumbs={[{ title: 'Orders', href: listUrl }, { title: 'Add order', href: route('orders.create') }]}>
            <Head title="Add order" />
            <section className="space-y-5 p-4 md:p-6">
                <h1 className="text-xl font-semibold">Add order</h1>
                {customers.length === 0 ? (
                    <div className="max-w-md space-y-3 rounded-lg border p-4">
                        <p className="text-muted-foreground text-sm">Add a customer before creating an order.</p>
                        <Button asChild>
                            <Link href={route('customers.create')}>Add customer</Link>
                        </Button>
                    </div>
                ) : (
                    <form onSubmit={submit} className="grid max-w-md gap-5">
                        <div className="grid gap-2">
                            <Label htmlFor="order-customer">Customer</Label>
                            <select
                                id="order-customer"
                                value={form.data.customer_id}
                                onChange={(event) => form.setData('customer_id', event.target.value)}
                                className="border-input bg-background focus-visible:ring-ring h-10 w-full rounded-md border px-3 text-sm focus-visible:ring-2"
                                required
                                aria-invalid={Boolean(form.errors.customer_id)}
                            >
                                <option value="" disabled>
                                    Select a customer
                                </option>
                                {customers.map((customer) => (
                                    <option key={customer.id} value={customer.id}>
                                        {customer.name} (#{customer.id})
                                    </option>
                                ))}
                            </select>
                            <InputError message={form.errors.customer_id} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="order-deadline">Expected delivery (Riyadh time)</Label>
                            <Input
                                id="order-deadline"
                                type="datetime-local"
                                value={form.data.expected_delivery_at}
                                onChange={(event) => form.setData('expected_delivery_at', event.target.value)}
                                required
                                aria-invalid={Boolean(form.errors.expected_delivery_at)}
                            />
                            <InputError message={form.errors.expected_delivery_at} />
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? 'Adding order…' : 'Add order'}
                            </Button>
                            <Button variant="outline" asChild>
                                <Link href={listUrl}>Back to orders</Link>
                            </Button>
                        </div>
                    </form>
                )}
            </section>
        </AppLayout>
    );
}
