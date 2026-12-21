<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class CustomerService
{
    /** @return LengthAwarePaginator<int, Customer> */
    public function paginate(?string $search, ?int $page): LengthAwarePaginator
    {
        $query = Customer::query();

        if ($search !== null && $search !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';

            $query->where(function (Builder $query) use ($pattern): void {
                $query->whereRaw("LOWER(name) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereRaw("LOWER(email) LIKE LOWER(?) ESCAPE '!'", [$pattern])
                    ->orWhereRaw("phone LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        return $query->orderBy('name')->orderBy('id')->paginate(15, page: $page);
    }

    /** @param array{name: string, email?: string|null, phone?: string|null} $attributes */
    public function create(array $attributes): Customer
    {
        return Customer::query()->create($attributes);
    }

    /** @param array{name: string, email?: string|null, phone?: string|null} $attributes */
    public function update(Customer $customer, array $attributes): void
    {
        $customer->update($attributes);
    }
}
