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

        \Utilities\Security::logout();
        \Utilities\Site::redirectTo("index.php");
    }
}
