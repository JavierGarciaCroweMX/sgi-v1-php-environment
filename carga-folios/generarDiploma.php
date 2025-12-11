<?php

    header('Access-Control-Allow-Origin: *');
    header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept");
    header('Access-Control-Allow-Methods: POST');

    require("../config/db-consultas.php");
    require("../sgi-services/common/helpers/consulta.php");
    require("../sgi-services/common/helpers/general.php");

    $idPersonal = $_GET["idPersonal"];
    $idCapacitacion = $_GET["idCapacitacion"];
    $esExpositor = false;

    $sql = "SELECT * FROM tbl_TRN_capacitacion WHERE idCapacitacion = ?";
    $res = execQuery($sql, $conexion, [$idCapacitacion]);
    
    if($res[1] != 200) { throw new Exception("No se obtuvo la información de la capacitación"); }

    $capacitacion = $res[0][0];

    $encuesta = $capacitacion["requiereEncuesta"];
    $requiereEvaluacion = $capacitacion["requiereEvaluaciones"];
    $tiempo = $capacitacion["tiempo"];
    $calificacion = $requiereEvaluacion ? 10 : 0;

    $arr = isExponent($conexion, $idPersonal, $idCapacitacion);
    $participacion = $arr[0];
    $esExpositor = $participacion > 0;

    // if($esExpositor) {
    //     // YA VEREMOS
    //     echo "Es expositor";
    //     return;
    // }

    $sql = "SELECT * FROM tbl_TRN_asistentesCapacitacion WHERE idCapacitacion = ? AND idPersonal = ?";
    $res = execQuery($sql, $conexion, [$idCapacitacion, $idPersonal]);
    
    if($res[1] != 200) { throw new Exception("No se obtuvo la información de la invitación"); }

    if(!isset($res[0][0])) {
        // CREAR REGISTRO

        echo "<h3>";

        if($esExpositor) {
            $tiempoFinal = $tiempo - $participacion;
            $participacionFinal = $participacion * 2;
            echo "INSERT INTO tbl_TRN_asistentesCapacitacion VALUES($idCapacitacion, $idPersonal, 10, 1, $tiempoFinal, $encuesta, 1, 4, '$folio', 1, $participacionFinal)";
        } else {
            $tipoAsistencia = $capacitacion["modalidad"] == 2 || 3 ? 2 : 1;
            $folio = generarFolio("", $capacitacion, $participacion, $conexion);
            echo "INSERT INTO tbl_TRN_asistentesCapacitacion VALUES($idCapacitacion, $idPersonal, 10, 1, $tiempo, $encuesta, 1, $tipoAsistencia, '$folio', 1, 0)";
        }

        echo "</h3>";
        echo "<br><br><br><br><br> <h1> RECUERDA QUE DEBES EJECUTAR ESTA CONSULTA ANTES DE HACER UNA SIGUIENTE, DE LO CONTRARIO EL FOLIO SE VA A REPETIR </h1>";
        return;
    }

    $asistente = $res[0][0];

    
    $folio = generarFolio($asistente["folio"], $capacitacion, $participacion, $conexion);

    echo "<h3>";
    if($esExpositor) {
        $tiempoFinal = $tiempo - $participacion;
        $participacionFinal = $participacion * 2;
        echo "UPDATE tbl_TRN_asistentesCapacitacion SET estatus = 1, dpc = 1, asistencia = 1, tiempo = $tiempoFinal, participacion = $participacionFinal, calificacion = $calificacion, encuesta = $encuesta, folio = '$folio' WHERE idPersonal = $idPersonal AND idCapacitacion = $idCapacitacion;";
    } else {
        echo "UPDATE tbl_TRN_asistentesCapacitacion SET estatus = 1, dpc = 1, asistencia = 1, tiempo = $tiempo, calificacion = $calificacion, encuesta = $encuesta, folio = '$folio' WHERE idPersonal = $idPersonal AND idCapacitacion = $idCapacitacion;";        
    }
    echo "</h3>";
    echo "<br><br><br><br><br> <h1> RECUERDA QUE DEBES EJECUTAR ESTA CONSULTA ANTES DE HACER UNA SIGUIENTE, DE LO CONTRARIO EL FOLIO SE VA A REPETIR </h1>";
    
function generarFolio($folio, $capacitacion, $participacion, $conexion) {
    // $folio = $asistente["folio"];
    $esExpositor = $participacion > 0;
    
    $arr = getCurrentInvoice($conexion, $capacitacion["fechaInicio"], $capacitacion['idCapacitacion']);
    $folioActual = $arr["invoice"] + 1;
    $codigo = $arr["code"];

    if($esExpositor) {
        return setFolioExpositor($folio, $folioActual, $codigo);
    } else {
        return $folio == "" || strlen($folio) <= 5 ? setInvoice($folioActual, $codigo) : $folio;
    }
}

function setFolioExpositor($folio, $folioActual, $codigo) {
    $arr = explode(",", $folio);

    if($folio == "") {
        return setInvoice($folioActual, $codigo).",".setInvoice($folioActual + 1, $codigo);
    }

    if(count($arr) <= 0) {
        return setInvoice($folioActual, $codigo).",".setInvoice($folioActual + 1, $codigo);
    }

    if(count($arr) == 1) {
        return $arr[0].",".setInvoice($folioActual, $codigo);
    }

    $folioParticipante = $arr[0];
    $folioExpositor = $arr[1];

    if($folioParticipante == "" || strlen($folioParticipante) <= 5) {
        return setInvoice($folioActual + 1, $codigo). ",$arr[1]";
    } 
    
    if ($folioExpositor == "" || strlen($folioExpositor) <= 5) {
        return "$arr[0],".setInvoice($folioActual + 1, $codigo);
    } 
    
    
    return $folio;
}