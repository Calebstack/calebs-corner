<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

#[Signature('app:create-user')]
#[Description('Create the single application account')]
class AppCreateUser extends Command
{
    public function handle()
    {
        $email = $this->ask('Email');
        $password = $this->secret('Password');
        $validator = Validator::make([
            'email' => $email,
            'password' => $password,
        ], [
            'email' => ['required', 'email'],
            'password' => ['required', 'min:8'],
        ]);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());
            return self::FAILURE;
        }
        if (User::count() > 0) {
            $this->error('This application supports one account. Delete the existing account before creating another.');
            return self::FAILURE;
        }
        $name = $this->ask('Name', 'Caleb');
        User::create(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
        $this->info('User created.');
        return self::SUCCESS;
    }
}
