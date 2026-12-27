<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\SupportTicketPriority;
use App\Enums\SupportTicketStatus;
use App\Models\Customer;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    private const AUTHOR = 'support@dashboard-demo.invalid';

    private const CASES = [
        ['Payment declined', 'Card payment failed at checkout.', 'Checked the payment gateway response.', 'The bank declined the first attempt.', 'Confirmed payment after the bank approved the retry.'],
        ['Tracking not updating', 'The tracking page shows no recent scans.', 'Checked the tracking reference.', 'Requested a scan from the carrier.', 'Carrier confirmed pickup and refreshed tracking.'],
        ['Return label missing', 'The return label did not arrive by email.', 'Verified the return request.', 'Checked the email delivery log.', 'Sent a new label and confirmed receipt.'],
        ['Duplicate charge', 'Two charges appear for one purchase.', 'Compared the payment references.', 'One authorization is still pending.', 'The bank released the duplicate authorization.'],
        ['Address correction', 'The apartment number is missing.', 'Checked the shipping label.', 'Confirmed the apartment number with the customer.', 'Carrier accepted the corrected address.'],
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Demo data is for local development and tests only.');
        }

        DB::transaction(function () {
            if (User::where('email', self::AUTHOR)->exists() || Customer::where('email', 'like', '%@dashboard-demo.invalid')->exists()) {
                $this->command?->warn('Demo markers already exist. No records changed.');

                return;
            }

            $now = CarbonImmutable::now('UTC')->startOfSecond();
            $author = User::forceCreate([
                'name' => 'Demo Support',
                'email' => self::AUTHOR,
                'password' => Str::random(64),
                'created_at' => $now->subMonths(6),
            ]);

            $customers = $this->customers($now);
            $this->orders($now, $customers);
            $this->tickets($now, $customers, $author);
        });
    }

    /** @return list<Customer> */
    private function customers(CarbonImmutable $now): array
    {
        $names = ['Ahmad', 'Maya', 'Omar', 'Salma', 'Tariq', 'Nour', 'Sami', 'Dana', 'Khaled', 'Lina'];
        $families = ['Haddad', 'Nasser', 'Mansour', 'Salem', 'Khalil'];
        $customers = [];
        for ($i = 0; $i < 50; $i++) {
            $created = $i < 40 ? $now->subDays(100 + $i) : $now->subHours(6 * ($i - 40) + 1);
            $customers[] = Customer::forceCreate([
                'name' => $names[$i % 10].' '.$families[intdiv($i, 10)].' (Demo)',
                'email' => 'customer'.($i + 1).'@dashboard-demo.invalid',
                'created_at' => $created,
                'updated_at' => $created,
            ]);
        }

        return $customers;
    }

    /** @param list<Customer> $customers */
    private function orders(CarbonImmutable $now, array $customers): void
    {
        for ($i = 0; $i < 200; $i++) {
            $status = match (true) {
                $i < 100 => OrderStatus::Delivered,
                $i < 120 => OrderStatus::Cancelled,
                default => [OrderStatus::Pending, OrderStatus::Processing, OrderStatus::Shipped][$i % 3],
            };
            $due = match (true) {
                $i < 120 => $now->subDays(2 + ($i % 85)),
                $i < 140 => $now->subDays(8 + ($i % 12)),
                $i < 160 => $now->subHours($i - 139),
                default => $now->addHours($i - 159),
            };
            $created = $i >= 160 ? $now->subHours(200 - $i) : $due->subDays(3);
            $delivered = $status === OrderStatus::Delivered ? $due->addHours($i % 4 === 0 ? 3 : -6) : null;
            $customers[$i % 40]->orders()->forceCreate([
                'status' => $status,
                'expected_delivery_at' => $due,
                'delivered_at' => $delivered,
                'created_at' => $created,
                'updated_at' => $delivered ?? $created->addMinutes(30),
            ]);
        }
    }

    /** @param list<Customer> $customers */
    private function tickets(CarbonImmutable $now, array $customers, User $author): void
    {
        for ($i = 0; $i < 80; $i++) {
            [$subject, $description, $first, $second, $solution] = self::CASES[$i % count(self::CASES)];
            $status = match (true) {
                $i < 45 => SupportTicketStatus::Resolved,
                $i < 65 => SupportTicketStatus::Open,
                default => SupportTicketStatus::InProgress,
            };
            $created = $now->subDays(80 - $i);
            $duration = 4 + $i % 9;
            $resolved = $status === SupportTicketStatus::Resolved ? $created->addHours($duration) : null;
            // Three resolved again, two still open after an earlier resolution.
            $reopened = $i >= 42 && $i <= 46;
            $ticket = $customers[($i + intdiv($i, 40)) % 40]->supportTickets()->forceCreate([
                'subject' => $subject,
                'description' => $description,
                'priority' => [SupportTicketPriority::High, SupportTicketPriority::Normal, SupportTicketPriority::Low][$i % 3],
                'status' => $status,
                'resolved_at' => $resolved,
                'created_at' => $created,
                'updated_at' => $resolved ?? $created->addHours(3),
            ]);

            $entries = [['comment', $first, 15]];
            if ($reopened) {
                $entries[] = ['resolution', 'Customer reported the issue was no longer occurring.', 60];
            }
            if ($i < 70) {
                $entries[] = ['comment', ($reopened ? 'Issue recurred. ' : '').$second, 120];
            }
            if ($resolved) {
                $entries[] = ['resolution', $solution, 60 * $duration];
            }
            foreach ($entries as [$type, $body, $minutes]) {
                $time = $created->addMinutes($minutes);
                $ticket->entries()->forceCreate([
                    'user_id' => $author->id,
                    'type' => $type,
                    'body' => $body,
                    'created_at' => $time,
                    'updated_at' => $time,
                ]);
            }
        }
    }
}
