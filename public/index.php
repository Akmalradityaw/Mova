<?php

/**
 * MOVA Framework - Public Entry Point
 *
 * Semua request HTTP masuk melalui file ini (document root = public/).
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require __DIR__ . '/../bootstrap/app.php';

// Setup view
$view = new \Mova\View\View($app->resourcePath('views'));
$app->getContainer()->instance('view', $view);

// Setup router
$router = \Mova\Routing\Router::getInstance();
$app->getContainer()->instance('router', $router);

// Setup HTTP Kernel (middleware global stack)
$kernel = new \Mova\Http\Kernel($app->getContainer());
$router->setKernel($kernel);

// Dispatch request
$request = new \Mova\Http\Request();
$response = $router->dispatch($request);
$response->send();
