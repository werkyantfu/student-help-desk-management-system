<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller as BaseController;

/**
 * Base API controller.
 *
 * Re-adds AuthorizesRequests ($this->authorize()) which Laravel 12 removed
 * from the slim Illuminate\Routing\Controller base class.
 */
abstract class Controller extends BaseController
{
    use AuthorizesRequests;
}
