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

type Entry = { id: number; type: 'comment' | 'resolution'; body: string; author: string | null; created_at: string };
const fieldClass = 'w-full rounded-md border bg-background px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-ring';

export default function ShowTicket({
    ticket,
    entries,
    nextStatus,
    status,
}: {
    entries: Entry[];
    ticket: SupportTicket;
    nextStatus: TicketStatus;
    status?: string | null;
}) {
    const listUrl = route('support-tickets.index');
    const comment = useForm({ body: '' });
    const form = useForm({ status: nextStatus, resolution: '' });

    const updateStatus = () => {
        form.transform((data) => ({ ...data, status: nextStatus }));
        form.patch(route('support-tickets.status.update', ticket.id), { preserveScroll: true, onSuccess: () => form.reset('resolution') });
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
                <section className="space-y-4 rounded-lg border p-4">
                    <div>
                        <h2 className="font-semibold">Internal history</h2>
                        <p className="text-muted-foreground text-sm">
                            Only admins and staff can see these comments and resolutions. Times shown in Riyadh.
                        </p>
                    </div>
                    <ol className="space-y-3">
                        {entries.map((entry) => (
                            <li
                                key={entry.id}
                                className={
                                    entry.type === 'resolution'
                                        ? 'rounded-md border-l-4 border-emerald-500 bg-emerald-500/10 p-3'
                                        : 'border-l-2 px-3 py-1'
                                }
                            >
                                <div className="flex flex-wrap items-baseline gap-2 text-sm">
                                    <strong>{entry.type === 'resolution' ? 'Resolution' : 'Comment'}</strong>
                                    <span className="break-all">{entry.author ?? 'Deleted user'}</span>
                                    <time className="text-muted-foreground text-xs" dateTime={entry.created_at}>
                                        {localTime.format(new Date(entry.created_at))}
                                    </time>
                                </div>
                                <p dir="auto" className="mt-1 text-sm [overflow-wrap:anywhere] whitespace-pre-wrap">
                                    {entry.body}
                                </p>
                            </li>
                        ))}
                    </ol>
                    <form
                        className="space-y-2"
                        onSubmit={(event) => {
                            event.preventDefault();
                            comment.post(route('support-tickets.comments.store', ticket.id), {
                                preserveScroll: true,
                                onSuccess: () => comment.reset(),
                            });
                        }}
                    >
                        <label className="text-sm font-medium" htmlFor="comment">
                            Internal comment
                        </label>
                        <textarea
                            id="comment"
                            dir="auto"
                            rows={3}
                            className={fieldClass}
                            required
                            maxLength={5000}
                            value={comment.data.body}
                            onChange={(event) => comment.setData('body', event.target.value)}
                        />
                        <InputError role="alert" message={comment.errors.body} />
                        <Button variant="outline" disabled={comment.processing || !comment.data.body.trim()}>
                            Add comment
                        </Button>
                    </form>
                </section>
                {nextStatus === 'resolved' && (
                    <div className="space-y-2">
                        <label htmlFor="resolution" className="text-sm font-semibold">
                            Resolution (required)
                        </label>
                        <textarea
                            id="resolution"
                            dir="auto"
                            required
                            maxLength={5000}
                            rows={3}
                            className={fieldClass}
                            placeholder="How did you fix the issue?"
                            value={form.data.resolution}
                            onChange={(event) => form.setData('resolution', event.target.value)}
                        />
                        <InputError role="alert" message={form.errors.resolution} />
                    </div>
                )}
                <div className="flex flex-wrap gap-2">
                    <Button
                        type="button"
                        disabled={form.processing || (nextStatus === 'resolved' && !form.data.resolution.trim())}
                        onClick={updateStatus}
                    >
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
