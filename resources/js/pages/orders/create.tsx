import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { type OrderCustomer } from '@/types/orders';
import { Head, Link, useForm } from '@inertiajs/react';
import { CalendarDays } from 'lucide-react';
import { type FormEventHandler, useRef, useState } from 'react';

const hours = Array.from({ length: 24 }, (_, hour) => String(hour).padStart(2, '0'));
const minutes = Array.from({ length: 60 }, (_, minute) => String(minute).padStart(2, '0'));
const selectClass = 'border-input bg-background focus-visible:ring-ring h-10 w-full rounded-md border px-3 text-sm focus-visible:ring-2';

export default function CreateOrder({ customers }: { customers: OrderCustomer[] }) {
    const listUrl = route('orders.index');
    const form = useForm({ customer_id: '', expected_delivery_at: '' });
    const dateInput = useRef<HTMLInputElement>(null);
    const [date, setDate] = useState('');
    const [hour, setHour] = useState('');
    const [minute, setMinute] = useState('00');
    const deadlineError = form.errors.expected_delivery_at;

    const openCalendar = () => {
        const input = dateInput.current;

        if (!input) return;

        if (typeof input.showPicker === 'function') {
            try {
                input.showPicker();
                return;
            } catch {
                // Fall back to the native input on browsers that block showPicker.
            }
        }

        input.focus();
    };

    const submit: FormEventHandler<HTMLFormElement> = (event) => {
        event.preventDefault();
        form.transform((data) => ({ ...data, expected_delivery_at: `${date}T${hour}:${minute}` }));
        form.post(route('orders.store'));
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Orders', href: listUrl },
                { title: 'Add order', href: route('orders.create') },
            ]}
        >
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
                                className={selectClass}
                                required
                                aria-invalid={Boolean(form.errors.customer_id)}
                                aria-describedby={form.errors.customer_id ? 'order-customer-error' : undefined}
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
                            <InputError id="order-customer-error" message={form.errors.customer_id} />
                        </div>
                        <fieldset className="min-w-0 space-y-3" aria-describedby={deadlineError ? 'order-deadline-error' : undefined}>
                            <legend className="text-sm font-medium">Expected delivery (Riyadh time)</legend>
                            <div className="grid gap-2">
                                <Label htmlFor="order-date">Date</Label>
                                <div className="flex flex-wrap gap-2">
                                    <Input
                                        ref={dateInput}
                                        id="order-date"
                                        type="date"
                                        className="min-w-36 flex-1"
                                        value={date}
                                        onChange={(event) => setDate(event.target.value)}
                                        required
                                        aria-invalid={Boolean(deadlineError)}
                                    />
                                    <Button type="button" variant="outline" onClick={openCalendar}>
                                        <CalendarDays aria-hidden="true" />
                                        Open calendar
                                    </Button>
                                </div>
                            </div>
                            <div className="grid grid-cols-2 gap-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="order-hour">Hour</Label>
                                    <select
                                        id="order-hour"
                                        className={selectClass}
                                        value={hour}
                                        onChange={(event) => setHour(event.target.value)}
                                        required
                                        aria-invalid={Boolean(deadlineError)}
                                    >
                                        <option value="" disabled>
                                            Select hour
                                        </option>
                                        {hours.map((value) => (
                                            <option key={value} value={value}>
                                                {value}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="order-minute">Minute</Label>
                                    <select
                                        id="order-minute"
                                        className={selectClass}
                                        value={minute}
                                        onChange={(event) => setMinute(event.target.value)}
                                        required
                                        aria-invalid={Boolean(deadlineError)}
                                    >
                                        {minutes.map((value) => (
                                            <option key={value} value={value}>
                                                {value}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>
                            <InputError id="order-deadline-error" message={deadlineError} role="alert" />
                        </fieldset>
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
