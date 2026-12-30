<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'wooperland:create-admin';

    protected $description = 'Create the first Wooperland administrator account.';

    public function handle(): int
    {
        if (User::where('role', 'admin')->exists()) {
            $this->error('An administrator already exists.');

            return self::FAILURE;
        }

        $name = $this->ask('Administrator first name');
        $lastName = $this->ask('Administrator last name');
        $email = mb_strtolower((string) $this->ask('Administrator email'));
        $password = $this->secret('Administrator password (minimum 12 characters)');

        $validator = Validator::make(
            compact('name', 'lastName', 'email', 'password'),
            [
                'name' => ['required', 'string', 'max:100'],
                'lastName' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
                'password' => ['required', 'string', 'min:12'],
            ]
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        User::create([
            'name' => $name,
            'last_name' => $lastName,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->info('Administrator account created.');

        return self::SUCCESS;
    }
}
