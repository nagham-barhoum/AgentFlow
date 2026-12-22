import InputError from '@/components/input-error';
import { ticketPriorityLabels } from '@/components/support-ticket-badges';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { type TicketCustomer, type TicketPriority } from '@/types/support-tickets';
import { Head, Link, useForm } from '@inertiajs/react';
import { type FormEventHandler } from 'react';

const fieldClass = 'border-input bg-background focus-visible:ring-ring w-full rounded-md border px-3 text-sm focus-visible:ring-2';
const priorities: TicketPriority[] = ['low', 'normal', 'high'];

export default function CreateTicket({ customers }: { customers: TicketCustomer[] }) {
    const listUrl = route('support-tickets.index');
    const form = useForm({ customer_id: '', subject: '', description: '', priority: 'normal' as TicketPriority });
    const submit: FormEventHandler<HTMLFormElement> = (event) => {
        event.preventDefault();
        form.post(route('support-tickets.store'));
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Support Tickets', href: listUrl },
                { title: 'Add ticket', href: route('support-tickets.create') },
            ]}
        >
            <Head title="Add ticket" />
            <section className="space-y-5 p-4 md:p-6">
                <h1 className="text-xl font-semibold">Add ticket</h1>
                {customers.length === 0 ? (
                    <div className="max-w-lg space-y-3 rounded-lg border p-4">
                        <p className="text-muted-foreground text-sm">Add a customer before creating a support ticket.</p>
                        <Button asChild>
                            <Link href={route('customers.create')}>Add customer</Link>
                        </Button>
                    </div>
                ) : (
                    <form onSubmit={submit} className="grid max-w-lg gap-5">
                        <div className="grid gap-2">
                            <Label htmlFor="ticket-customer">Customer</Label>
                            <select
                                id="ticket-customer"
                                value={form.data.customer_id}
                                onChange={(event) => form.setData('customer_id', event.target.value)}
                                className={`${fieldClass} h-10`}
                                required
                                aria-invalid={Boolean(form.errors.customer_id)}
                                aria-describedby={form.errors.customer_id ? 'ticket-customer-error' : undefined}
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
                            <InputError id="ticket-customer-error" message={form.errors.customer_id} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="ticket-subject">Subject</Label>
                            <Input
                                id="ticket-subject"
                                value={form.data.subject}
                                onChange={(event) => form.setData('subject', event.target.value)}
                                maxLength={150}
                                required
                                aria-invalid={Boolean(form.errors.subject)}
                                aria-describedby={form.errors.subject ? 'ticket-subject-error' : undefined}
                            />
                            <InputError id="ticket-subject-error" message={form.errors.subject} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="ticket-description">Description</Label>
                            <textarea
                                id="ticket-description"
                                value={form.data.description}
                                onChange={(event) => form.setData('description', event.target.value)}
                                className={`${fieldClass} min-h-32 resize-y py-2`}
                                rows={5}
                                maxLength={16000}
                                required
                                aria-invalid={Boolean(form.errors.description)}
                                aria-describedby={form.errors.description ? 'ticket-description-error' : undefined}
                            />
                            <InputError id="ticket-description-error" message={form.errors.description} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="ticket-priority">Priority</Label>
                            <select
                                id="ticket-priority"
                                value={form.data.priority}
                                onChange={(event) => form.setData('priority', event.target.value as TicketPriority)}
                                className={`${fieldClass} h-10`}
                                aria-invalid={Boolean(form.errors.priority)}
                                aria-describedby={form.errors.priority ? 'ticket-priority-error' : undefined}
                            >
                                {priorities.map((priority) => (
                                    <option key={priority} value={priority}>
                                        {ticketPriorityLabels[priority]}
                                    </option>
                                ))}
                            </select>
                            <InputError id="ticket-priority-error" message={form.errors.priority} />
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? 'Adding ticket…' : 'Add ticket'}
                            </Button>
                            <Button variant="outline" asChild>
                                <Link href={listUrl}>Back to tickets</Link>
                            </Button>
                        </div>
                    </form>
                )}
            </section>
        </AppLayout>
    );
}
