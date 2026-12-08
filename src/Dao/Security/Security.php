<?php
namespace Dao\Security;

if (version_compare(phpversion(), '7.4.0', '<')) {
        define('PASSWORD_ALGORITHM', 1);  //BCRYPT
} else {
    define('PASSWORD_ALGORITHM', '2y');  //BCRYPT
}
/*
usercod     bigint(10) AI PK
useremail   varchar(80)
username    varchar(80)
userpswd    varchar(128)
userfching  datetime
userpswdest char(3)
userpswdexp datetime
userest     char(3)
useractcod  varchar(128)
userpswdchg varchar(128)
usertipo    char(3)

 */

use Exception;

class Security extends \Dao\Table
{
    static public function getUsuarios($filter = "", $page = -1, $items = 0)
    {
        $sqlstr = "";
        if ($filter == "" && $page == -1 && $items == 0) {
            $sqlstr = "SELECT * FROM usuario;";
        } else {
            if ($page == -1 && $items == 0) {
                $sqlstr = sprintf("SELECT * FROM usuario %s;", $filter);
            } else {
                $offset = ($page - 1) * $items;
                $sqlstr = sprintf(
                    "SELECT * FROM usuario %s limit %d, %d;",
                    $filter,
                    $offset,
                    $items
                );
            }
        }
        return self::obtenerRegistros($sqlstr, array());
    }

    static public function newUsuario($email, $password, $userName = "")
    {
        $email = strtolower(trim((string) $email));
        if (!\Utilities\Validators::IsValidEmail($email)) {
            throw new Exception("Correo no es válido");
        }

        if (!\Utilities\Validators::IsValidPassword($password)) {
            throw new Exception(
                "Contraseña debe ser almenos 8 caracteres, 1 número, 1 mayúscula, 1 símbolo especial"
            );
        }

        $newUser = self::_usuarioStruct();

        $hashedPassword = self::_hashPassword($password);

        unset($newUser["usercod"]);
        unset($newUser["userfching"]);
        unset($newUser["userpswdchg"]);

        $cleanName = trim((string) $userName);
        if ($cleanName === "") {
            $cleanName = explode("@", $email)[0] ?: "Cliente";
        }

        $newUser["useremail"] = $email;
        $newUser["username"] = mb_substr($cleanName, 0, 80);
        $newUser["userpswd"] = $hashedPassword;
        $newUser["userpswdest"] = Estados::ACTIVO;
        $newUser["userpswdexp"] = date('Y-m-d', time() + 7776000);
        $newUser["userest"] = Estados::ACTIVO;
        $newUser["useractcod"] = hash("sha256", $email.time());
        $newUser["usertipo"] = UsuarioTipo::PUBLICO;

        $sqlIns = "INSERT INTO `usuario` (
            `useremail`,
            `username`,
            `userpswd`,
            `userfching`,
            `userpswdest`,
            `userpswdexp`,
            `userest`,
            `useractcod`,
            `userpswdchg`,
            `usertipo`
        ) VALUES (
            :useremail,
            :username,
            :userpswd,
            NOW(),
            :userpswdest,
            :userpswdexp,
            :userest,
            :useractcod,
            NOW(),
            :usertipo
        );";

        $conn = self::getConn();

