<?php

namespace Utilities\Cart;

class CartFns
{
    public static function getAuthTimeDelta()
    {
        return 21600; // 6 * 60 * 60; // horas * minutos * segundo
        // No puede ser mayor a 34 días
    }

    public static function getUnAuthTimeDelta()
    {
        return 600; // 10 * 60; // h, m, s
        // No puede ser mayor a 34 días
    }

    public static function consumeTransferNotice(): string
    {
        \Utilities\Security::startSession();
        $notice = isset($_SESSION["cart_transfer_notice"])
            ? (string) $_SESSION["cart_transfer_notice"]
            : "";
        unset($_SESSION["cart_transfer_notice"]);
        return $notice;
    }

    public static function getAnonCartId(bool $createIfMissing = true): string
    {
        \Utilities\Security::startSession();

        if (!empty($_SESSION["anon_cart_id"]) && is_string($_SESSION["anon_cart_id"])) {
            return $_SESSION["anon_cart_id"];
        }

        if (!empty($_COOKIE["encaex_anon_cart"]) && preg_match("/^[a-f0-9]{32}$/", $_COOKIE["encaex_anon_cart"])) {
            $_SESSION["anon_cart_id"] = $_COOKIE["encaex_anon_cart"];
            return $_SESSION["anon_cart_id"];
        }

        if (!$createIfMissing) {
            return "";
        }

        $anonId = bin2hex(random_bytes(16));
        $_SESSION["anon_cart_id"] = $anonId;
        if (!headers_sent()) {
            $https = !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off";
            setcookie("encaex_anon_cart", $anonId, [
                "expires" => time() + 86400 * 7,
                "path" => "/",
                "secure" => $https,
                "httponly" => true,
                "samesite" => "Lax"
            ]);
        }
        return $anonId;
    }
}
