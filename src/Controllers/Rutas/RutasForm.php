<?php

namespace Controllers\Rutas;

use Controllers\PrivateController;
use Controllers\PrivateNoAuthException;
use Dao\Rutas\Rutas as DaoRutas;
use Utilities\Html;
use Utilities\Security;
use Utilities\Site;
use Utilities\Validators;
use Views\Renderer;

const RUTAS_FORM_VIEW = "rutas/rutasForm";
const RUTAS_LIST_URL = "index.php?page=Rutas_RutasList";

class RutasForm extends PrivateController
{
    private $viewData = [];
    private $mode = "DSP";
    private $modeDscArr = [
        "INS" => "Nueva ruta",
        "DSP" => "Detalle de la ruta %s",
        "UPD" => "Editar la ruta %s",
        "DEL" => "Desactivar la ruta %s"
    ];
    private $readonly = "";
    private $disabled = "";
    private $showGuardar = true;
    private $error = "";
    private $ruta = [
        "rutacod" => 0,
        "rutaorigen" => "",
        "rutadestino" => "",
        "rutaest" => "ACT"
    ];

    public function run(): void
    {
        try {
            $this->getData();

            if ($this->isPostBack() && $this->mode !== "DSP") {
                if (!Security::verifyCsrf($_POST["xsftoken"] ?? "")) {
                    $this->error = "La solicitud no es valida. Volve a abrir el formulario.";
                } elseif ($this->mode === "DEL") {
                    $this->handleDelete();
                } elseif ($this->validateData()) {
                    $this->handlePostAction();
                }
            }

            $this->setViewData();
            Renderer::render(RUTAS_FORM_VIEW, $this->viewData);
        } catch (PrivateNoAuthException $ex) {
            throw $ex;
        } catch (\Exception $ex) {
            Site::redirectToWithMsg(
                RUTAS_LIST_URL,
                $ex->getMessage()
            );
        }
    }

    private function getData(): void
    {
        $this->mode = $_GET["mode"] ?? "NOF";

        if (!is_string($this->mode) || !isset($this->modeDscArr[$this->mode])) {
            throw new \Exception("Modo de formulario invalido.");
        }

        if (!$this->isFeatureAutorized("Controllers\\Rutas\\" . $this->mode)) {
            throw new PrivateNoAuthException();
        }

        $this->readonly = ($this->mode === "DSP" || $this->mode === "DEL")
            ? "readonly" : "";
        $this->disabled = ($this->mode === "DSP" || $this->mode === "DEL")
            ? "disabled" : "";
        $this->showGuardar = $this->mode !== "DSP";

        if ($this->mode !== "INS") {
            $codigo = isset($_GET["rutacod"]) && is_scalar($_GET["rutacod"])
                ? intval($_GET["rutacod"]) : 0;

            if ($codigo <= 0) {
                throw new \Exception("El codigo de la ruta es invalido.");
            }

            $this->ruta = DaoRutas::getById($codigo);
            if (!$this->ruta) {
                throw new \Exception("No se encontro la ruta.");
            }
        }
    }

    private function validateData(): bool
    {
        $origen = $_POST["rutaorigen"] ?? "";
        $destino = $_POST["rutadestino"] ?? "";
        $estado = $_POST["rutaest"] ?? "";

        $this->ruta["rutaorigen"] = is_string($origen) ? trim($origen) : "";
        $this->ruta["rutadestino"] = is_string($destino) ? trim($destino) : "";
        $this->ruta["rutaest"] = is_string($estado) ? $estado : "";

        $tieneErrores = false;

        $this->ruta["rutaorigen_error"] = "";
        $this->ruta["rutadestino_error"] = "";
        $this->ruta["rutaest_error"] = "";

        if (Validators::IsEmpty($this->ruta["rutaorigen"])) {
            $this->ruta["rutaorigen_error"] = "El origen es obligatorio.";
            $tieneErrores = true;
        } elseif (strlen($this->ruta["rutaorigen"]) > 80) {
            $this->ruta["rutaorigen_error"] = "El origen no puede superar 80 caracteres.";
            $tieneErrores = true;
        }

        if (Validators::IsEmpty($this->ruta["rutadestino"])) {
            $this->ruta["rutadestino_error"] = "El destino es obligatorio.";
            $tieneErrores = true;
        } elseif (strlen($this->ruta["rutadestino"]) > 80) {
            $this->ruta["rutadestino_error"] = "El destino no puede superar 80 caracteres.";
            $tieneErrores = true;
        }

        if (!in_array($this->ruta["rutaest"], ["ACT", "INA"], true)) {
            $this->ruta["rutaest_error"] = "El estado seleccionado es invalido.";
            $tieneErrores = true;
        }

        if (!$tieneErrores && DaoRutas::existeDuplicado(
            $this->ruta["rutaorigen"],
            $this->ruta["rutadestino"],
            intval($this->ruta["rutacod"])
        )) {
            $this->error = "Ya existe una ruta con ese origen y destino.";
            $tieneErrores = true;
        }

        return !$tieneErrores;
    }

