<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Site;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Site> */
class SiteFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->lexify('strona-?????');

        return ['client_id' => Client::factory(), 'domain' => "$name.test", 'alias' => $name, 'platform' => 'wordpress'];
    }
}
