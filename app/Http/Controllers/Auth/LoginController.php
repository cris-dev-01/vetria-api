<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\LoginAction;
use App\Data\Auth\LoginData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\Auth\UserResource;

class LoginController extends Controller
{
    public function __invoke(LoginRequest $request, LoginAction $loginSrv): UserResource
    {
        return new UserResource($loginSrv->handle(LoginData::from($request->validated())));
    }
}
