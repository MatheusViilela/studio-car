<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Laravel\Cashier\Cashier;

#[Signature('app:create-stripe-plans')]
#[Description('Create the products and monthly prices of config/plans.php in Stripe and print their price ids')]
class CreateStripePlans extends Command
{
    public function handle(): int
    {
        if (blank(config('cashier.secret'))) {
            $this->components->error('Set STRIPE_SECRET in .env first.');

            return self::FAILURE;
        }

        $stripe = Cashier::stripe();
        $lines = [];

        foreach (config('plans.plans') as $key => $plan) {
            $lookupKey = "estudiocar_{$key}_monthly";

            // Running again reuses the price instead of creating duplicates.
            $price = $stripe->prices->all(['lookup_keys' => [$lookupKey], 'limit' => 1])->data[0] ?? null;

            if ($price === null) {
                $product = $stripe->products->create([
                    'name' => "EstudioCar {$plan['name']}",
                    'description' => "{$plan['photos_per_month']} fotos de estúdio por mês",
                ]);

                $price = $stripe->prices->create([
                    'product' => $product->id,
                    'unit_amount' => $plan['price_cents'],
                    'currency' => 'brl',
                    'recurring' => ['interval' => 'month'],
                    'lookup_key' => $lookupKey,
                ]);

                $this->components->info("Created {$plan['name']}.");
            } else {
                $this->components->info("{$plan['name']} already exists.");
            }

            $lines[] = 'STRIPE_PRICE_'.strtoupper($key).'='.$price->id;
        }

        $this->newLine();
        $this->line('Add to .env:');
        $this->line(implode(PHP_EOL, $lines));

        return self::SUCCESS;
    }
}
