<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'nombreUsuario' => ['required', 'string'],
            'passwordHash'  => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombreUsuario.required' => 'El campo usuario es obligatorio.',
            'passwordHash.required'  => 'El campo contraseña es obligatorio.',
        ];
    }

    public function ensureIsNotRateLimited(): void
    {
        $maxIntentos = \App\Models\ParametroSistema::first()?->intentosMaximos ?? 3;

        if (! RateLimiter::tooManyAttempts($this->throttleKey(), $maxIntentos)) {
            return;
        }

        $minutos = (int) ceil(RateLimiter::availableIn($this->throttleKey()) / 60);

        throw ValidationException::withMessages([
            'nombreUsuario' => "Demasiados intentos fallidos. Intente nuevamente en {$minutos} minuto(s).",
        ]);
    }

    public const BLOQUEO_SEGUNDOS = 15 * 60;

    public function throttleKey(): string
    {
        return $this->input('nombreUsuario') . '|' . $this->ip();
    }
}