<?php

/*
|--------------------------------------------------------------------------
| Plans
|--------------------------------------------------------------------------
|
| Monthly subscriptions sold through Stripe Checkout. Each plan maps its
| Stripe price to the limits checked by PlanLimitService. Prices live in
| Stripe; price_cents here is only for showing the plan on the plans modal
| and should match the Stripe price. `php artisan app:create-stripe-plans`
| creates the products and prices in Stripe and prints the price ids.
|
*/

return [

    /*
    | Photos a company invited to the test environment may process, in
    | total and without a deadline. Companies that sign up on their own get
    | no test photos and must subscribe first.
    */
    'trial_photos' => (int) env('TRIAL_PHOTOS', 3),

    /*
    | How long a test invitation link stays valid, in days.
    */
    'invitation_days' => (int) env('TRIAL_INVITATION_DAYS', 7),

    'plans' => [
        'essencial' => [
            'name' => 'Essencial',
            'description' => 'Para lojas que anunciam poucos carros por mês.',
            'price_id' => env('STRIPE_PRICE_ESSENCIAL'),
            'price_cents' => 19700,
            'photos_per_month' => 150,
        ],
        'profissional' => [
            'name' => 'Profissional',
            'description' => 'Para lojas com giro constante de estoque.',
            'price_id' => env('STRIPE_PRICE_PROFISSIONAL'),
            'price_cents' => 39700,
            'photos_per_month' => 400,
            'featured' => true,
        ],
        'concessionaria' => [
            'name' => 'Concessionária',
            'description' => 'Para concessionárias com estoque grande.',
            'price_id' => env('STRIPE_PRICE_CONCESSIONARIA'),
            'price_cents' => 79700,
            'photos_per_month' => 1000,
        ],
    ],

];
