<?php

namespace Utilities;

use Views\Renderer;

class CheckoutAccess
{
    /** Aviso mostrado cuando un administrador intenta usar el area de reservas. */
    public const MENSAJE = "La carretilla y las ordenes de reserva de cupos son del rol cliente. "
        . "El administrador gestiona rutas, servicios y salidas.";

    /**
     * El area de checkout (carretilla, pago y ordenes) es exclusiva del rol cliente.
     *
     * Si el usuario en sesion es administrador se muestra la pagina de aviso y se
     * devuelve true para que el controlador detenga su ejecucion.
     */
    public static function bloquearSiEsAdministrador(): bool
    {
        if (!Security::isAdmin()) {
            return false;
        }

        Renderer::render("noauth", ["mensaje" => Html::esc(self::MENSAJE)]);
        return true;
    }

    /**
     * Indica si el usuario puede reservar cupos (agregar a la carretilla y pagar).
     * El administrador solo consulta: el catalogo le queda en modo lectura.
     */
    public static function puedeReservar(): bool
    {
        return !Security::isAdmin();
    }

    private function __construct()
    {
    }

    private function __clone()
    {
    }
}
