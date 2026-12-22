export type OrderStatus = 'pending' | 'processing' | 'shipped' | 'delivered' | 'cancelled';

export type OrderOverdueFilter = 'all' | 'this_week';

export interface OrderCustomer {
    id: number;
    name: string;
}

export interface Order {
    id: number;
    order_number: string;
    customer_id: number;
    customer: OrderCustomer;
    status: OrderStatus;
    is_overdue: boolean;
    expected_delivery_at: string;
    delivered_at: string | null;
}
