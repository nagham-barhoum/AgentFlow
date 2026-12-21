<?php

namespace Tests\Feature\Customers;

use App\Models\Customer;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_can_be_created_with_only_a_name(): void
    {
        $customer = Customer::create(['name' => 'Ahmad Ali'])->refresh();

        $this->assertSame('Ahmad Ali', $customer->name);
        $this->assertNull($customer->email);
        $this->assertNull($customer->phone);
        $this->assertNotNull($customer->created_at);
        $this->assertNotNull($customer->updated_at);
    }

    public function test_customers_can_share_contact_details_and_phone_keeps_its_format(): void
    {
        $contacts = [
            'email' => 'office@example.com',
            'phone' => '00966 50 123 4567',
        ];

        $first = Customer::create(['name' => 'Ahmad Ali', ...$contacts])->refresh();
        $second = Customer::create(['name' => 'Sara Ali', ...$contacts])->refresh();

        $this->assertNotSame($first->id, $second->id);
        $this->assertSame($contacts['email'], $second->email);
        $this->assertSame($contacts['phone'], $second->phone);
    }

    public function test_database_requires_a_customer_name(): void
    {
        $this->expectException(QueryException::class);
        $this->expectExceptionMessage('name');

        Customer::create(['email' => 'office@example.com']);
    }
}
