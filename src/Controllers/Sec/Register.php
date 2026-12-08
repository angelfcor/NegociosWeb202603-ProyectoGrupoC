<?php

namespace Controllers\Sec;

use Controllers\PublicController;
use Utilities\Validators;
use Utilities\Security;
use Utilities\Site;
use Views\Renderer;

class Register extends PublicController
{
    private $txtName = "";
    private $txtEmail = "";
    private $txtPswd = "";
    private $errorName = "";
    private $errorEmail = "";
    private $errorPswd = "";
    private $hasErrors = false;
    private $xsftoken = "";

    public function run(): void
    {
        if ($this->isPostBack()) {

            // Validar token CSRF
            if (!Security::verifyCsrf($_POST["xsftoken"] ?? "")) {

                $this->errorEmail = "Token de seguridad invalido.";
                $this->hasErrors = true;
                $this->xsftoken = Security::csrfToken();

                Renderer::render(
                    "security/sigin",
                    $this->getViewData()
                );

                return;
            }

            $this->txtName = trim((string) ($_POST["txtName"] ?? ""));
            $this->txtEmail = strtolower(trim((string) ($_POST["txtEmail"] ?? "")));
            $this->txtPswd = $_POST["txtPswd"] ?? "";

            if (mb_strlen($this->txtName) > 80) {
                $this->errorName = "El nombre no puede superar 80 caracteres";
                $this->hasErrors = true;
            }

            if (!Validators::IsValidEmail($this->txtEmail)) {

                $this->errorEmail = "El correo no tiene el formato adecuado";
                $this->hasErrors = true;
            }

            if (!Validators::IsValidPassword($this->txtPswd)) {

                $this->errorPswd = "La contraseña debe tener al menos 8 caracteres, una mayuscula, un numero y un caracter especial.";
                $this->hasErrors = true;
            }

            if (!$this->hasErrors) {

                try {
                    if (\Dao\Security\Security::getUsuarioByEmail($this->txtEmail)) {
                        $this->errorEmail = "Este correo ya se encuentra registrado.";
                        $this->hasErrors = true;
                    } elseif (\Dao\Security\Security::newUsuario(
                        $this->txtEmail,
                        $this->txtPswd,
                        $this->txtName
                    )) {
                        $registeredUser = \Dao\Security\Security::getUsuarioByEmail($this->txtEmail);
                        \Dao\Security\Bitacora::log(
                            "Sec_Register",
                            "Registro de cliente",
                            "Cuenta creada con rol cliente",
                            "SEC",
                            $registeredUser ? (int) $registeredUser["usercod"] : null
                        );
                        Site::redirectToWithMsg(
                            "index.php?page=Sec_Login",
                            "¡Usuario Registrado Satisfactoriamente!"
                        );

                        return;
                    } else {
                        $this->errorEmail = "No se pudo registrar el usuario.";
                        $this->hasErrors = true;
                    }

                } catch (\Throwable $ex) {

                    error_log($ex->getMessage());

                    $this->errorEmail = "No se pudo registrar el usuario.";
                    $this->hasErrors = true;
                }
            }
        }

        $this->txtPswd = "";
        $this->xsftoken = Security::csrfToken();

        Renderer::render(
            "security/sigin",
            $this->getViewData()
        );
    }

    private function getViewData(): array
    {
        return [
            "txtName" => \Utilities\Html::esc($this->txtName),
            "txtEmail" => \Utilities\Html::esc($this->txtEmail),
            "txtPswd" => "",
            "errorName" => \Utilities\Html::esc($this->errorName),
            "errorEmail" => \Utilities\Html::esc($this->errorEmail),
            "errorPswd" => \Utilities\Html::esc($this->errorPswd),
            "hasErrors" => $this->hasErrors,
            "xsftoken" => $this->xsftoken
        ];
    }
}