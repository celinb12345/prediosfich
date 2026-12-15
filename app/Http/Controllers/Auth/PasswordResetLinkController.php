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
    private const MAX_CODIGOS_POR_HORA = 3;

    public function create(): Response
    {
        return Inertia::render('auth/ForgotPassword');
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate(['email' => ['required', 'email']]);
        $email = strtolower($datos['email']);

        // Solo se envía si el usuario existe y no se pidieron demasiados códigos para ese correo.
        // La respuesta es siempre la misma.
        if (User::where('email', $email)->exists() && $this->puedePedirCodigo($email)) {
            $codigo = (string) random_int(100000, 999999);

            Cache::put($this->claveCodigo($email), [
                'codigo' => Hash::make($codigo),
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

        // El contador de intentos es por correo y NO se reinicia al pedir un código nuevo.
        $claveIntentos = $this->claveIntentos($email);
        $intentos = (int) Cache::get($claveIntentos, 0);

        if ($intentos >= self::MAX_INTENTOS) {
            return back()->withErrors([
                'codigo' => 'Demasiados intentos. Espera '.self::MINUTOS_VALIDO.' minutos antes de volver a intentar.',
            ]);
        }

        $registro = Cache::get($this->claveCodigo($email));

        if (! $registro) {
            return back()->withErrors(['codigo' => 'El código venció o no existe. Pide uno nuevo.']);
        }

        if (! Hash::check($datos['codigo'], $registro['codigo'])) {
            Cache::put($claveIntentos, $intentos + 1, now()->addMinutes(self::MINUTOS_VALIDO));

            return back()->withErrors(['codigo' => 'El código no es correcto.']);
        }

        Cache::forget($this->claveCodigo($email));
        Cache::forget($claveIntentos);
        $request->session()->put('recuperar_verificado', $email);

        return redirect('/forgot-password/nueva');
    }

    // Máximo MAX_CODIGOS_POR_HORA códigos por correo, sin importar la IP desde la que se pidan.
    private function puedePedirCodigo(string $email): bool
    {
        $clave = 'recuperar_pedidos:'.sha1($email);

        Cache::add($clave, 0, now()->addHour());

        return Cache::increment($clave) <= self::MAX_CODIGOS_POR_HORA;
    }

    private function claveCodigo(string $email): string
    {
        return 'recuperar_clave:'.sha1($email);
    }

    private function claveIntentos(string $email): string
    {
        return 'recuperar_intentos:'.sha1($email);
    }
}
