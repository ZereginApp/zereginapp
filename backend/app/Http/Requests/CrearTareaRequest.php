<?php

namespace App\Http\Requests;

use App\Models\Tarea;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Valida los datos de POST /api/admin/tareas (crearTarea), esquema TareaEntrada del contrato.
 * Cada regla de fechas y plazas coincide con su restricción CHECK de la migración de tareas,
 * para que MySQL nunca rechace una fila que la validación ha dado por buena.
 */
class CrearTareaRequest extends FormRequest
{
    /**
     * ISO 8601 con desfase, con milisegundos o sin ellos. date_format vuelve a formatear la fecha
     * y la compara con la recibida, así que hacen falta los dos desfases: P da +00:00 y p da Z,
     * que es lo que envía toISOString() de JavaScript (con milisegundos, .v). Sin desfase no
     * coincide ninguno: la hora sería ambigua.
     */
    private const FORMATO_FECHA = 'date_format:Y-m-d\TH:i:sP,Y-m-d\TH:i:sp,Y-m-d\TH:i:s.vP,Y-m-d\TH:i:s.vp';

    /**
     * Las rutas van en el grupo admin, que ya comprueba el rol.
     */
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'tipo_tarea_id' => ['required', 'integer', 'exists:tipos_tarea,id'],
            'titulo' => ['required', 'string', 'max:180'],
            'descripcion' => ['required', 'string', 'max:5000'],
            'punto_encuentro' => ['required', 'string', 'max:255'],
            'instrucciones' => ['required', 'string', 'max:5000'],

            /* after y before_or_equal comparan instantes, aunque las fechas lleguen con desfases
            distintos. Solo usan el primer formato de date_format, pero si no encaja, interpretan
            la fecha sin formato, así que también funcionan con los otros tres. */
            'inicio' => ['required', self::FORMATO_FECHA, 'after:now'],
            /* Sin exigir el mismo día: una tarea de 22:30 a 01:30 es válida (chk_tareas_fechas). */
            'fin' => ['required', self::FORMATO_FECHA, 'after:inicio'],
            'limite_inscripcion' => ['required', self::FORMATO_FECHA, 'before_or_equal:inicio'],
            'limite_cancelacion' => ['required', self::FORMATO_FECHA, 'before_or_equal:inicio'],

            /* Los máximos evitan valores absurdos; las columnas son enteros sin signo. */
            'plazas_minimas' => ['required', 'integer', 'min:0', 'max:1000'],
            'plazas_maximas' => ['required', 'integer', 'min:1', 'max:1000', 'gte:plazas_minimas'],
            'antiguedad_minima' => ['nullable', 'integer', 'min:0', 'max:100'],

            /* Sin categorías, o con la lista vacía, la tarea queda abierta a todas. distinct evita
            que la clave primaria de categoria_tarea rechace una categoría repetida. */
            'categoria_ids' => ['nullable', 'array'],
            'categoria_ids.*' => ['integer', 'distinct', 'exists:categorias,id'],

            'admite_lista_espera' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Las reglas de fechas comparan instantes, pero las restricciones CHECK comparan lo guardado:
     * hora de Madrid, sin milisegundos ni desfase. No siempre coinciden: dos fechas pueden
     * diferir solo en milisegundos, y la noche del cambio de hora de octubre las 02:15 pueden ser
     * posteriores a las 02:30. Sin esta comprobación, MySQL rechazaría la fila con un 500.
     *
     * @return array<int, \Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $campos = ['inicio', 'fin', 'limite_inscripcion', 'limite_cancelacion'];

                /* Una fecha con error puede no ser interpretable, y su error ya se devuelve. */
                if ($validator->errors()->hasAny($campos)) {
                    return;
                }

                $guardadas = array_map(Tarea::fechaComoSeGuarda(...), $this->only($campos));

                if ($guardadas['fin'] <= $guardadas['inicio']) {
                    $validator->errors()->add('fin', 'El campo fin debe ser posterior a inicio en hora de Madrid, sin contar los milisegundos.');
                }

                foreach (['limite_inscripcion', 'limite_cancelacion'] as $limite) {
                    if ($guardadas[$limite] > $guardadas['inicio']) {
                        $validator->errors()->add($limite, "El campo {$this->attributes()[$limite]} no puede ser posterior a inicio en hora de Madrid.");
                    }
                }
            },
        ];
    }

    /**
     * Los mensajes por defecto mostrarían la lista de formatos y la palabra "now".
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_format' => 'El campo :attribute debe ser una fecha y hora con desfase, como 2027-08-05T22:30:00+02:00.',
            'inicio.after' => 'El campo inicio debe ser posterior al momento actual.',
        ];
    }

    /**
     * Nombres legibles para los mensajes de error
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tipo_tarea_id' => 'tipo de tarea',
            'titulo' => 'título',
            'descripcion' => 'descripción',
            'punto_encuentro' => 'punto de encuentro',
            'instrucciones' => 'instrucciones',
            'inicio' => 'inicio',
            'fin' => 'fin',
            'limite_inscripcion' => 'límite de inscripción',
            'limite_cancelacion' => 'límite de cancelación',
            'plazas_minimas' => 'plazas mínimas',
            'plazas_maximas' => 'plazas máximas',
            'antiguedad_minima' => 'antigüedad mínima',
            'categoria_ids' => 'categorías',
            'categoria_ids.*' => 'categoría',
            'admite_lista_espera' => 'admite lista de espera',
        ];
    }
}
