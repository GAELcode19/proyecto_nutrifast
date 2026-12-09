<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Escribe tu correo electrónico.',
            'email.email' => 'Escribe un correo válido.',
            'password.required' => 'Escribe tu contraseña.',
        ]);

        $datos['email'] = mb_strtolower(trim($datos['email']));

        // Límite por correo + IP: solo se bloquea a quien está fallando, no a todos.
        $clave = 'login:'.$datos['email'].'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($clave, 5)) {
            $segundos = RateLimiter::availableIn($clave);

            return back()->withInput($request->only('email'))
                ->with('login_error', "Demasiados intentos fallidos. Intenta de nuevo en {$segundos} segundos.");
        }

        if (! Auth::attempt($datos)) {
            RateLimiter::hit($clave, 60);

            return back()->withInput($request->only('email'))
                ->with('login_error', 'Correo o contraseña incorrectos.');
        }

        RateLimiter::clear($clave);
        $request->session()->regenerate();

        return redirect()->intended(route('pacientes.index'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
