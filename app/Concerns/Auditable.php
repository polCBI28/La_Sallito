<?php

namespace App\Concerns;

use App\Models\Auditoria;
use Illuminate\Database\Eloquent\Model;

/**
 * Agrega auditoría automática a un modelo.
 *
 * Cada vez que el modelo se crea, modifica o elimina, se guarda un registro
 * en la tabla "auditorias" con el usuario, la fecha y hora, y los valores
 * anteriores y nuevos. Solo hay que poner "use Auditable;" en el modelo.
 */
trait Auditable
{
    /** Campos que no vale la pena guardar en la auditoría */
    // stock y cantidad_actual cambian en cada movimiento: ese historial ya está en movimientos_inventario
    protected static array $camposNoAuditados = ['created_at', 'updated_at', 'password', 'remember_token', 'stock', 'cantidad_actual'];

    public static function bootAuditable(): void
    {
        static::created(function (Model $modelo) {
            Auditoria::registrar($modelo, 'creado', null, static::limpiar($modelo->getAttributes()));
        });

        static::updated(function (Model $modelo) {
            $nuevos = static::limpiar($modelo->getChanges());

            if (empty($nuevos)) {
                return;
            }

            $anteriores = array_intersect_key($modelo->getOriginal(), $nuevos);

            Auditoria::registrar($modelo, static::accionDeCambio($nuevos), $anteriores, $nuevos);
        });

        static::deleted(function (Model $modelo) {
            Auditoria::registrar($modelo, 'eliminado', static::limpiar($modelo->getAttributes()), null);
        });
    }

    /** Pone un nombre más claro a ciertos cambios (anular, activar, desactivar...) */
    protected static function accionDeCambio(array $cambios): string
    {
        return match (true) {
            ($cambios['estado'] ?? null) === 'anulada' => 'anulado',
            ($cambios['estado'] ?? null) === 'cancelada' => 'cancelado',
            ($cambios['estado'] ?? null) === 'finalizada' => 'finalizado',
            array_key_exists('activo', $cambios) && count($cambios) === 1 => $cambios['activo'] ? 'activado' : 'desactivado',
            default => 'actualizado',
        };
    }

    protected static function limpiar(array $valores): array
    {
        return array_diff_key($valores, array_flip(static::$camposNoAuditados));
    }
}
