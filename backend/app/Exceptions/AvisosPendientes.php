<?php

namespace App\Exceptions;

use App\Support\Regla;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Respuesta AvisosReglas del contrato: la acción del administrador incumple reglas que sí puede
 * saltarse. Responde 409 con los avisos; el frontend los muestra y repite la misma petición con
 * confirmar: true. Quien la lanza comprueba antes que no llega confirmar. Lanzada dentro de
 * DB::transaction, deshace lo que se haya escrito.
 */
class AvisosPendientes extends Exception
{
    /** @param  list<Regla>  $avisos */
    public function __construct(public readonly array $avisos, string $mensaje)
    {
        parent::__construct($mensaje);
    }

    /**
     * No se registra en el log: es una respuesta de negocio, no un error de la aplicación.
     */
    public function report(): bool
    {
        return false;
    }

    public function render(): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'avisos' => array_map(fn (Regla $aviso) => $aviso->toArray(), $this->avisos),
        ], Response::HTTP_CONFLICT);
    }
}
