<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Modules\Staff\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Utilisé uniquement par les tests, dans le contexte d'une entreprise (TenantContext::runAs).
 *
 * @extends Factory<User>
 */
final class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => Str::lower(Str::random(10)).'@example.test',
            'phone' => null,
            'password' => 'secret123',
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(fn (User $user) => $user->is_active = true);
    }
}
