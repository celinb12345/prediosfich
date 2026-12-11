<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panel\TipoPredioRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TipoPredioController extends Controller
{
    public function index(Request $request): Response
    {
        $this->soloSecretaria($request);

        return Inertia::render('panel/tipos-predio/Index', [
            'usuario' => $this->datosUsuario($request->user()),
            'tipos' => DB::table('tipo_predios')->orderBy('descripcion')->get(['id', 'descripcion']),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->soloSecretaria($request);

        return Inertia::render('panel/tipos-predio/Create', [
            'usuario' => $this->datosUsuario($request->user()),
        ]);
    }

    public function store(TipoPredioRequest $request): RedirectResponse
    {
        $this->soloSecretaria($request);

        $descripcion = $request->validated('descripcion');

        DB::table('tipo_predios')->insert([
            'descripcion' => $descripcion,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect('/panel/tipos-predio')
            ->with('exito', "El tipo «{$descripcion}» se registró correctamente.");
    }

    private function soloSecretaria(Request $request): void
    {
        abort_unless($request->user()->esSecretariaGeneral(), 403);
    }

    private function datosUsuario(User $usuario): array
    {
        return [
            'name' => $usuario->name,
            'rol' => $usuario->rol?->descripcion,
        ];
    }
}