import AppLayout from '@/layouts/app-layout';
import { Head, Link } from '@inertiajs/react';
import { ArrowUpRight, BookOpen, CircleCheck, Clock3, LifeBuoy, Package, Users } from 'lucide-react';

type Item = { id: number; title: string; customer: string; date: string };
type Summary = {
    asOf: string;
    customers: number;
    newCustomers: number;
    orders: number;
    newOrders: number;
    orderStatuses: Record<string, number>;
    overdue: number;
    overdueWeek: number;
    unresolved: number;
    priorities: Record<string, number>;
    resolved: number;
    averageHours: number | null;
    activeDocs: number;
    archivedDocs: number;
    lateOrders: Item[];
    urgentTickets: Item[];
};
const date = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Riyadh', dateStyle: 'medium', timeStyle: 'short' });
const shades: Record<string, string> = {
    pending: '#d97706',
    processing: '#6366f1',
    shipped: '#0284c7',
    delivered: '#0d9488',
    cancelled: '#94a3b8',
    high: '#e05252',
    normal: '#d99b2b',
    low: '#0d9488',
};

function Breakdown({ title, values, total, ring = false }: { title: string; values: Record<string, number>; total: number; ring?: boolean }) {
    const rows = Object.entries(values);
    const stops = rows.map(([key, count], i) => {
        const start = rows.slice(0, i).reduce((sum, [, n]) => sum + n, 0);
        return shades[key] + ' ' + (start * 100) / (total || 1) + '% ' + ((start + count) * 100) / (total || 1) + '%';
    });
    return (
        <section className="rounded-xl border p-5">
            <h2 className="font-semibold">{title}</h2>
            <div className="mt-5 flex flex-wrap items-center gap-6">
                {ring && (
                    <div
                        aria-hidden
                        className="bg-muted mx-auto grid size-36 place-items-center rounded-full"
                        style={{ backgroundImage: total ? 'conic-gradient(' + stops.join(',') + ')' : undefined }}
                    >
                        <div className="bg-background grid size-28 content-center rounded-full text-center">
                            <strong className="text-2xl">{total}</strong>
                            <span className="text-muted-foreground text-xs">Unresolved</span>
                        </div>
                    </div>
                )}
                <ul className="min-w-36 flex-1 space-y-3 text-sm">
                    {rows.map(([key, count]) => (
                        <li key={key} className="flex items-center gap-3">
                            {ring && <span className="size-2.5 rounded-full" style={{ backgroundColor: shades[key] }} />}
                            <span className="w-20 capitalize">{key}</span>
                            {!ring && (
                                <div className="bg-muted h-2 flex-1 overflow-hidden rounded-full">
                                    <div
                                        className="h-full rounded-full"
                                        style={{ width: (count * 100) / (total || 1) + '%', backgroundColor: shades[key] }}
                                    />
                                </div>
                            )}
                            <span className="ml-auto min-w-8 text-right font-medium tabular-nums">{count}</span>
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    );
}

function ActionList({ tickets = false, items }: { tickets?: boolean; items: Item[] }) {
    return (
        <section className="min-w-0 rounded-xl border p-5">
            <h2 className="font-semibold">{tickets ? 'High-priority unresolved tickets' : 'Oldest overdue orders'}</h2>
            {!items.length && <p className="text-muted-foreground mt-5 text-sm">{tickets ? 'No urgent tickets.' : 'No overdue orders.'}</p>}
            <ul className="mt-2 divide-y">
                {items.map((row) => (
                    <li key={row.id}>
                        <Link
                            className="hover:bg-muted/50 flex flex-wrap items-center justify-between gap-2 py-3 text-sm"
                            href={tickets ? route('support-tickets.show', row.id) : route('orders.show', row.id)}
                        >
                            <div className="min-w-0 [overflow-wrap:anywhere]">
                                <p className="font-medium">{row.title}</p>
                                <p className="text-muted-foreground text-xs">{row.customer}</p>
                            </div>
                            <span className="text-muted-foreground flex items-center gap-1 text-xs">
                                {tickets ? 'Opened' : 'Due'} {date.format(new Date(row.date))}
                                <ArrowUpRight className="size-4" />
                            </span>
                        </Link>
                    </li>
                ))}
            </ul>
        </section>
    );
}

export default function Dashboard({ summary: s }: { summary: Summary }) {
    const cards = [
        { title: 'Customers', value: s.customers, detail: s.newCustomers + ' new this month', icon: Users, url: route('customers.index') },
        { title: 'Orders', value: s.orders, detail: s.newOrders + ' new this week', icon: Package, url: route('orders.index') },
        {
            title: 'Overdue orders',
            value: s.overdue,
            detail: s.overdueWeek + ' due this week',
            icon: Clock3,
            url: route('orders.index', { overdue: 'all' }),
            alert: s.overdue > 0,
        },
        {
            title: 'Unresolved tickets',
            value: s.unresolved,
            detail: s.priorities.high + ' high priority',
            icon: LifeBuoy,
            url: route('support-tickets.index'),
        },
        {
            title: 'Resolved tickets',
            value: s.resolved,
            detail: 'Avg. time to resolution: ' + (s.averageHours === null ? '—' : s.averageHours.toFixed(1) + ' h'),
            icon: CircleCheck,
            url: route('support-tickets.index'),
        },
        {
            title: 'Active documents',
            value: s.activeDocs,
            detail: s.archivedDocs + ' archived',
            icon: BookOpen,
            url: route('documents.index', { status: 'active' }),
        },
    ];
    return (
        <AppLayout breadcrumbs={[{ title: 'Dashboard', href: route('dashboard') }]}>
            <Head title="Dashboard" />
            <div className="space-y-5 p-4 md:p-6">
                <header className="flex flex-wrap items-baseline justify-between gap-2">
                    <h1 className="text-xl font-semibold">Dashboard</h1>
                    <p className="text-muted-foreground text-xs">As of {date.format(new Date(s.asOf))} · Riyadh time</p>
                </header>
                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {cards.map(({ title, value, detail, icon: Icon, url, alert }) => (
                        <Link key={title} href={url} className="hover:bg-muted/30 rounded-xl border p-5">
                            <div className="flex items-center justify-between gap-2 text-sm font-medium">
                                {title}
                                <Icon className={alert ? 'size-5 text-red-500' : 'text-muted-foreground size-5'} />
                            </div>
                            <p className={'mt-2 text-3xl font-semibold tabular-nums ' + (alert ? 'text-red-600 dark:text-red-400' : '')}>{value}</p>
                            <p className="text-muted-foreground mt-1 text-xs">{detail}</p>
                        </Link>
                    ))}
                </div>
                <div className="grid gap-4 xl:grid-cols-2">
                    <Breakdown title="Orders by status" total={s.orders} values={s.orderStatuses} />
                    <Breakdown title="Unresolved tickets by priority" total={s.unresolved} values={s.priorities} ring />
                    <ActionList items={s.lateOrders} />
                    <ActionList items={s.urgentTickets} tickets />
                </div>
            </div>
        </AppLayout>
    );
}
