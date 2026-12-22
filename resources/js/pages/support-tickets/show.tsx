import InputError from '@/components/input-error';
import { TicketPriorityBadge, TicketStatusBadge } from '@/components/support-ticket-badges';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type SupportTicket, type TicketStatus } from '@/types/support-tickets';
import { Head, Link, useForm } from '@inertiajs/react';

const actionLabels: Record<TicketStatus, string> = {
    in_progress: 'Start working',
    resolved: 'Resolve ticket',
    open: 'Reopen ticket',
};

const localTime = new Intl.DateTimeFormat('en-GB', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'Asia/Riyadh',
});

export default function ShowTicket({ ticket, nextStatus, status }: { ticket: SupportTicket; nextStatus: TicketStatus; status?: string | null }) {
    const listUrl = route('support-tickets.index');
    const form = useForm({ status: nextStatus });

    const updateStatus = () => {
        form.transform(() => ({ status: nextStatus }));
        form.patch(route('support-tickets.status.update', ticket.id), { preserveScroll: true });
    };

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Support Tickets', href: listUrl },
                { title: ticket.ticket_number, href: route('support-tickets.show', ticket.id) },
            ]}
        >
            <Head title={ticket.subject} />
            <section className="max-w-3xl space-y-5 p-4 md:p-6">
                <div className="space-y-1">
                    <p className="text-muted-foreground text-sm break-all">{ticket.ticket_number}</p>
                    <h1 className="text-xl font-semibold break-words">{ticket.subject}</h1>
                </div>
                {status && (
                    <p role="status" className="text-sm font-medium">
                        {status}
                    </p>
                )}
                <dl className="grid grid-cols-2 gap-4 rounded-lg border p-4 text-sm sm:grid-cols-3">
                    <div className="col-span-2 min-w-0 space-y-1 sm:col-span-1">
                        <dt className="text-muted-foreground">Customer</dt>
                        <dd className="break-words">
                            <Link href={route('customers.show', ticket.customer.id)} className="font-medium underline underline-offset-4">
                                {ticket.customer.name}
                            </Link>
                        </dd>
                    </div>
                    <div className="space-y-1">
                        <dt className="text-muted-foreground">Priority</dt>
                        <dd>
                            <TicketPriorityBadge priority={ticket.priority} />
                        </dd>
                    </div>
                    <div className="space-y-1">
                        <dt className="text-muted-foreground">Status</dt>
                        <dd>
                            <TicketStatusBadge status={ticket.status} />
                        </dd>
                    </div>
                    {ticket.resolved_at && (
                        <div className="col-span-full space-y-1">
                            <dt className="text-muted-foreground">Resolved (Riyadh time)</dt>
                            <dd>
                                <time dateTime={ticket.resolved_at}>{localTime.format(new Date(ticket.resolved_at))}</time>
                            </dd>
                        </div>
                    )}
                </dl>
                <section className="space-y-2" aria-labelledby="ticket-description-heading">
                    <h2 id="ticket-description-heading" className="text-sm font-semibold">
                        Description
                    </h2>
                    <p className="text-sm leading-relaxed [overflow-wrap:anywhere] break-words whitespace-pre-wrap">{ticket.description}</p>
                </section>
                <div className="flex flex-wrap gap-2">
                    <Button type="button" disabled={form.processing} onClick={updateStatus}>
                        {form.processing ? 'Updating…' : actionLabels[nextStatus]}
                    </Button>
                    <Button variant="outline" asChild>
                        <Link href={listUrl}>Back to tickets</Link>
                    </Button>
                </div>
                <InputError role="alert" message={form.errors.status} />
            </section>
        </AppLayout>
    );
}
