<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAX_INTENTOS = 5;
    private const MINUTOS_BLOQUEO = 15;
    private const MENSAJE = 'Las credenciales no coinciden.';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['boolean'],
        ];
    }

    public function authenticate(): User
    {
        $datos = $this->validated();

        $usuario = User::where('email', $datos['email'])->first();

        // Correo inexistente, cuenta inactiva o bloqueada: mismo mensaje y mismo trabajo de hash,
        // para no revelar qué cuentas existen ni en qué estado están.
        if (! $usuario || ! $usuario->activo || $this->estaBloqueada($usuario)) {
            Hash::check($datos['password'], $usuario?->password ?? $this->hashFalso());
            $this->fallo();
        }

        if (! Hash::check($datos['password'], $usuario->password)) {
            $intentos = $usuario->intentos_fallidos + 1;
            $bloquear = $intentos >= self::MAX_INTENTOS;

            $usuario->forceFill([
                'intentos_fallidos' => $bloquear ? 0 : $intentos,
                'bloqueado_hasta' => $bloquear ? now()->addMinutes(self::MINUTOS_BLOQUEO) : null,
            ])->save();

            $this->fallo();
        }

        $usuario->forceFill([
            'intentos_fallidos' => 0,
            'bloqueado_hasta' => null,
            'ultimo_acceso' => now(),
        ])->save();

        \Illuminate\Support\Facades\Auth::login($usuario, $this->boolean('remember'));

        return $usuario;
    }

    private function estaBloqueada(User $usuario): bool
    {
        return $usuario->bloqueado_hasta !== null && $usuario->bloqueado_hasta->isFuture();
    }

    // Hash de referencia, creado una sola vez, para gastar el mismo tiempo cuando el correo no existe.
    private function hashFalso(): string
    {
        return Cache::rememberForever('login:hash_falso', fn () => Hash::make(Str::random(40)));
    }

    private function fallo(): never
    {
        throw ValidationException::withMessages(['email' => self::MENSAJE]);
    }
}
