<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Persona;
use App\Models\Historial;
use Illuminate\Support\Facades\Storage;

class ConsultaPublicaController extends Controller
{
    /**
     * Muestra el formulario de consulta.
     */
    public function index()
    {
        return view('consulta.index');
    }

    /**
     * Procesa la consulta por cédula y muestra los resultados.
     */
    public function show(Request $request)
    {
        $request->validate([
            'cedula' => 'required|string|max:12',
        ]);

        $cedula = $request->cedula;

        // Buscar persona por cédula
        $persona = Persona::where('cedula', $cedula)->first();

        if (!$persona) {
            return view('consulta.resultados', [
                'error' => 'No se encontraron documentos para la cédula ingresada.',
                'cedula' => $cedula
            ]);
        }

        // Obtener historiales de la persona con paginación
        $historiales = $persona->historial()
            ->with('laboratorio:id,nombre')
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('consulta.resultados', [
            'persona' => $persona,
            'historiales' => $historiales,
            'cedula' => $cedula
        ]);
    }

    /**
     * Descarga el documento desde el enlace QR.
     */
    public function ver($url_code)
    {
        return $this->descargar($url_code);
    }

    public function descargar($url_code)
    {
        $historial = Historial::where('url_code', $url_code)->firstOrFail();

        $cedula = $historial->persona->cedula ?? 'desconocido';
        $fecha = $historial->created_at->format('Y-m-d');
        $extension = strtolower(pathinfo($historial->nombreArchivo, PATHINFO_EXTENSION)) ?: 'pdf';
        $nombreDescarga = "documento_{$cedula}_{$fecha}.{$extension}";
        $headers = [
            'Content-Type' => $extension === 'pdf' ? 'application/pdf' : 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ];

        foreach (['local', 'public'] as $diskName) {
            $disk = Storage::disk($diskName);
            if ($disk->exists($historial->nombreArchivo)) {
                return $disk->download($historial->nombreArchivo, $nombreDescarga, $headers);
            }
        }

        abort(404, 'El archivo no existe en el servidor.');
    }
}
