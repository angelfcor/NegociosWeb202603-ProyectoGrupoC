<?php

namespace Dao\Servicios;

use Dao\Table;

const SERVICIOS_SELECT_COLUMNS = "srvcod, srvnom, srvdsc, srvest,
    case when srvest = 'ACT' then 'Activo'
         when srvest = 'INA' then 'Inactivo'
         else 'Sin Asignar' end as srvestDsc";
const SERVICIOS_SELECT_ALL = "SELECT " . SERVICIOS_SELECT_COLUMNS . " FROM servicios";
const SERVICIOS_SELECT_BY_ID = "SELECT " . SERVICIOS_SELECT_COLUMNS . " FROM servicios WHERE srvcod = :srvcod;";
const SERVICIOS_INSERT = "INSERT INTO servicios (srvnom, srvdsc, srvest) VALUES (:srvnom, :srvdsc, :srvest);";
const SERVICIOS_UPDATE = "UPDATE servicios SET srvnom = :srvnom, srvdsc = :srvdsc, srvest = :srvest WHERE srvcod = :srvcod;";
const SERVICIOS_DELETE = "UPDATE servicios SET srvest = 'INA' WHERE srvcod = :srvcod;";

class Servicios extends Table
{
    private function __construct()
    {
        throw new \Exception('Not implemented');
    }
    private function __clone()
    {
        throw new \Exception('Not implemented');
    }

    public static function getAll(): array
    {
        return self::obtenerRegistros(SERVICIOS_SELECT_ALL);
    }

    public static function getAllPaginated(
        string $partialName = "",
        string $status = "",
        string $orderBy = "",
        bool $orderDescending = false,
        int $page = 0,
        int $itemsPerPage = 10
    ): array {
        $sqlstr = "SELECT " . SERVICIOS_SELECT_COLUMNS . " FROM servicios";
        $sqlstrCount = "SELECT COUNT(*) as count FROM servicios";
        $conditions = [];
        $params = [];
        if ($partialName != "") {
            $conditions[] = "(srvnom LIKE :partialNombre OR srvdsc LIKE :partialDescripcion)";
            $params["partialNombre"] = "%" . $partialName . "%";
            $params["partialDescripcion"] = "%" . $partialName . "%";
        }
        if (!in_array($status, ["ACT", "INA", ""])) {
            throw new \Exception("Error Processing Request Status has invalid value");
        }
        if ($status != "") {
            $conditions[] = "srvest = :status";
            $params["status"] = $status;
        }
        if (count($conditions) > 0) {
            $sqlstr .= " WHERE " . implode(" AND ", $conditions);
            $sqlstrCount .= " WHERE " . implode(" AND ", $conditions);
        }
        if (!in_array($orderBy, ["srvcod", "srvnom", "srvdsc", ""])) {
            throw new \Exception("Error Processing Request OrderBy has invalid value");
        }
        if ($orderBy != "") {
            $sqlstr .= " ORDER BY " . $orderBy;
            if ($orderDescending) {
                $sqlstr .= " DESC";
            }
        }
        $numeroDeRegistros = self::obtenerUnRegistro($sqlstrCount, $params)["count"];
        $pagesCount = ceil($numeroDeRegistros / $itemsPerPage);
        if ($page > $pagesCount - 1) {
            $page = $pagesCount - 1;
        }
        if ($page < 0) {
            $page = 0;
        }
        $sqlstr .= " LIMIT :desde, :items;";
        $params["desde"] = (int)($page * $itemsPerPage);
        $params["items"] = (int)$itemsPerPage;
        $registros = self::obtenerRegistros($sqlstr, $params);
        return [
            "servicios" => $registros,
            "total" => $numeroDeRegistros,
            "page" => $page,
            "itemsPerPage" => $itemsPerPage
        ];
    }

    public static function getById(int $srvcod)
    {
        return self::obtenerUnRegistro(
            SERVICIOS_SELECT_BY_ID,
            [
                "srvcod" => $srvcod
            ]
        );
    }

    public static function new(
        string $srvnom,
        string $srvdsc,
        string $srvest = "ACT"
    ) {
        return self::executeNonQuery(
            SERVICIOS_INSERT,
            [
                "srvnom" => $srvnom,
                "srvdsc" => $srvdsc,
                "srvest" => $srvest
            ]
        );
    }

    public static function update(
        string $srvnom,
        string $srvdsc,
        string $srvest,
        int $srvcod
    ) {
        return self::executeNonQuery(
            SERVICIOS_UPDATE,
            [
                "srvnom" => $srvnom,
                "srvdsc" => $srvdsc,
                "srvest" => $srvest,
                "srvcod" => $srvcod
            ]
        );
    }

    public static function delete(int $srvcod)
    {
        return self::executeNonQuery(
            SERVICIOS_DELETE,
            [
                "srvcod" => $srvcod
            ]
        );
    }

    public static function existeDuplicado(
        string $srvnom,
        int $srvcod = 0
    ): bool {
        $fila = self::obtenerUnRegistro(
            "SELECT COUNT(*) as count FROM servicios
             WHERE srvnom = :srvnom AND srvcod <> :srvcod;",
            [
                "srvnom" => $srvnom,
                "srvcod" => $srvcod
            ]
        );
        return intval($fila["count"]) > 0;
    }
}
