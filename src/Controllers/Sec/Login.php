<?php

namespace Controllers\Sec;

use Dao\Cart\Cart as DaoCart;
use Utilities\Cart\CartFns;
use Utilities\Html;

class Login extends \Controllers\PublicController
{
    private $txtEmail = "";
    private $txtPswd = "";
    private $errorEmail = "";
    private $errorPswd = "";
    private $generalError = "";
    private $hasError = false;
    private $xsftoken = "";
    private $redirto = "";

    public function run(): void
    {
        $this->redirto = $this->sanitizeRedirTo(
            $_POST["redirto"] ?? ($_GET["redirto"] ?? "")
        );

        if ($this->isPostBack()) {
            if (!\Utilities\Security::verifyCsrf($_POST["xsftoken"] ?? "")) {
                $this->generalError = "Token de seguridad invalido.";
                $this->hasError = true;
                $this->xsftoken = \Utilities\Security::csrfToken();

                \Views\Renderer::render(
                    "security/login",
                    $this->getViewData()
                );
                return;
            }

            $this->txtEmail = strtolower(trim((string) ($_POST["txtEmail"] ?? "")));
            $this->txtPswd = $_POST["txtPswd"] ?? "";

            if (!\Utilities\Validators::IsValidEmail($this->txtEmail)) {
                $this->errorEmail = "¡Correo no tiene el formato adecuado!";
                $this->hasError = true;
            }

            if (\Utilities\Validators::IsEmpty($this->txtPswd)) {
                $this->errorPswd = "¡Debe ingresar una contraseña!";
                $this->hasError = true;
            }

            if (!$this->hasError) {
                $dbUser = \Dao\Security\Security::getUsuarioByEmail($this->txtEmail);

                if ($dbUser) {
                    if ($dbUser["userest"] != \Dao\Security\Estados::ACTIVO) {
                        $this->generalError = "¡Credenciales son incorrectas!";
                        $this->hasError = true;
                    }

                    if (!\Dao\Security\Security::verifyPassword(
                        $this->txtPswd,
                        $dbUser["userpswd"]
                    )) {
                        $this->generalError = "¡Credenciales son incorrectas!";
                        $this->hasError = true;
                    }

                    if (!$this->hasError) {
                        $anonCartId = CartFns::getAnonCartId(false);

                        \Utilities\Security::login(
                            $dbUser["usercod"],
                            $dbUser["username"],
                            $dbUser["useremail"]
                        );

                        if ($anonCartId !== "") {
                            DaoCart::transferAnonToUser($anonCartId, (int) $dbUser["usercod"]);
                        }

                        \Utilities\Site::redirectTo(
                            $this->redirto !== "" ? $this->redirto : "index.php"
                        );
                        return;
                    }
                } else {
                    $this->generalError = "¡Credenciales son incorrectas!";
                    $this->hasError = true;
                }
            }
        }

        $this->txtPswd = "";
        $this->xsftoken = \Utilities\Security::csrfToken();

        \Views\Renderer::render(
            "security/login",
            $this->getViewData()
        );
    }

    private function sanitizeRedirTo(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === "") {
            return "";
        }
        if (strpos($raw, "http://") === 0 || strpos($raw, "https://") === 0 || strpos($raw, "//") === 0) {
            return "";
        }
        if (preg_match("/[\r\n]/", $raw)) {
            return "";
        }
        return $raw;
    }

    private function getViewData(): array
    {
        return [
            "txtEmail" => Html::esc($this->txtEmail),
            "txtPswd" => "",
            "errorEmail" => Html::esc($this->errorEmail),
            "errorPswd" => Html::esc($this->errorPswd),
            "generalError" => Html::esc($this->generalError),
            "hasError" => $this->hasError,
            "xsftoken" => $this->xsftoken,
            "redirto" => Html::esc($this->redirto)
        ];
    }
}
