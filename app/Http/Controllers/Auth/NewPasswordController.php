<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Sesiones;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class NewPasswordController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        if (! $request->session()->has('recuperar_verificado')) {
            return redirect('/forgot-password');
        }

        return Inertia::render('auth/ResetPassword');
    }

    public function store(Request $request): RedirectResponse
    {
        $email = $request->session()->get('recuperar_verificado');

        if (! $email) {
            return redirect('/forgot-password');
        }

        // Regla única definida en AppServiceProvider (12 caracteres, mayúscula, minúscula y número).
        $datos = $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'password.required' => 'Escribe la nueva contraseña.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $usuario = User::where('email', $email)->first();

        if ($usuario) {
            $usuario->forceFill([
                'password' => Hash::make($datos['password']),
                'remember_token' => Str::random(60),
            ])->save();

            // Cierra las sesiones abiertas de la cuenta (la clave pudo haber sido robada).
            Sesiones::cerrarDe($usuario->id);
        }

        $request->session()->forget(['recuperar_verificado', 'recuperar_email']);

        return redirect('/login')->with('status', 'Tu contraseña se cambió. Ya puedes iniciar sesión.');
    }
}
