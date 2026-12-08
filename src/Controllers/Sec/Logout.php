<?php

namespace Controllers\Sec;

class Logout extends \Controllers\PublicController
{
    public function run(): void
    {
        if (!$this->isPostBack()) {
            \Utilities\Site::redirectTo("index.php");
            return;
        }

        if (!\Utilities\Security::verifyCsrf($_POST["xsftoken"] ?? "")) {
            http_response_code(403);
            \Views\Renderer::render("noauth", [
                "mensaje" => "La solicitud de cierre de sesion no es valida."
            ]);
            return;
        }

        $userId = (int) \Utilities\Security::getUserId();
        \Dao\Security\Bitacora::log(
            "Sec_Logout",
            "Cierre de sesion",
            "Cierre voluntario de sesion",
            "SEC",
            $userId > 0 ? $userId : null
        );
        \Utilities\Security::logout();
        \Utilities\Site::redirectTo("index.php");
    }
}
