<?php

namespace App\Http\Controllers;

use Mova\Http\Response;

class DashboardController
{
    public function index(): Response
    {
        return Response::view('dashboard', [
            'user' => auth()->user(),
        ]);
    }
}
