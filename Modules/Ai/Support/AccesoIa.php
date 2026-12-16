<?php

namespace Modules\Ai\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Throwable;

/**
 * Regla única de acceso a Aracodito con IA.
 *
 * - Aracodito solo funciona para los roles `admin` y `Administrador`.
 * - El permiso `ia_aracodito` se asigna por rol (lo administra el rol admin).
 * - El rol `admin` conserva su interruptor personal en el perfil.
 * - Los demás roles habilitados usan la IA sin interruptor propio: al
 *   quitarles el permiso dejan de tener acceso de inmediato.
 */
class AccesoIa
{
    public const PERMISO = 'ia_aracodito';

    public const ROL_ADMIN = 'admin';

    /** Permiso para ver y editar el precio de venta al usuario final. */
    public const PERMISO_PRECIO_VENTA = 'ia_precio_venta';

    /** Roles que pueden usar Aracodito. El resto trabaja con SweetAlert2. */
    public const ROLES_ARACODITO = ['admin', 'Administrador'];

    public static function disponible(?Authenticatable $usuario): bool
    {
        if ($usuario === null || ! (bool) ($usuario->aracodito_enabled ?? false)) {
            return false;
        }

        if (! self::esRolAracodito($usuario)) {
            return false;
        }

        try {
            if (! method_exists($usuario, 'hasPermissionTo') || ! $usuario->hasPermissionTo(self::PERMISO)) {
                return false;
            }
        } catch (Throwable) {
            // El permiso todavía no existe (módulo sin migrar): sin acceso.
            return false;
        }

        if (self::esAdmin($usuario)) {
            return (bool) ($usuario->aracodito_ia_enabled ?? false);
        }

        return true;
    }

    /**
     * Indica si el rol de la cuenta puede usar Aracodito.
     */
    public static function esRolAracodito(?Authenticatable $usuario): bool
    {
        if ($usuario === null || ! method_exists($usuario, 'hasAnyRole')) {
            return false;
        }

        return $usuario->hasAnyRole(self::ROLES_ARACODITO);
    }

    public static function esAdmin(?Authenticatable $usuario): bool
    {
        return $usuario !== null
            && method_exists($usuario, 'hasRole')
            && $usuario->hasRole(self::ROL_ADMIN);
    }

    /**
     * El costo real (lo que cobra el proveedor) solo lo ve el rol `admin`.
     */
    public static function puedeVerCostoReal(?Authenticatable $usuario): bool
    {
        return self::esAdmin($usuario);
    }

    /**
     * El precio que se cobra al usuario final lo ve el rol `admin` y los roles
     * con el permiso `ia_precio_venta` (Administrador u otro rol elegido
     * desde Seguridad).
     */
    public static function puedeVerPrecioVenta(?Authenticatable $usuario): bool
    {
        if ($usuario === null) {
            return false;
        }

        if (self::esAdmin($usuario)) {
            return true;
        }

        try {
            return method_exists($usuario, 'hasPermissionTo')
                && $usuario->hasPermissionTo(self::PERMISO_PRECIO_VENTA);
        } catch (Throwable) {
            // Permiso aún no migrado: sin acceso al precio de venta.
            return false;
        }
    }
}
