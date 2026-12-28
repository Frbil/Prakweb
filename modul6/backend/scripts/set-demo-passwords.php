<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$accounts = [
    'farabil@flipplay.test' => [
        'password' => 'CreatorDemo2026!',
        'role' => 'creator',
    ],
    'user.demo@flipplay.test' => [
        'password' => 'UserDemoPass2026!',
        'role' => 'user',
    ],
];

foreach ($accounts as $email => $account) {
    $user = App\Models\User::where('email', $email)->first();

    if (! $user) {
        throw new RuntimeException("Demo account not found: {$email}");
    }

    $user->password = Illuminate\Support\Facades\Hash::make($account['password']);
    $user->role = $account['role'];
    $user->save();
}

echo "Demo user and creator passwords configured.\n";
