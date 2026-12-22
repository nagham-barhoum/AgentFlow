import { Badge, type BadgeProps } from '@/components/ui/badge';
import { type TicketPriority, type TicketStatus } from '@/types/support-tickets';

const statuses: Record<TicketStatus, { label: string; variant: BadgeProps['variant'] }> = {
    open: { label: 'Open', variant: 'outline' },
    in_progress: { label: 'In progress', variant: 'secondary' },
    resolved: { label: 'Resolved', variant: 'default' },
};

export const ticketPriorityLabels: Record<TicketPriority, string> = {
    low: 'Low',
    normal: 'Normal',
    high: 'High',
};

export function TicketStatusBadge({ status }: { status: TicketStatus }) {
    const { label, variant } = statuses[status];

    return <Badge variant={variant}>{label}</Badge>;
}

export function TicketPriorityBadge({ priority }: { priority: TicketPriority }) {
    return <Badge variant={priority === 'high' ? 'destructive' : 'outline'}>{ticketPriorityLabels[priority]}</Badge>;
}
