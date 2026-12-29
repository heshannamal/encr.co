<?php

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

// Same Laravel application and database as encr.co, isolated public routes.
define('LARAVEL_START', microtime(true));
define('ENCORE_STORAGE_PORTAL', true);
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$request = Request::capture();
$response = $kernel->handle($request);
$response->send();
$kernel->terminate($request, $response);
