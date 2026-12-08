<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Traits\Servicios\Consultabcv;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use App\Models\Historial;
use App\Models\Persona;
use App\Models\Reserva;
use App\Models\ReservaItem;
use App\Models\User;
use App\Services\Reservas\CumplimientoReserva;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;



class ApiController extends Controller
{
    use Consultabcv;

    /**
     * Obtener el último valor del BCV
     * 
     * @return JsonResponse
     */
    public function bcv_valor(): JsonResponse
    {
        try {
            $valor = $this->valordelusd();
            
            // Si no se encuentra ningún valor
            if ($valor === null) {
                return response()->json([
                    'status' => 404,
                    'message' => 'No se encontró ningún valor almacenado para el USD',
                    'data' => null
                ], 404);
            }
            
            return response()->json([
                'status' => 200,
                'message' => 'Valor del USD obtenido exitosamente',
                'data' => [
                    'valor' => $valor,
                    'moneda' => 'USD',
                    'fuente' => 'BCV'
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Error interno al obtener el valor del USD',
                'error' => config('app.debug') ? $e->getMessage() : 'Detalles disponibles solo en entorno de desarrollo'
            ], 500);
        }
    }

    /**
     * Genera una URL simbólica única para el sistema QR
     * 
     * @return JsonResponse
     */
    public function generadorDeEnlaces(): JsonResponse
    {
        try {
            $urlBase = rtrim(config('app.url'), '/');
            $maxIntentos = 10;
            $codigoUnico = null;

            for ($intento = 0; $intento < $maxIntentos; $intento++) {
                $candidato = Str::random(21);
                if (!Historial::where('url_code', $candidato)->exists()) {
                    $codigoUnico = $candidato;
                    break;
                }
            }

            if ($codigoUnico === null) {
                throw new \RuntimeException('No se pudo generar un código único después de múltiples intentos');
            }

            $urlSimbolica = $urlBase . '/documentos/' . $codigoUnico;

            return response()->json([
                "status" => 200,
                "message" => "URL simbólico generado exitosamente",
                "url" => $urlSimbolica,
                "codeUrl" => $codigoUnico
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Error al generar URL simbólico',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }


    /**
     * Sube un documento y lo asocia a un historial
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function doc(Request $request, ?string $reserva = null): JsonResponse
    {
        try {
            $laboratorio = $request->user()->laboratorio;
            if (! $laboratorio) {
                return response()->json([
                    'status' => 403,
                    'message' => 'El usuario autenticado no tiene un laboratorio asociado',
                ], 403);
            }

            $validator = Validator::make($request->all(), [
                'file' => ['required', 'string', 'max:13981100'],
                'persona_id' => ['nullable', 'integer', 'exists:personas,id'],
                'url_simbol' => ['required', 'url', 'max:2048'],
                'url_code' => [
                    'required',
                    'string',
                    'size:21',
                    'alpha_num',
                    Rule::unique('historials', 'url_code'),
                ],
            ]);

            if ($validator->fails()) {
                throw new ValidationException($validator);
            }

            if ($reserva === null && ! $request->filled('persona_id')) {
                throw ValidationException::withMessages([
                    'persona_id' => 'El campo persona_id es obligatorio al subir un documento sin reserva.',
                ]);
            }

            $reservaVinculada = null;
            $personaId = $request->input('persona_id');
            if ($reserva !== null) {
                $reservaVinculada = Reserva::query()
                    ->where('laboratorio_id', $laboratorio->id)
                    ->with(['items.prueba'])
                    ->find($reserva);

                if ($reservaVinculada === null) {
                    return response()->json([
                        'status' => 404,
                        'message' => 'No se encontró la reserva para este laboratorio',
                    ], 404);
                }

                if (! in_array($reservaVinculada->estado, [
                    Reserva::ESTADO_ACEPTADA,
                    Reserva::ESTADO_COMPLETADA,
                ], true)) {
                    throw ValidationException::withMessages([
                        'reserva' => 'Solo se pueden subir resultados para reservas aceptadas.',
                    ]);
                }

                if ($reservaVinculada->items->contains(function (ReservaItem $item): bool {
                    $codigo = $item->codigo_alterno ?? $item->prueba?->codigo_alterno;

                    return ! is_string($codigo) || trim($codigo) === '';
                })) {
                    throw ValidationException::withMessages([
                        'reserva' => 'No se puede asociar el resultado porque una o más pruebas no tienen código alterno.',
                    ]);
                }

                if ($personaId === null) {
                    $personaId = $reservaVinculada->persona_id;
                }

                if ($personaId !== null) {
                    $persona = Persona::query()->findOrFail($personaId);
                    $coincideConReserva = $reservaVinculada->persona_id !== null
                        ? (int) $reservaVinculada->persona_id === (int) $persona->id
                        : $reservaVinculada->paciente_nacionalidad === $persona->nacionalidad
                            && $reservaVinculada->paciente_cedula === $persona->cedula;

                    if (! $coincideConReserva) {
                        throw ValidationException::withMessages([
                            'persona_id' => 'La persona indicada no coincide con el paciente de la reserva.',
                        ]);
                    }
                }
            }

            $urlSimbolicaEsperada = rtrim(config('app.url'), '/') . '/documentos/' . $request->url_code;
            if (!hash_equals($urlSimbolicaEsperada, $request->url_simbol)) {
                return response()->json([
                    'status' => 422,
                    'message' => 'La URL simbólica no corresponde al código recibido',
                ], 422);
            }

            $decodedPdf = $this->processBase64Pdf($request->input('file'));
            $fileName = $this->generateUniqueFilename('pdf');
            $disk = Storage::disk('local');

            if (!$disk->put($fileName, $decodedPdf)) {
                throw new \RuntimeException('No se pudo guardar el archivo PDF');
            }

            try {
                $historial = DB::transaction(function () use (
                    $laboratorio,
                    $request,
                    $fileName,
                    $urlSimbolicaEsperada,
                    $personaId,
                    $reservaVinculada,
                ) {
                    if ($personaId !== null) {
                        $laboratorio->personas()->syncWithoutDetaching([$personaId]);
                    }

                    $historial = Historial::create([
                        'persona_id' => $personaId,
                        'laboratorio_id' => $laboratorio->id,
                        'nombreArchivo' => $fileName,
                        'url_simbol' => $urlSimbolicaEsperada,
                        'url_code' => $request->url_code,
                        'url_documento' => $urlSimbolicaEsperada,
                    ]);

                    if ($reservaVinculada !== null) {
                        app(CumplimientoReserva::class)->vincularResultado(
                            $reservaVinculada,
                            $historial,
                            $request->user(),
                        );
                    }

                    return $historial;
                });
            } catch (\Throwable $e) {
                $disk->delete($fileName);
                throw $e;
            }

            if ($reservaVinculada === null) {
                $this->vincularReserva($historial);
            }

            $data = [
                "status" => 201,
                "message" => "Documento subido exitosamente",
                "data" => $historial,
            ];

            if ($reservaVinculada !== null) {
                $data['reserva_id'] = $reservaVinculada->id;
                $data['estado_cumplimiento'] = $reservaVinculada->fresh()->estado_cumplimiento;
            }

            return response()->json($data, 201);

        } catch (ValidationException $e) {
            return response()->json([
                'status' => 422,
                'message' => 'Error de validación',
                'errors' => $e->errors()
            ], 422);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'status' => 422,
                'message' => 'El archivo debe ser un PDF válido de hasta 10 MB',
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Error al subir el documento',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Intenta asociar el documento con la reserva correspondiente.
     * Un fallo aquí nunca debe impedir que el PDF quede guardado.
     */
    private function vincularReserva(Historial $historial): void
    {
        try {
            app(\App\Services\Reservas\VincularResultadoAutomatico::class)->intentar($historial);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('No se pudo vincular el resultado a una reserva.', [
                'historial_id' => $historial->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function processBase64Pdf(string $fileData): string
    {
        if (!preg_match('/\Adata:application\/pdf;base64,([A-Za-z0-9+\/]*={0,2})\z/', $fileData, $matches)) {
            throw new \InvalidArgumentException('Formato PDF base64 inválido');
        }

        $decodedFile = base64_decode($matches[1], true);
        if ($decodedFile === false || strlen($decodedFile) > 10 * 1024 * 1024) {
            throw new \InvalidArgumentException('PDF inválido o demasiado grande');
        }

        if (!str_starts_with($decodedFile, '%PDF-')) {
            throw new \InvalidArgumentException('El contenido no tiene una cabecera PDF válida');
        }

        return $decodedFile;
    }

    /**
     * Genera un nombre de archivo único
     */
    private function generateUniqueFilename(string $extension): string
    {
        $maxAttempts = 10;
        $attempt = 0;

        do {
            $filename = Str::random(40).'.'.$extension;
            $attempt++;
        } while (Historial::where('nombreArchivo', $filename)->exists() && $attempt < $maxAttempts);

        if (Historial::where('nombreArchivo', $filename)->exists()) {
            throw new \RuntimeException('No se pudo generar un nombre de archivo único');
        }

        return $filename;
    }

    /**
     * Obtener información de usuario por cédula
     * 
     * @param string $cedula
     * @return JsonResponse
     */
    public function cedulaInfo($cedula): JsonResponse
    {
        try {
            // Buscar persona usando una sola consulta optimizada
            $persona = Persona::where('cedula', $cedula)->first();
            
            if (!$persona) {
                return response()->json([
                    "status" => 404,
                    "message" => "Cédula no registrada en el sistema",
                    "data" => null
                ], 404);
            }

            return response()->json([
                "status" => 200,
                "message" => "Perfil de usuario obtenido exitosamente",
                "data" => $persona
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Error al buscar información de cédula',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Obtiene información del usuario autenticado
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function infouser(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            // Carga eficiente de relaciones necesarias
            $user->load([
                'roles:id,name',
                'laboratorio:id,user_id,rif,nombre' // Especifica las columnas necesarias
            ]);
            
            // Obtener solo los nombres de los roles como array
            $roleNames = $user->getRoleNames()->toArray();
            
            // Preparar respuesta personalizada
            $userData = [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'laboratorio' => $user->laboratorio, // Ya está cargado por el load()
                'roles' => $roleNames,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at
            ];

            return response()->json([
                "status" => 200,
                "message" => "Información del usuario obtenida exitosamente",
                "data" => $userData
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Error al obtener información del usuario',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Genera un identificador único de 12 caracteres para menores sin cédula
     * 
     * @return JsonResponse
     */
    public function generarTokenMenorSinCedula(): JsonResponse
    {
        try {
            $maxAttempts = 50; // Límite de intentos
            $msc = null;
            
            // Generar identificador único
            for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
                // Generar 8 dígitos numéricos
                $digitos = str_pad(random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
                $msc = 'MSC-' . $digitos; // Total: 4 + 8 = 12 caracteres
                
                // Verificar unicidad
                if (!Persona::where('cedula', $msc)->exists()) {
                    break;
                }
                
                $msc = null;
            }
            
            if (!$msc) {
                throw new \RuntimeException('No se pudo generar identificador único después de ' . $maxAttempts . ' intentos');
            }
            
            return response()->json([
                "status" => 200,
                "message" => "Identificador para menor sin cédula generado exitosamente",
                "data" => $msc
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Error al generar identificador',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }


    public function registrarperfil(Request $request): JsonResponse
    {
        try {
            $laboratorio = $request->user()->laboratorio;
            if (!$laboratorio) {
                return response()->json([
                    'status' => 403,
                    'message' => 'El usuario autenticado no tiene un laboratorio asociado',
                ], 403);
            }

            $request->validate([
                'nombres' => 'required|string|min:3|max:120',
                'apellidos' => 'required|string|min:4|max:120',
                'fnacimiento' => 'nullable|date',
                'sexo' => 'required|in:Femenino,Masculino', 
                'nacionalidad' => 'required|string|in:V,E',
                'cedula' => 'required|string|min:6|max:12',
                'codigo_internacional' => 'required|string|size:3',
                'codigo_operador' => 'required|string|size:3',
                'nrotelefono' => 'required|string|min:7|max:11',
                'whatsapp' => 'required|boolean'
            ]);
            
            [$perfil, $telefono] = DB::transaction(function () use ($request, $laboratorio) {
                $perfil = Persona::firstOrCreate(
                    ['cedula' => $request->cedula],
                    [
                        'nacionalidad' => $request->nacionalidad,
                        'nombres' => $request->nombres,
                        'apellidos' => $request->apellidos,
                        'fnacimiento' => $request->fnacimiento,
                        'sexo' => $request->sexo,
                    ]
                );

                $laboratorio->personas()->syncWithoutDetaching([$perfil->id]);

                $telefono = $perfil->telefono()->first();
                if (!$telefono) {
                    $telefono = $perfil->telefono()->create([
                        'codigo_internacional' => $request->codigo_internacional,
                        'codigo_operador' => $request->codigo_operador,
                        'nrotelefono' => $request->nrotelefono,
                        'whatsapp' => $request->whatsapp,
                    ]);
                }

                return [$perfil, $telefono];
            });
            
            return response()->json([
                'status' => 201,
                'message' => 'Perfil registrado exitosamente',
                'data' => [
                    'perfil' => $perfil,
                    'telefono' => $telefono
                ]
            ], 201);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => 422,
                'message' => 'Error de validación',
                'errors' => $e->errors()
            ], 422);
            
        } catch (\Exception $e) {
            return response()->json([
                'status' => 500,
                'message' => 'Error al registrar el perfil',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}
