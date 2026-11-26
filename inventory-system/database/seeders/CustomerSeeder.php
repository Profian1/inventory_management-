<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            ['name' => 'Jane Wanjiku', 'phone' => '0722001122'],
            ['name' => 'Peter Otieno', 'phone' => '0733112233'],
            ['name' => 'Mary Achieng', 'phone' => '0711223344'],
            ['name' => 'David Kamau', 'phone' => '0744332211'],
            ['name' => 'Grace Mumbi', 'phone' => '0799887766'],
        ];

        foreach ($customers as $customer) {
            Customer::firstOrCreate(['name' => $customer['name']], ['phone' => $customer['phone']]);
        }
    }
}
