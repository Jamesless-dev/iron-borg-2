<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest; 
use App\Models\Usuario;
use App\Models\ParametroSistema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (auth()->check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function login(LoginRequest $request)
    {
        $request->ensureIsNotRateLimited();

        $usuario = Usuario::where('nombreUsuario', $request->nombreUsuario)->first();

        if (!$usuario) {
            RateLimiter::hit($request->throttleKey(), LoginRequest::BLOQUEO_SEGUNDOS);
            return back()->withErrors(['auth' => 'Usuario o contraseña incorrectos.']);
        }

        if ($usuario->estadoCuenta === 'Bloqueada') {
            if ($usuario->bloqueadoHasta && $usuario->bloqueadoHasta->isFuture()) {
                $minutos = (int) ceil(now()->diffInSeconds($usuario->bloqueadoHasta, true) / 60);
                return back()->withErrors(['auth' => "Cuenta bloqueada temporalmente. Intente en {$minutos} minuto(s) o comuníquese con el administrador."]);
            }

            // Bloqueo vencido (o bloqueo antiguo sin fecha): se libera automáticamente.
            $usuario->update([
                'estadoCuenta' => 'Activa',
                'intentosFallidos' => 0,
                'bloqueadoHasta' => null,
            ]);
        }

        if (!Hash::check($request->passwordHash, $usuario->passwordHash)) {
            RateLimiter::hit($request->throttleKey(), LoginRequest::BLOQUEO_SEGUNDOS);

            $maxIntentos = ParametroSistema::first()?->intentosMaximos ?? 3;

            $usuario->increment('intentosFallidos');
            if ($usuario->intentosFallidos >= $maxIntentos) {
                $usuario->update([
                    'estadoCuenta' => 'Bloqueada',
                    'bloqueadoHasta' => now()->addSeconds(LoginRequest::BLOQUEO_SEGUNDOS),
                ]);
                $minutos = LoginRequest::BLOQUEO_SEGUNDOS / 60;
                return back()->withErrors(['auth' => "Cuenta bloqueada por {$maxIntentos} intentos fallidos. Intente nuevamente en {$minutos} minutos."]);
            }

            return back()->withErrors(['auth' => 'Usuario o contraseña incorrectos.']);
        }

        RateLimiter::clear($request->throttleKey());
        $usuario->update(['intentosFallidos' => 0, 'bloqueadoHasta' => null]);
        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}