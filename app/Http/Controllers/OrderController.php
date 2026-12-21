<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\Orders\ListOrdersRequest;
use App\Http\Requests\Orders\StoreOrderRequest;
use App\Http\Requests\Orders\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Customer;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class OrderController extends Controller
{
    public function __construct(private OrderService $orderService) {}

    public function index(ListOrdersRequest $request): AnonymousResourceCollection|Response
    {
        $overdue = $request->validated('overdue');
        $page = $request->validated('page');

        $orders = $this->orderService->paginate($overdue, $page === null ? null : (int) $page)
            ->appends(['overdue' => $overdue]);

        if ($request->expectsJson()) {
            return OrderResource::collection($orders);
        }

        return Inertia::render('orders/index', [
            'orders' => $orders->through(fn (Order $order): array => (new OrderResource($order))->resolve($request)),
            'overdue' => $overdue,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('orders/create', [
            'customers' => Customer::query()->orderBy('name')->orderBy('id')->get(['id', 'name']),
        ]);
    }

    public function show(Request $request, Order $order): Response
    {
        return Inertia::render('orders/show', [
            'order' => (new OrderResource($order->load('customer:id,name')))->resolve($request),
            'nextStatus' => $order->status->next()?->value,
            'canCancel' => $request->user()->can('cancel', $order),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(StoreOrderRequest $request): OrderResource|RedirectResponse
    {
        $order = $this->orderService->create(
            $request->integer('customer_id'),
            $request->validated('expected_delivery_at'),
        );

        if ($request->expectsJson()) {
            return new OrderResource($order->load('customer:id,name'));
        }

        return to_route('orders.show', $order)->with('status', __('Order created.'));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): OrderResource|RedirectResponse
    {
        $target = OrderStatus::from($request->validated('status'));

        try {
            $order = $this->orderService->changeStatus($order, $target, $request->user());
        } catch (ConflictHttpException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            return to_route('orders.show', $order)->withErrors(['status' => $exception->getMessage()]);
        }

        if ($request->expectsJson()) {
            return new OrderResource($order->load('customer:id,name'));
        }

        return to_route('orders.show', $order)->with('status', $target === OrderStatus::Cancelled
            ? __('Order cancelled.')
            : __('Order status updated.'));
    }
}
