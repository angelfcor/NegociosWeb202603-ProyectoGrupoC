<?php

namespace Utilities;

use Views\Renderer;

class CheckoutAccess
{
    /** Aviso mostrado cuando un administrador intenta usar el area de reservas. */
    public const MENSAJE = "La carretilla y las ordenes de reserva de cupos son del rol cliente. "
        . "El administrador gestiona rutas, servicios y salidas.";

    /**
     * Detiene el acceso de administradores y de usuarios sin el rol cliente.
     * Los visitantes anonimos si pueden usar la carretilla temporal.
     */
    public static function bloquearSiNoPuedeReservar(): bool
    {
        if (self::puedeReservar()) {
            return false;
        }

        Renderer::render("noauth", ["mensaje" => Html::esc(self::MENSAJE)]);
        return true;
    }

    /**
     * Un anonimo puede reservar temporalmente. Una cuenta autenticada debe estar
     * activa, tener el rol cliente vigente y no tener el rol administrador.
     */
    public static function puedeReservar(): bool
    {
        if (!Security::isLogged()) {
            return true;
        }
        if (!Security::hasActiveSession()) {
            return true;
        }
        if (Security::isAdmin()) {
            return false;
        }

        return Security::isInRol(Security::getUserId(), "cliente");
    }

    private function __construct()
    {
    }

    private function __clone()
    {
    }
}
