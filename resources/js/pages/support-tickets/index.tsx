import { TicketPriorityBadge, TicketStatusBadge } from '@/components/support-ticket-badges';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type TicketSummary } from '@/types/support-tickets';
import { Head, Link } from '@inertiajs/react';

interface TicketListProps {
    tickets: {
        data: TicketSummary[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}

export default function TicketList({ tickets }: TicketListProps) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Support Tickets', href: route('support-tickets.index') }]}>
            <Head title="Support Tickets" />
            <section className="space-y-5 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-xl font-semibold">Support Tickets</h1>
                    <Button asChild>
                        <Link href={route('support-tickets.create')}>Add ticket</Link>
                    </Button>
                </div>
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-left text-sm">
                        <caption className="sr-only">Support tickets</caption>
                        <thead className="bg-muted/50">
                            <tr>
                                <th scope="col" className="px-3 py-3 font-medium md:px-4">
                                    Ticket
                                </th>
                                <th scope="col" className="px-3 py-3 font-medium md:px-4">
                                    Customer
                                </th>
                                <th scope="col" className="px-3 py-3 font-medium md:px-4">
                                    Priority
                                </th>
                                <th scope="col" className="px-3 py-3 font-medium md:px-4">
                                    Status
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {tickets.data.map((ticket) => (
                                <tr key={ticket.id} className="border-t align-top">
                                    <td className="px-3 py-3 md:px-4">
                                        <Link
                                            href={route('support-tickets.show', ticket.id)}
                                            className="font-medium break-words underline underline-offset-4"
                                        >
                                            {ticket.subject}
                                        </Link>
                                        <p className="text-muted-foreground mt-1 text-xs break-all">{ticket.ticket_number}</p>
                                    </td>
                                    <td className="px-3 py-3 break-words md:px-4">{ticket.customer.name}</td>
                                    <td className="px-3 py-3 md:px-4">
                                        <TicketPriorityBadge priority={ticket.priority} />
                                    </td>
                                    <td className="px-3 py-3 whitespace-nowrap md:px-4">
                                        <TicketStatusBadge status={ticket.status} />
                                    </td>
                                </tr>
                            ))}
                            {tickets.data.length === 0 && (
                                <tr>
                                    <td colSpan={4} className="text-muted-foreground px-4 py-6">
                                        {tickets.current_page > 1 ? 'No tickets on this page.' : 'No support tickets yet.'}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                {(tickets.prev_page_url || tickets.next_page_url) && (
                    <nav aria-label="Ticket pages" className="flex flex-wrap items-center gap-3">
                        {tickets.prev_page_url && (
                            <Button variant="outline" asChild>
                                <Link href={tickets.prev_page_url}>Previous</Link>
                            </Button>
                        )}
                        <p className="text-muted-foreground text-sm">
                            Page {tickets.current_page} of {tickets.last_page}
                        </p>
                        {tickets.next_page_url && (
                            <Button variant="outline" asChild>
                                <Link href={tickets.next_page_url}>Next</Link>
                            </Button>
                        )}
                    </nav>
                )}
            </section>
        </AppLayout>
    );
}
