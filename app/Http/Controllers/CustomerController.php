<?php

namespace App\Http\Controllers;

use App\Http\Requests\Customers\ListCustomersRequest;
use App\Http\Requests\Customers\SaveCustomerRequest;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function __construct(private CustomerService $customerService) {}

    public function index(ListCustomersRequest $request): Response
    {
        $search = $request->validated('search');
        $page = $request->validated('page');
        $customers = $this->customerService->paginate($search, $page === null ? null : (int) $page)
            ->appends(['search' => $search])
            ->through($this->customerData(...));

        return Inertia::render('customers/index', [
            'customers' => $customers,
            'search' => $search,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('customers/form');
    }

    public function store(SaveCustomerRequest $request): RedirectResponse
    {
        $customer = $this->customerService->create($request->validated());

        return to_route('customers.show', $customer)->with('status', __('Customer added.'));
    }

    public function show(Request $request, Customer $customer): Response
    {
        return Inertia::render('customers/show', [
            'customer' => $this->customerData($customer),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function edit(Customer $customer): Response
    {
        return Inertia::render('customers/form', ['customer' => $this->customerData($customer)]);
    }

    public function update(SaveCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $this->customerService->update($customer, $request->validated());

        return to_route('customers.show', $customer)->with('status', __('Customer updated.'));
    }

    private function customerData(Customer $customer): array
    {
        return $customer->only(['id', 'name', 'email', 'phone']);
    }
}
