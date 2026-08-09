<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

use Illuminate\Support\Facades\DB;

$action = $request->query('action');
if ($action === 'register-token') {
    $token = $request->input('token');
    $device_id = $request->input('device_id') ?? 'unknown';
    
    if ($token) {
        DB::table('fcm_tokens')->updateOrInsert(
            ['device_id' => $device_id],
            ['token' => $token, 'updated_at' => now()]
        );
        echo json_encode(['success' => true]);
        exit;
    }
}
echo json_encode(['success' => false, 'message' => 'Invalid action or missing token.']);
