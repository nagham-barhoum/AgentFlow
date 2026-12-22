import InputError from '@/components/input-error';
import { OrderDeliveryTime, OrderStatusBadge } from '@/components/order-details';
import { Button } from '@/components/ui/button';
import { Dialog, DialogClose, DialogContent, DialogDescription, DialogFooter, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { type Order, type OrderStatus } from '@/types/orders';
import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';

interface OrderProps {
    order: Order;
    nextStatus: OrderStatus | null;
    canCancel: boolean;
    status?: string | null;
}

const nextAction: Partial<Record<OrderStatus, string>> = {
    processing: 'Start processing',
    shipped: 'Mark as shipped',
    delivered: 'Mark as delivered',
};

export default function ShowOrder({ order, nextStatus, canCancel, status }: OrderProps) {
    const listUrl = route('orders.index');
    const [cancelOpen, setCancelOpen] = useState(false);
    const form = useForm<{ status: OrderStatus }>({ status: order.status });

    function changeStatus(target: OrderStatus) {
        form.transform(() => ({ status: target }));
        form.patch(route('orders.status.update', order.id), {
            preserveScroll: true,
            onSuccess: () => setCancelOpen(false),
        });
    }

    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Orders', href: listUrl },
                { title: order.order_number, href: route('orders.show', order.id) },
            ]}
        >
            <Head title={order.order_number} />
            <section className="space-y-5 p-4 md:p-6">
                <div className="flex flex-wrap items-start gap-3">
                    <h1 className="text-xl font-semibold break-all">{order.order_number}</h1>
                    <OrderStatusBadge status={order.status} overdue={order.is_overdue} />
                </div>
                {status && (
                    <p role="status" className="text-sm font-medium">
                        {status}
                    </p>
                )}
                <dl className={cn('grid max-w-2xl gap-4 rounded-lg border p-4 text-sm sm:grid-cols-3', order.is_overdue && 'border-red-500/70')}>
                    <div className="space-y-1">
                        <dt className="text-muted-foreground">Customer</dt>
                        <dd className="break-words">
                            <Link href={route('customers.show', order.customer.id)} className="font-medium underline underline-offset-4">
                                {order.customer.name}
                            </Link>
                        </dd>
                    </div>
                    <div className="space-y-1">
                        <dt className="text-muted-foreground">Expected delivery (Riyadh)</dt>
                        <dd className="tabular-nums">
                            <OrderDeliveryTime value={order.expected_delivery_at} />
                        </dd>
                    </div>
                    <div className="space-y-1">
                        <dt className="text-muted-foreground">Delivered (Riyadh)</dt>
                        <dd className="tabular-nums">
                            <OrderDeliveryTime value={order.delivered_at} />
                        </dd>
                    </div>
                </dl>
                <div className="flex flex-wrap gap-2">
                    {nextStatus && (
                        <Button type="button" disabled={form.processing} onClick={() => changeStatus(nextStatus)}>
                            {nextAction[nextStatus] ?? 'Advance order'}
                        </Button>
                    )}
                    {canCancel && (
                        <Dialog open={cancelOpen} onOpenChange={setCancelOpen}>
                            <DialogTrigger asChild>
                                <Button type="button" variant="outline" disabled={form.processing} onClick={() => form.clearErrors('status')}>
                                    Cancel order
                                </Button>
                            </DialogTrigger>
                            <DialogContent>
                                <DialogTitle>Cancel this order?</DialogTitle>
                                <DialogDescription>Order {order.order_number} will become cancelled. This action is permanent.</DialogDescription>
                                <InputError message={form.errors.status} />
                                <DialogFooter className="gap-2">
                                    <DialogClose asChild>
                                        <Button type="button" variant="secondary">
                                            Keep order
                                        </Button>
                                    </DialogClose>
                                    <Button type="button" variant="destructive" disabled={form.processing} onClick={() => changeStatus('cancelled')}>
                                        {form.processing ? 'Cancelling…' : 'Confirm cancellation'}
                                    </Button>
                                </DialogFooter>
                            </DialogContent>
                        </Dialog>
                    )}
                </div>
                {(!cancelOpen || !canCancel) && <InputError message={form.errors.status} />}
                <Link href={listUrl} className="text-sm underline underline-offset-4">
                    Back to orders
                </Link>
            </section>
        </AppLayout>
    );
}
