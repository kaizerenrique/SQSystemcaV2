<?php

namespace App\Services\Perfiles;

use App\Mail\CodigoVerificacionPerfil;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class CodigoVerificacionPerfilService
{
    public function enviar(User $usuario, Persona $persona, string $contexto): void
    {
        $limiteEnvioKey = $this->limiteEnvioCacheKey($usuario, $persona, $contexto);

        if (RateLimiter::tooManyAttempts($limiteEnvioKey, 1)) {
            throw ValidationException::withMessages([
                'codigoVerificacion' => 'Espera '.RateLimiter::availableIn($limiteEnvioKey).' segundos antes de solicitar otro código.',
            ]);
        }

        $codigo = (string) random_int(100000, 999999);
        Cache::put(
            $this->codigoCacheKey($usuario, $persona, $contexto),
            Hash::make($codigo),
            now()->addMinutes(10),
        );

        Mail::to($usuario->email, $usuario->name)->send(new CodigoVerificacionPerfil($codigo));
        RateLimiter::hit($limiteEnvioKey, 60);
    }

    public function verificar(User $usuario, Persona $persona, string $contexto, string $codigo): void
    {
        $intentosKey = $this->intentosCacheKey($usuario, $persona, $contexto);

        if (RateLimiter::tooManyAttempts($intentosKey, 5)) {
            throw ValidationException::withMessages([
                'codigoVerificacion' => 'Has excedido los intentos. Solicita un nuevo código más tarde.',
            ]);
        }

        RateLimiter::hit($intentosKey, 600);
        $codigoHash = Cache::get($this->codigoCacheKey($usuario, $persona, $contexto));

        if (! is_string($codigoHash) || ! Hash::check($codigo, $codigoHash)) {
            throw ValidationException::withMessages([
                'codigoVerificacion' => 'El código no es válido o venció. Solicita uno nuevo.',
            ]);
        }

        Cache::forget($this->codigoCacheKey($usuario, $persona, $contexto));
        RateLimiter::clear($intentosKey);
    }

    public function olvidarCodigo(User $usuario, Persona $persona, string $contexto): void
    {
        Cache::forget($this->codigoCacheKey($usuario, $persona, $contexto));
    }

    private function codigoCacheKey(User $usuario, Persona $persona, string $contexto): string
    {
        return "perfil.otp.{$contexto}.{$usuario->id}.{$persona->id}";
    }

    private function limiteEnvioCacheKey(User $usuario, Persona $persona, string $contexto): string
    {
        return "perfil.otp-envio.{$contexto}.{$usuario->id}.{$persona->id}";
    }

    private function intentosCacheKey(User $usuario, Persona $persona, string $contexto): string
    {
        return "perfil.otp-intentos.{$contexto}.{$usuario->id}.{$persona->id}";
    }
}
