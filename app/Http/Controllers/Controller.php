<?php

namespace App\Http\Controllers;

use App\Http\Concerns\ApiResponse;

abstract class Controller extends \Illuminate\Routing\Controller
{
    use ApiResponse;
}
