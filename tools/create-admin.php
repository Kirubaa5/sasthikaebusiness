<?php

require __DIR__.'/../vendor/autoload.php';

$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;

if (User::query()->where('email', 'admin@sasthika.test')->exists()) {
    echo "Admin user already exists.\n";
} else {
    User::query()->create([
        'name' => 'Admin User',
        'email' => 'admin@sasthika.test',
        'password' => bcrypt('AdminPassword123!'),
        'role' => 'admin',
    ]);
    echo "Created admin: admin@sasthika.test / AdminPassword123!\n";
}
