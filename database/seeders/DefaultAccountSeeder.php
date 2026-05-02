<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\User;
use Illuminate\Database\Seeder;

class DefaultAccountSeeder extends Seeder
{
    /**
     * Seed default expense-tracker accounts for all non-trashed users.
     */
    public function run(): void
    {
        $defaults = [
            ['name' => 'Cash', 'type' => 'cash', 'color' => '#22C55E', 'has_fee' => false, 'fee_percentage' => null],
            ['name' => 'Bkash', 'type' => 'mfs', 'color' => '#E11D48', 'has_fee' => true, 'fee_percentage' => 1.85],
            ['name' => 'Nogod', 'type' => 'mfs', 'color' => '#F97316', 'has_fee' => true, 'fee_percentage' => 1.85],
            ['name' => 'Sonali', 'type' => 'bank', 'color' => '#2563EB', 'has_fee' => false, 'fee_percentage' => null],
            ['name' => 'MTB', 'type' => 'bank', 'color' => '#7C3AED', 'has_fee' => false, 'fee_percentage' => null],
            ['name' => 'IFIC', 'type' => 'bank', 'color' => '#0F766E', 'has_fee' => false, 'fee_percentage' => null],
        ];

        User::query()
            ->where('is_trashed', false)
            ->each(function (User $user) use ($defaults): void {
                foreach ($defaults as $index => $account) {
                    Account::updateOrCreate(
                        [
                            'user_id' => $user->id,
                            'name' => $account['name'],
                        ],
                        [
                            'type' => $account['type'],
                            'color' => $account['color'],
                            'has_fee' => $account['has_fee'],
                            'fee_percentage' => $account['fee_percentage'],
                            'is_active' => true,
                            'sort_order' => $index + 1,
                        ],
                    );
                }
            });
    }
}
