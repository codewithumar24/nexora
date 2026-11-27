<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;

abstract class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /** Consistent flash-and-redirect used across the admin console. */
    protected function done(string $route, string $message, array $params = [])
    {
        return redirect()->route($route, $params)->with('success', $message);
    }
}