        try {

            // Iniciar transaccion
            $conn->beginTransaction();

            // Crear usuario
            if (!self::executeNonQuery($sqlIns, $newUser, $conn)) {
                throw new Exception("No se pudo crear el usuario.");
            }

            // Obtener codigo del usuario creado
            $userCod = $conn->lastInsertId();

            if (!$userCod || $userCod === "0") {
                throw new Exception("No se pudo obtener el codigo del usuario.");
            }

            // Asignar automaticamente el rol cliente
            if (!self::assignRolToUser($userCod, "cliente", $conn)) {
                throw new Exception("No se pudo asignar el rol cliente.");
            }

            // Confirmar ambas operaciones
            $conn->commit();

            return true;

        } catch (\Throwable $ex) {

            // Revertir operaciones si ocurre un error
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            throw $ex;
        }
    }

    static public function getUsuarioByEmail($email)
    {
        $sqlstr = "SELECT * from `usuario` where `useremail` = :useremail ;";
        $params = array("useremail"=>$email);

        return self::obtenerUnRegistro($sqlstr, $params);
    }

    static public function getUsuarioById($userCod)
    {
        return self::obtenerUnRegistro(
            "SELECT * FROM usuario WHERE usercod = :usercod LIMIT 1;",
            ["usercod" => (int) $userCod]
        );
    }

    static private function _saltPassword($password)
    {
        return hash_hmac(
            "sha256",
            $password,
            \Utilities\Context::getContextByKey("PWD_HASH")
        );
    }

    static private function _hashPassword($password)
    {
        return password_hash(self::_saltPassword($password), PASSWORD_ALGORITHM);
    }

    static public function verifyPassword($raw_password, $hash_password)
    {
        return password_verify(
            self::_saltPassword($raw_password),
            $hash_password
        );
    }


    static private function _usuarioStruct()
    {
        return array(
            "usercod"      => "",
            "useremail"    => "",
            "username"     => "",
            "userpswd"     => "",
            "userfching"   => "",
            "userpswdest"  => "",
            "userpswdexp"  => "",
            "userest"      => "",
            "useractcod"   => "",
            "userpswdchg"  => "",
            "usertipo"     => "",
        );
    }

    static public function getFeature($fncod)
    {
        $sqlstr = "SELECT * from funciones where fncod=:fncod;";
        $featuresList = self::obtenerRegistros($sqlstr, array("fncod"=>$fncod));
        return count($featuresList) > 0;
    }

    static public function addNewFeature($fncod, $fndsc, $fnest, $fntyp )
    {
        $sqlins = "INSERT INTO `funciones` (`fncod`, `fndsc`, `fnest`, `fntyp`)
            VALUES (:fncod , :fndsc , :fnest , :fntyp );";

        return self::executeNonQuery(
            $sqlins,
            array(
                "fncod" => $fncod,
                "fndsc" => $fndsc,
                "fnest" => $fnest,
                "fntyp" => $fntyp
            )
        );
    }

    static public function getFeatureByUsuario($userCod, $fncod)
    {
        $sqlstr = "SELECT a.fncod
        FROM funciones_roles a
        INNER JOIN roles_usuarios b ON a.rolescod = b.rolescod
        INNER JOIN roles r ON b.rolescod = r.rolescod
        INNER JOIN funciones f ON a.fncod = f.fncod
        INNER JOIN usuario u ON b.usercod = u.usercod
        WHERE a.fnrolest = 'ACT'
          AND b.roleuserest = 'ACT'
          AND r.rolesest = 'ACT'
          AND f.fnest = 'ACT'
          AND u.userest = 'ACT'
          AND (b.roleuserexp IS NULL OR b.roleuserexp > NOW())
          AND (a.fnexp IS NULL OR a.fnexp > NOW())
          AND b.usercod = :usercod
          AND a.fncod = :fncod
        LIMIT 1;";
        $resultados = self::obtenerRegistros(
            $sqlstr,
            array(
                "usercod"=> $userCod,
                "fncod" => $fncod
            )
        );
        return count($resultados) > 0;
    }

    static public function getRol($rolescod)
    {
        $sqlstr = "SELECT * from roles where rolescod=:rolescod;";
        $featuresList = self::obtenerRegistros($sqlstr, array("rolescod" => $rolescod));
        return count($featuresList) > 0;
    }

    static public function addNewRol($rolescod, $rolesdsc, $rolesest)
    {
        $sqlins = "INSERT INTO `roles` (`rolescod`, `rolesdsc`, `rolesest`)
        VALUES (:rolescod, :rolesdsc, :rolesest);";

        return self::executeNonQuery(
            $sqlins,
            array(
                "rolescod" => $rolescod,
                "rolesdsc" => $rolesdsc,
                "rolesest" => $rolesest
            )
        );
    }

    static public function assignRolToUser($userCod, $rolescod, &$conn = null) 
    {
        $sqlIns = "INSERT INTO roles_usuarios (
            usercod,
            rolescod,
            roleuserest,
            roleuserfch,
            roleuserexp
        ) VALUES (
            :usercod,
            :rolescod,
            'ACT',
            NOW(),
            NULL
        );";

        return self::executeNonQuery(
            $sqlIns,
            array(
                "usercod" => $userCod,
                "rolescod" => $rolescod
            ),
            $conn
        );
    }

    static public function isUsuarioInRol($userCod, $rolescod)
    {
        $sqlstr = "SELECT a.rolescod
        FROM roles a
        INNER JOIN roles_usuarios b ON a.rolescod = b.rolescod
        INNER JOIN usuario u ON b.usercod = u.usercod
        WHERE a.rolesest = 'ACT'
          AND b.roleuserest = 'ACT'
          AND u.userest = 'ACT'
          AND (b.roleuserexp IS NULL OR b.roleuserexp > NOW())
          AND b.usercod = :usercod
          AND a.rolescod = :rolescod
        LIMIT 1;";
        $resultados = self::obtenerRegistros(
            $sqlstr,
            array(
                "usercod" => $userCod,
                "rolescod" => $rolescod
            )
        );
        return count($resultados) > 0;
    }

    static public function getRolesByUsuario($userCod)
    {
        $sqlstr = "SELECT a.*
        FROM roles a
        INNER JOIN roles_usuarios b ON a.rolescod = b.rolescod
        INNER JOIN usuario u ON b.usercod = u.usercod
        WHERE a.rolesest = 'ACT'
          AND b.roleuserest = 'ACT'
          AND u.userest = 'ACT'
          AND (b.roleuserexp IS NULL OR b.roleuserexp > NOW())
          AND b.usercod = :usercod;";
        $resultados = self::obtenerRegistros(
            $sqlstr,
            array(
                "usercod" => $userCod
            )
        );
        return $resultados;
    }

    static public function removeRolFromUser($userCod, $rolescod)
    {
        $sqldel = "UPDATE roles_usuarios set roleuserest='INA' 
        where rolescod=:rolescod and usercod=:usercod;";
        return self::executeNonQuery(
            $sqldel,
            array("rolescod"=>$rolescod, "usercod"=>$userCod)
        );
    }

    static public function removeFeatureFromRol($fncod, $rolescod)
    {
        $sqldel = "UPDATE funciones_roles set fnrolest='INA'
        where fncod=:fncod and rolescod=:rolescod;";
        return self::executeNonQuery(
            $sqldel,
            array("fncod" => $fncod, "rolescod" => $rolescod)
        );
    }
    static public function getUnAssignedFeatures($rolescod)
    {
        
    }
    static public function getUnAssignedRoles($userCod)
    {

    }
    private function __construct()
    {
    }
    private function __clone()
    {
    }
}


?>
