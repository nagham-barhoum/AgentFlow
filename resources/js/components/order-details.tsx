import { Badge, type BadgeProps } from '@/components/ui/badge';
import { type OrderStatus } from '@/types/orders';

const statusDisplay: Record<OrderStatus, { label: string; variant: BadgeProps['variant']; className?: string }> = {
    pending: { label: 'Pending', variant: 'outline' },
    processing: { label: 'Processing', variant: 'secondary' },
    shipped: { label: 'Shipped', variant: 'default' },
    delivered: {
        label: 'Delivered',
        variant: 'outline',
        className: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-800 dark:text-emerald-300',
    },
    cancelled: { label: 'Cancelled', variant: 'destructive' },
};

const riyadhDateTime = new Intl.DateTimeFormat('en-GB', {
    dateStyle: 'medium',
    timeStyle: 'short',
    timeZone: 'Asia/Riyadh',
});

export function OrderStatusBadge({ status, overdue = false }: { status: OrderStatus; overdue?: boolean }) {
    const { label, variant, className } = statusDisplay[status];

    return (
        <div className="flex flex-wrap gap-1">
            <Badge variant={variant} className={className}>
                {label}
            </Badge>
            {overdue && <Badge variant="destructive">Overdue</Badge>}
        </div>
    );
}

export function OrderDeliveryTime({ value }: { value: string | null }) {
    return value ? <time dateTime={value}>{riyadhDateTime.format(new Date(value))}</time> : <span className="text-muted-foreground">—</span>;
}
