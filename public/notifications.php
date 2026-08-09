<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

use App\Models\Notification;

$action = $request->query('action');
if ($action === 'list') {
    $notifications = Notification::orderBy('created_at', 'desc')->get()->map(function($n) {
        return [
            'id' => $n->id,
            'title' => $n->title,
            'body' => $n->message,
            'type' => $n->type,
            'created_at' => $n->created_at->toDateTimeString()
        ];
    });
    
    echo json_encode(['success' => true, 'data' => $notifications]);
    exit;
}
echo json_encode(['success' => false, 'message' => 'Invalid action.']);
