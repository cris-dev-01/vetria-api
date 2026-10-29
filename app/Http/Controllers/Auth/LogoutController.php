<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\LogoutAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class LogoutController extends Controller
{
    public function __invoke(LogoutAction $logoutSrv): Response
    {
        $logoutSrv->handle();

        return response()->noContent();
    }
}
