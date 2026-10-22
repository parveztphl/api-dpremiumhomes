<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$request = Illuminate\Http\Request::create('/api/login', 'POST', [
    'email' => 'Saadiasiddiky@gmail.com',
    'password' => 'Saadia123!' // Assuming this password works based on earlier context, or it might just fail with 401 but still show the format if I use a mock
]);

$response = $kernel->handle($request);
echo $response->getContent();
