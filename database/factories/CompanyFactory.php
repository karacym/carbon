<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Company>
 */
class CompanyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'sector' => fake()->randomElement([
                'Bilişim ve Teknoloji',
                'Enerji',
                'İmalat',
                'Tekstil',
                'Gıda',
                'Otomotiv',
                'İnşaat',
                'Finans',
            ]),
            'employee_count' => fake()->numberBetween(10, 500),
            'address' => fake()->streetAddress(),
            'city' => fake()->randomElement([
                'İstanbul',
                'Ankara',
                'İzmir',
                'Bursa',
                'Antalya',
                'Konya',
            ]),
            'country' => 'Türkiye',
            'contact_email' => fake()->companyEmail(),
        ];
    }
}

