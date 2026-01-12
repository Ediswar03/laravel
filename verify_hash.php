<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = Illuminate\Support\Facades\DB::table('users')->where('user_id', 1)->first();
if ($user) {
    echo "Email: " . $user->email . "\n";
    echo "Hash: " . $user->password_hash . "\n";
    echo "Check 'password': " . (Illuminate\Support\Facades\Hash::check('password', $user->password_hash) ? 'MATCH' : 'NO MATCH') . "\n";
} else {
    echo "User not found.";
}
