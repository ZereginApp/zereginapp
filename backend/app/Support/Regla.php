<?php

namespace App\Support;

use App\Enums\CodigoRegla;

/**
 * Esquema Regla del contrato: una regla que no se cumple.
 */
final readonly class Regla
{
    /**
     * @param  int|null  $usuarioId  Miembro al que se refiere, si el aviso es sobre otra persona.
     */
    public function __construct(
        public CodigoRegla $codigo,
        public string $mensaje,
        public ?int $usuarioId = null,
    ) {}

    /** @return array{codigo: string, mensaje: string, usuario_id: int|null} */
    public function toArray(): array
    {
        return [
            'codigo' => $this->codigo->value,
            'mensaje' => $this->mensaje,
            'usuario_id' => $this->usuarioId,
        ];
    }
}
