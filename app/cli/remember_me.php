<?php

use App\Models\RememberMe;

$container = require __DIR__ . '/bootstrap.php';

$rememberMe = $container->get(RememberMe::class);
$rememberMe->deleteExpiredToken();

echo "Expired tokens successfully removed.\n";
