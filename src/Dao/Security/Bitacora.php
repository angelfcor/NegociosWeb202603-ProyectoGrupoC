<?php

namespace Dao\Security;

class Bitacora extends \Dao\Table
{
    /**
     * Registra un evento sin interrumpir el flujo de negocio si la auditoria falla.
     * No se deben enviar contrasenas, tokens, secretos ni respuestas completas de PayPal.
     */
    public static function log(
        string $programa,
        string $descripcion,
        string $observacion = "",
        string $tipo = "SEC",
        ?int $usercod = null
    ): bool {
        try {
            return self::executeNonQuery(
                "INSERT INTO bitacora
                    (bitacorafch, bitprograma, bitdescripcion, bitobservacion, bitTipo, bitusuario)
                 VALUES (NOW(), :programa, :descripcion, :observacion, :tipo, :usercod)",
                [
                    "programa" => mb_substr($programa, 0, 255),
                    "descripcion" => mb_substr($descripcion, 0, 255),
                    "observacion" => $observacion,
                    "tipo" => mb_substr($tipo, 0, 3),
                    "usercod" => $usercod
                ]
            );
        } catch (\Throwable $ex) {
            error_log("No se pudo registrar la bitacora: " . $ex->getMessage());
            return false;
        }
    }
}
