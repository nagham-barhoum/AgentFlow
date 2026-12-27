<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Enums\OrderStatus;
use App\Enums\SupportTicketPriority;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Order;
use App\Models\SupportTicket;
use App\Support\BusinessTime;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class DashboardService
{
    public function summary(CarbonImmutable $asOf): array
    {
        $now = $asOf->utc();
        $orders = Order::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $priorities = SupportTicket::unresolved()->selectRaw('priority, count(*) as total')->groupBy('priority')->pluck('total', 'priority');
        $seconds = DB::getDriverName() === 'sqlite'
            ? "strftime('%s', resolved_at) - strftime('%s', created_at)"
            : 'TIMESTAMPDIFF(SECOND, created_at, resolved_at)';
        $mean = SupportTicket::resolved()->whereColumn('created_at', '<=', 'resolved_at')
            ->where('resolved_at', '<=', $now)->avg(DB::raw($seconds));

        return [
            'asOf' => $now->setTimezone(BusinessTime::ZONE)->toIso8601String(),
            'customers' => Customer::count(),
            'newCustomers' => Customer::whereBetween('created_at', [BusinessTime::monthStart($now), $now])->count(),
            'orders' => $orders->sum(),
            'newOrders' => Order::whereBetween('created_at', [BusinessTime::weekStart($now), $now])->count(),
            'orderStatuses' => array_replace(array_fill_keys(array_column(OrderStatus::cases(), 'value'), 0), $orders->all()),
            'overdue' => Order::overdue($now)->count(),
            'overdueWeek' => Order::overdueThisWeek($now)->count(),
            'unresolved' => $priorities->sum(),
            'priorities' => array_replace(array_fill_keys(array_column(SupportTicketPriority::cases(), 'value'), 0), $priorities->all()),
            'resolved' => SupportTicket::resolved()->count(),
            'averageHours' => $mean === null ? null : round($mean / 3600, 1),
            'activeDocs' => Document::active()->count(),
            'archivedDocs' => Document::where('status', DocumentStatus::Archived)->count(),
            'lateOrders' => Order::overdue($now)->with('customer:id,name')->oldest('expected_delivery_at')->oldest('id')->limit(5)
                ->get()->map(fn (Order $order) => [
                    'id' => $order->id, 'title' => $order->order_number, 'customer' => $order->customer->name,
                    'date' => $order->expected_delivery_at->toIso8601String(),
                ]),
            'urgentTickets' => SupportTicket::unresolved()->highPriority()->with('customer:id,name')->oldest()->oldest('id')->limit(5)
                ->get()->map(fn (SupportTicket $ticket) => [
                    'id' => $ticket->id, 'title' => $ticket->subject, 'customer' => $ticket->customer->name,
                    'date' => $ticket->created_at->toIso8601String(),
                ]),
        ];
    }
}
