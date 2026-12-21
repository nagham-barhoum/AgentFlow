<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Create the first administrator account';

    public function handle(): int
    {
        if ($this->adminExists()) {
            $this->error('An administrator already exists.');

            return self::FAILURE;
        }

        $validator = Validator::make([
            'name' => trim((string) $this->ask('Name')),
            'email' => Str::lower(trim((string) $this->ask('Email'))),
            'password' => $this->secret('Password', false),
            'password_confirmation' => $this->secret('Confirm password', false),
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        ['name' => $name, 'email' => $email, 'password' => $password] = $validator->validated();
        $passwordHash = Hash::make($password);

        $result = Cache::lock('app:create-admin', 30)->get(function () use ($name, $email, $passwordHash): int {
            if ($this->adminExists()) {
                $this->error('An administrator already exists.');

                return self::FAILURE;
            }

            $user = new User([
                'name' => $name,
                'email' => $email,
                'password' => $passwordHash,
            ]);
            $user->role = UserRole::Admin;

            try {
                $user->save();
            } catch (UniqueConstraintViolationException) {
                $this->error('The email is already in use.');

                return self::FAILURE;
            }

            $this->info('Administrator account created.');

            return self::SUCCESS;
        });

        if ($result === false) {
            $this->error('Another administrator setup is running. Please try again.');

            return self::FAILURE;
        }

        return $result;
    }

    private function adminExists(): bool
    {
        return User::query()->where('role', UserRole::Admin->value)->exists();
    }
}
