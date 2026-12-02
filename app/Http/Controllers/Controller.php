<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;

/**
 * Base controller.
 *
 * Laravel 11's generated base controller is empty; we re-add the authorization
 * and validation traits so module controllers can call $this->authorize(...)
 * and $this->validate(...).
 */
abstract class Controller
{
    use AuthorizesRequests;
    use ValidatesRequests;
}
