<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'kode_user' => 'USR-' . fake()->unique()->numerify('####'),
            'nomor_induk' => fake()->unique()->numerify('2425####'),
            'nama' => fake()->name(),
            'password' => static::$password ??= Hash::make('password123'),
            'role' => User::ROLE_SISWA,
            'kelas' => 'XI RPL 1',
            'perusahaan' => fake()->company(),
            'remember_token' => Str::random(10),
        ];
    }
}
