<?php

namespace Controllers\Checkout;

use Controllers\PublicController;
use Dao\Cart\Cart as DaoCart;
use Dao\Productos\Productos as DaoProductos;
use Utilities\Cart\CartFns;
use Utilities\CheckoutAccess;
use Utilities\Html;
use Utilities\Security;
use Views\Renderer;

class Catalogo extends PublicController
{
    private $partialName = "";
    private $rutacod = 0;
    private $srvcod = 0;
    private $mensaje = "";
    private $error = "";

    public function run(): void
    {
        $isLogged = Security::isLogged() && Security::hasActiveSession();
        $ownerId = $isLogged ? (int) Security::getUserId() : CartFns::getAnonCartId(true);
        $puedeReservar = CheckoutAccess::puedeReservar();

        if ($this->isPostBack()) {
            if (!$puedeReservar) {
                $this->error = "El administrador no puede reservar cupos; esa accion es del rol cliente.";
            } elseif (!Security::verifyCsrf($_POST["xsftoken"] ?? "")) {
                $this->error = "Token de seguridad invalido. Intenta de nuevo.";
            } else {
                $productId = intval($_POST["productId"] ?? 0);
                $cantidad = filter_var(
                    $_POST["cantidad"] ?? null,
                    FILTER_VALIDATE_INT,
                    ["options" => ["min_range" => 1, "max_range" => 100000]]
                );
                if ($cantidad === false) {
                    $this->error = "Ingresa una cantidad entera de libras valida.";
                } else {
                    $res = DaoCart::addOrUpdateItem($isLogged, $ownerId, $productId, $cantidad, false);
                    if ($res["ok"]) {
                        $this->mensaje = $res["msg"];
                    } else {
                        $this->error = $res["msg"];
                    }
                }
            }
        }

        $this->partialName = trim((string) ($_GET["partialName"] ?? ""));
        $this->rutacod = intval($_GET["rutacod"] ?? 0);
        $this->srvcod = intval($_GET["srvcod"] ?? 0);

        $salidas = DaoCart::getSalidasDisponibles($this->partialName, $this->rutacod, $this->srvcod);
        $cartSummary = DaoCart::getCartSummary($isLogged, $ownerId);

        $inCartMap = [];
        foreach ($cartSummary["items"] as $cItem) {
            $inCartMap[(int) $cItem["productId"]] = (int) $cItem["crrctd"];
        }

        foreach ($salidas as &$salida) {
            $pid = (int) $salida["productId"];
            $salida["productPriceFmt"] = number_format((float) $salida["productPrice"], 2);
            $salida["productSalidaFmt"] = $salida["productSalida"]
                ? date("d/m/Y H:i", strtotime($salida["productSalida"]))
                : "Por confirmar";
            $salida["enCarretilla"] = isset($inCartMap[$pid]);
            $salida["qtyEnCarretilla"] = $inCartMap[$pid] ?? 0;
            $salida["tieneCupo"] = intval($salida["availableStock"]) > 0;
        }
        unset($salida);

        $salidas = Html::escFilas($salidas, [
            "productName",
            "productDescription",
            "productImgUrl",
            "rutaorigen",
            "rutadestino",
            "srvnom",
            "srvdsc"
        ]);

        $rutas = Html::escFilas(DaoProductos::getRutas(), ["rutaorigen", "rutadestino"]);
        foreach ($rutas as &$r) {
            $r["selected"] = intval($r["rutacod"]) === $this->rutacod;
        }
        unset($r);

        $servicios = Html::escFilas(DaoProductos::getServicios(), ["srvnom"]);
        foreach ($servicios as &$s) {
            $s["selected"] = intval($s["srvcod"]) === $this->srvcod;
        }
        unset($s);

        $transferNotice = CartFns::consumeTransferNotice();
        if ($transferNotice !== "") {
            $this->mensaje = trim($this->mensaje . " " . $transferNotice);
        }

        $viewData = [
            "partialName" => Html::esc($this->partialName),
            "rutas" => $rutas,
            "servicios" => $servicios,
            "salidas" => $salidas,
            "hasSalidas" => count($salidas) > 0,
            "salidasCount" => count($salidas),
            "puedeReservar" => $puedeReservar,
            "cartCount" => $cartSummary["totalItems"],
            "cartLibras" => $cartSummary["totalLibras"],
            "cartTotal" => $cartSummary["totalAmount"],
            "mensaje" => Html::esc($this->mensaje),
            "hasMensaje" => $this->mensaje !== "",
            "error" => Html::esc($this->error),
            "hasError" => $this->error !== "",
            "xsftoken" => Security::csrfToken()
        ];

        Renderer::render("checkout/catalogo", $viewData);
    }
}
