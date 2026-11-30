<?php

use App\Kernel;
use App\Space\SpaceRequest;
use Symfony\Component\HttpFoundation\Request;

require_once dirname(__DIR__).'/vendor/autoload_runtime.php';

return static function (array $context) {
    Request::setFactory(static fn (...$arguments): SpaceRequest => new SpaceRequest(...$arguments));

    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
