export type TicketStatus = 'open' | 'in_progress' | 'resolved';
export type TicketPriority = 'low' | 'normal' | 'high';

export interface TicketCustomer {
    id: number;
    name: string;
}

export interface TicketSummary {
    id: number;
    ticket_number: string;
    subject: string;
    status: TicketStatus;
    priority: TicketPriority;
    customer: TicketCustomer;
}

export interface SupportTicket extends TicketSummary {
    description: string;
    resolved_at: string | null;
}
