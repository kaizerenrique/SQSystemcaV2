<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Laboratorio;
use App\Models\LaboratorioPrueba;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LaboratorioPruebaApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $pruebas = $this->laboratorio($request)
            ->pruebas()
            ->orderBy('nombre')
            ->get()
            ->map(fn (LaboratorioPrueba $prueba): array => $this->representar($prueba));

        return response()->json(['data' => $pruebas]);
    }

    public function show(Request $request, string $codigo_alterno): JsonResponse
    {
        return response()->json([
            'data' => $this->representar($this->buscarPrueba($request, $codigo_alterno)),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $laboratorio = $this->laboratorio($request);
        $codigo = $request->input('codigo_alterno');
        if (is_string($codigo)) {
            $request->merge(['codigo_alterno' => trim($codigo)]);
        }

        $datos = $request->validate([
            'codigo_alterno' => [
                'required',
                'string',
                'max:100',
                Rule::unique('laboratorio_pruebas', 'codigo_alterno')
                    ->where('laboratorio_id', $laboratorio->id),
            ],
            'nombre' => ['required', 'string', 'min:2', 'max:160'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'precio_usd' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
        ]);

        $prueba = $laboratorio->pruebas()->create($datos + ['activa' => true]);

        return response()->json(['data' => $this->representar($prueba)], 201);
    }

    public function update(Request $request, string $codigo_alterno): JsonResponse
    {
        $prueba = $this->buscarPrueba($request, $codigo_alterno);
        $datos = $request->validate([
            'nombre' => ['sometimes', 'required', 'string', 'min:2', 'max:160'],
            'descripcion' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'precio_usd' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'activa' => ['sometimes', 'boolean'],
        ]);

        if ($datos === []) {
            throw ValidationException::withMessages([
                'prueba' => 'Indica al menos un campo para actualizar.',
            ]);
        }

        $prueba->update($datos);

        return response()->json(['data' => $this->representar($prueba->fresh())]);
    }

    public function deactivate(Request $request, string $codigo_alterno): JsonResponse
    {
        $prueba = $this->buscarPrueba($request, $codigo_alterno);
        $prueba->update(['activa' => false]);

        return response()->json(['data' => $this->representar($prueba->fresh())]);
    }

    public function activate(Request $request, string $codigo_alterno): JsonResponse
    {
        $prueba = $this->buscarPrueba($request, $codigo_alterno);
        $prueba->update(['activa' => true]);

        return response()->json(['data' => $this->representar($prueba->fresh())]);
    }

    private function laboratorio(Request $request): Laboratorio
    {
        $laboratorio = $request->user()->laboratorio;
        abort_if($laboratorio === null, 403, 'El usuario autenticado no tiene un laboratorio asociado.');

        return $laboratorio;
    }

    private function buscarPrueba(Request $request, string $codigoAlterno): LaboratorioPrueba
    {
        return $this->laboratorio($request)
            ->pruebas()
            ->where('codigo_alterno', $codigoAlterno)
            ->firstOrFail();
    }

    /**
     * @return array<string, mixed>
     */
    private function representar(LaboratorioPrueba $prueba): array
    {
        return [
            'id' => $prueba->id,
            'codigo_alterno' => $prueba->codigo_alterno,
            'nombre' => $prueba->nombre,
            'descripcion' => $prueba->descripcion,
            'precio_usd' => $prueba->precio_usd,
            'activa' => $prueba->activa,
            'updated_at' => $prueba->updated_at,
        ];
    }
}
