<?php
declare(strict_types=1);

if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

require dirname(__DIR__) . '/app/helpers.php';
require dirname(__DIR__) . '/app/db.php';
require dirname(__DIR__) . '/app/repo.php';
require dirname(__DIR__) . '/app/shop.php';
require dirname(__DIR__) . '/app/customer.php';
require dirname(__DIR__) . '/app/orders.php';
require dirname(__DIR__) . '/app/routes.php';
