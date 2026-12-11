<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetLinkController extends Controller
{
    private const MINUTOS_VALIDO = 10;
    private const MAX_INTENTOS = 5;

    public function create(): Response
    {
        return Inertia::render('auth/ForgotPassword');
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate(['email' => ['required', 'email']]);
        $email = strtolower($datos['email']);

        // Solo se envía si el usuario existe, pero la respuesta es siempre la misma.
        if (User::where('email', $email)->exists()) {
            $codigo = (string) random_int(100000, 999999);

            Cache::put($this->claveCache($email), [
                'codigo' => Hash::make($codigo),
                'intentos' => 0,
            ], now()->addMinutes(self::MINUTOS_VALIDO));

            Mail::raw(
                "Tu código para restablecer la contraseña es: {$codigo}\n\n"
                . 'Vence en ' . self::MINUTOS_VALIDO . " minutos. Si no lo pediste, ignora este correo.",
                fn ($mensaje) => $mensaje->to($email)->subject('Código para restablecer tu contraseña')
            );
        }

        $request->session()->put('recuperar_email', $email);

        return redirect('/forgot-password/verificar')
            ->with('status', 'Si el correo está registrado, te enviamos un código.');
    }

    public function codigo(Request $request): Response|RedirectResponse
    {
        $email = $request->session()->get('recuperar_email');

        if (! $email) {
            return redirect('/forgot-password');
        }

        return Inertia::render('auth/VerifyCode', ['email' => $email]);
    }

    public function verificar(Request $request): RedirectResponse
    {
        $datos = $request->validate(['codigo' => ['required', 'digits:6']]);
        $email = $request->session()->get('recuperar_email');

        if (! $email) {
            return redirect('/forgot-password');
        }

        $clave = $this->claveCache($email);
        $registro = Cache::get($clave);

        if (! $registro) {
            return back()->withErrors(['codigo' => 'El código venció o no existe. Pide uno nuevo.']);
        }

        if ($registro['intentos'] >= self::MAX_INTENTOS) {
            Cache::forget($clave);

            return back()->withErrors(['codigo' => 'Demasiados intentos. Pide un código nuevo.']);
        }

        if (! Hash::check($datos['codigo'], $registro['codigo'])) {
            $registro['intentos']++;
            Cache::put($clave, $registro, now()->addMinutes(self::MINUTOS_VALIDO));

            return back()->withErrors(['codigo' => 'El código no es correcto.']);
        }

        Cache::forget($clave);
        $request->session()->put('recuperar_verificado', $email);

        return redirect('/forgot-password/nueva');
    }

    private function claveCache(string $email): string
    {
        return 'recuperar_clave:' . sha1($email);
    }
}