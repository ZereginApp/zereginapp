<?php

namespace App\Exceptions;

use App\Support\Regla;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Respuesta ReglasIncumplidas del contrato: el miembro no puede inscribirse, o cancelar su
 * inscripción, porque incumple alguna regla. Responde 422 con todas ellas. A diferencia de
 * AvisosPendientes, no se puede confirmar para saltárselas. Lanzada dentro de DB::transaction,
 * deshace lo que se haya escrito.
 */
class ReglasIncumplidas extends Exception
{
    /** @param  list<Regla>  $motivos */
    public function __construct(public readonly array $motivos, string $mensaje)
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
            'motivos' => array_map(fn (Regla $motivo) => $motivo->toArray(), $this->motivos),
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
