<?php

namespace App\Http\Controllers\Auth;

use App\Entities\User;
use Mova\Http\Request;
use Mova\Http\Response;

class AuthController
{
    public function showLogin(): Response
    {
        return Response::view('auth.login');
    }

    public function login(Request $request): Response
    {
        $data = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (auth()->attempt($data, !empty($request->input('remember')))) {
            return Response::redirect(route('dashboard'));
        }

        $request->session()?->flash('status', 'Email atau password salah.');
        $request->session()?->setOldInput($request->only(['email']));

        return Response::back();
    }

    public function showRegister(): Response
    {
        return Response::view('auth.register');
    }

    public function register(Request $request): Response
    {
        $data = $request->validate([
            'name'     => 'required|min:3|max:100',
            'email'    => 'required|email|unique:users',
            'password' => 'required|min:6|confirmed',
        ]);

        $user = new User();
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->setPassword($data['password']);
        $user->save();

        auth()->login($user);

        return Response::redirect(route('dashboard'));
    }

    public function logout(): Response
    {
        auth()->logout();

        return Response::redirect(route('home'));
    }
}
