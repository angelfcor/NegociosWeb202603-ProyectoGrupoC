<?php

namespace Controllers;

use Dao\Cart\Cart as DaoCart;
use Utilities\Cart\CartFns;
use Utilities\CheckoutAccess;
use Utilities\Html;
use Utilities\Security;

class Index extends PublicController
{
    public function run(): void
    {
        $salidas = DaoCart::getSalidasDisponibles();
        $destacadas = array_slice($salidas, 0, 6);

        foreach ($destacadas as &$item) {
            $item["productPriceFmt"] = number_format((float) $item["productPrice"], 2);
            $item["productSalidaFmt"] = $item["productSalida"]
                ? date("d/m/Y H:i", strtotime($item["productSalida"]))
                : "Por confirmar";
            $item["tieneCupo"] = intval($item["availableStock"]) > 0;
        }
        unset($item);

        $destacadas = Html::escFilas($destacadas, [
            "productName",
            "productDescription",
            "productImgUrl",
            "rutaorigen",
            "rutadestino",
            "srvnom"
        ]);

        $isLogged = Security::isLogged() && Security::hasActiveSession();
        $ownerId = $isLogged ? (int) Security::getUserId() : CartFns::getAnonCartId(false);
        $cartSummary = $ownerId ? DaoCart::getCartSummary($isLogged, $ownerId) : [
            "totalItems" => 0,
            "totalLibras" => 0,
            "totalAmount" => "0.00"
        ];

        $transferNotice = CartFns::consumeTransferNotice();

        $viewData = [
            "destacadas" => $destacadas,
            "hasDestacadas" => count($destacadas) > 0,
            "puedeReservar" => CheckoutAccess::puedeReservar(),
            "cartCount" => $cartSummary["totalItems"],
            "cartLibras" => $cartSummary["totalLibras"],
            "cartTotal" => $cartSummary["totalAmount"],
            "isLogged" => $isLogged,
            "mensaje" => Html::esc($transferNotice),
            "hasMensaje" => $transferNotice !== ""
        ];

        \Views\Renderer::render("index", $viewData);
    }
}
