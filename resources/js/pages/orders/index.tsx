import { OrderDeliveryTime, OrderStatusBadge } from '@/components/order-details';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { type Order, type OrderOverdueFilter } from '@/types/orders';
import { Head, Link } from '@inertiajs/react';

interface OrdersProps {
    orders: {
        data: Order[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    overdue: OrderOverdueFilter | null;
}

const filters: { title: string; value: OrderOverdueFilter | null }[] = [
    { title: 'All orders', value: null },
    { title: 'All overdue', value: 'all' },
    { title: 'Overdue this week', value: 'this_week' },
];

export default function OrderIndex({ orders, overdue }: OrdersProps) {
    return (
        <AppLayout breadcrumbs={[{ title: 'Orders', href: route('orders.index') }]}>
            <Head title="Orders" />
            <section className="space-y-5 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-xl font-semibold">Orders</h1>
                    <Button asChild>
                        <Link href={route('orders.create')}>Add order</Link>
                    </Button>
                </div>
                <nav aria-label="Filter orders" className="flex flex-wrap gap-2">
                    {filters.map(({ title, value }) => (
                        <Button key={title} asChild size="sm" variant={overdue === value ? 'default' : 'outline'}>
                            <Link
                                aria-current={overdue === value ? 'page' : undefined}
                                href={value === null ? route('orders.index') : route('orders.index', { overdue: value })}
                            >
                                {title}
                            </Link>
                        </Button>
                    ))}
                </nav>
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full text-left text-sm">
                        <caption className="sr-only">Orders and expected delivery times in Riyadh</caption>
                        <thead className="bg-muted/50">
                            <tr>
                                <th scope="col" className="px-3 py-3 font-medium md:px-4">
                                    Order
                                </th>
                                <th scope="col" className="px-3 py-3 font-medium md:px-4">
                                    Status
                                </th>
                                <th scope="col" className="px-3 py-3 font-medium md:px-4">
                                    Due in Riyadh
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {orders.data.map((order) => (
                                <tr
                                    key={order.id}
                                    className={cn(
                                        'border-t align-top',
                                        order.is_overdue &&
                                            'bg-red-500/5 [&>td]:border-y [&>td]:border-red-500/70 [&>td:first-child]:border-l [&>td:last-child]:border-r',
                                    )}
                                >
                                    <td className="px-3 py-3 md:px-4">
                                        <Link href={route('orders.show', order.id)} className="font-medium break-all underline underline-offset-4">
                                            {order.order_number}
                                        </Link>
                                        <p className="text-muted-foreground mt-1 text-xs break-words">{order.customer.name}</p>
                                    </td>
                                    <td className="px-3 py-3 md:px-4">
                                        <OrderStatusBadge status={order.status} overdue={order.is_overdue} />
                                    </td>
                                    <td className="px-3 py-3 tabular-nums md:px-4">
                                        <OrderDeliveryTime value={order.expected_delivery_at} />
                                    </td>
                                </tr>
                            ))}
                            {orders.data.length === 0 && (
                                <tr>
                                    <td colSpan={3} className="text-muted-foreground px-4 py-6">
                                        {overdue === null ? 'No orders to display.' : 'No overdue orders match this filter.'}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                {(orders.last_page > 1 || orders.prev_page_url) && (
                    <nav aria-label="Order pages" className="flex flex-wrap items-center gap-3">
                        {orders.prev_page_url && (
                            <Button variant="outline" asChild>
                                <Link href={orders.prev_page_url}>Previous</Link>
                            </Button>
                        )}
                        <span className="text-muted-foreground text-sm">
                            Page {orders.current_page} of {orders.last_page}
                        </span>
                        {orders.next_page_url && (
                            <Button variant="outline" asChild>
                                <Link href={orders.next_page_url}>Next</Link>
                            </Button>
                        )}
                    </nav>
                )}
            </section>
        </AppLayout>
    );
}
