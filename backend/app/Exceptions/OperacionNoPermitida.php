<?php

namespace App\Exceptions;

use App\Enums\CodigoOperacion;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Respuesta ErrorOperacion del contrato: la operación no está permitida en el estado actual.
 * Basta con lanzarla desde el controlador o un servicio: Laravel llama a render() por su
 * cuenta, sin registrarla en bootstrap/app.php.
 */
class OperacionNoPermitida extends Exception
{
    public function __construct(public readonly CodigoOperacion $codigo, string $mensaje)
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
            'codigo' => $this->codigo->value,
        ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
