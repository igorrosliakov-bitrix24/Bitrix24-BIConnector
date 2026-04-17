<?php

declare(strict_types=1);

namespace App;

use Symfony\Component\HttpFoundation\Request;

require_once dirname(__DIR__) . '/vendor/autoload.php';

$request = Request::createFromGlobals();
$handler = new ConnectorRequestHandler(Application::getLog());
$response = $handler->handle($request);
$response->send();
