<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('admin:create', function (): int {
    $this->info('Create a new administrator or editor. Existing accounts are never changed.');
    $name = $this->ask('Name');
    $email = strtolower(trim((string) $this->ask('Email')));
    $role = $this->choice('Role', ['admin', 'editor'], 'editor');
    $password = $this->secret('Password (at least 12 characters, mixed case, number and symbol)');
    $confirmation = $this->secret('Confirm password');
    $validator = Validator::make(compact('name', 'email', 'role', 'password') + ['password_confirmation' => $confirmation], [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255', 'unique:users,email'],
        'role' => ['required', 'in:admin,editor'],
        'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()->symbols()],
    ]);
    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) { $this->error($error); }
        return 1;
    }
    $user = new User(['name' => $name, 'email' => $email, 'password' => $password]);
    $user->role = $role;
    $user->save();
    $this->info('Account created. Sign in at /admin/login.');
    return 0;
})->purpose('Interactively create an admin/editor without default credentials');