    private function handlePostAction(): void
    {
        switch ($this->mode) {
            case "INS":
                $resultado = DaoRutas::new(
                    $this->ruta["rutaorigen"],
                    $this->ruta["rutadestino"],
                    $this->ruta["rutaest"]
                );
                if ($resultado !== false) {
                    Site::redirectToWithMsg(
                        RUTAS_LIST_URL,
                        "Ruta creada correctamente."
                    );
                }
                break;
            case "UPD":
                $resultado = DaoRutas::update(
                    $this->ruta["rutaorigen"],
                    $this->ruta["rutadestino"],
                    $this->ruta["rutaest"],
                    intval($this->ruta["rutacod"])
                );
                if ($resultado !== false) {
                    Site::redirectToWithMsg(
                        RUTAS_LIST_URL,
                        "Ruta actualizada correctamente."
                    );
                }
                break;
        }

        $this->error = "No se pudo guardar la informacion de la ruta.";
    }

    private function handleDelete(): void
    {
        $resultado = DaoRutas::delete(intval($this->ruta["rutacod"]));

        if ($resultado !== false) {
            Site::redirectToWithMsg(
                RUTAS_LIST_URL,
                "Ruta desactivada correctamente."
            );
        }

        $this->error = "No se pudo desactivar la ruta.";
    }

    private function setViewData(): void
    {
        $this->viewData["mode"] = $this->mode;
        $this->viewData["modeDsc"] = sprintf(
            $this->modeDscArr[$this->mode],
            intval($this->ruta["rutacod"])
        );
        $this->viewData["rutacod"] = intval($this->ruta["rutacod"]);
        $this->viewData["rutaorigen"] = Html::esc($this->ruta["rutaorigen"]);
        $this->viewData["rutadestino"] = Html::esc($this->ruta["rutadestino"]);
        $this->viewData["rutaest"] = $this->ruta["rutaest"];
        $this->viewData["rutaest_act"] = $this->ruta["rutaest"] === "ACT" ? "selected" : "";
        $this->viewData["rutaest_ina"] = $this->ruta["rutaest"] === "INA" ? "selected" : "";
        $this->viewData["rutaorigen_error"] = Html::esc($this->ruta["rutaorigen_error"] ?? "");
        $this->viewData["rutadestino_error"] = Html::esc($this->ruta["rutadestino_error"] ?? "");
        $this->viewData["rutaest_error"] = Html::esc($this->ruta["rutaest_error"] ?? "");
        $this->viewData["readonly"] = $this->readonly;
        $this->viewData["disabled"] = $this->disabled;
        $this->viewData["showGuardar"] = $this->showGuardar;
        $this->viewData["btnTexto"] = $this->mode === "DEL" ? "Desactivar" : "Guardar";
        $this->viewData["xsftoken"] = Security::csrfToken();
        $this->viewData["error"] = Html::esc($this->error);
        $this->viewData["hasError"] = !empty($this->error);
        $this->viewData["action"] =
            "index.php?page=Rutas_RutasForm&mode=" . $this->mode;

        if ($this->mode !== "INS") {
            $this->viewData["action"] .= "&rutacod=" . intval($this->ruta["rutacod"]);
        }
    }
}
