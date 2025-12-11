<?php
    header('Access-Control-Allow-Origin: *');
    header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept");
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
    setlocale(LC_ALL,"es_MX.UTF-8");
    header("Content-Type: application/json");

    // require("./sgi-services/common/helpers/general.php");

    require("../sgi-services/common/helpers/general.php");

    $_environment = validate_origin(isset($_SERVER["HTTP_ORIGIN"]) ? $_SERVER["HTTP_ORIGIN"] : "localhost");

    if(!$_environment[0]) {
        return error_authorization();
    }

    require("../config/$_environment[1]");
    require("../sgi-services/common/helpers/consulta.php");
    

    function getArray($archivo, $rows, $rowId, $colId, $jumpRows) {
        $arr = [];
        $id = 0;
        if (($gestor = fopen($archivo, 'r')) !== false) {
            // Leer los datos línea por línea
            $counter = 0;
            while (($datos = fgetcsv($gestor, 1000, ',')) !== false) {
                // Imprimir cada fila

                if($counter == $rowId) {
                    $id = $datos[$colId];
                }

                if($counter >= $jumpRows) {
                    $aux = [];
                    for ($i = 0; $i <= $rows; $i++) {
                        $aux[$i] = $datos[$i];
                    }
                    
                    $arr[] = $aux;
                }

                $counter++;
            }
            // Cerrar el archivo
            fclose($gestor);
        } else {
            echo 'No se pudo abrir el archivo.';
        }

        return array( "datos" => $arr, "idCapacitacion" => $id );
    }

    function generateSQL($data, $modalidad, $conexion) {
        
        $arr = transformarArreglo($data, $modalidad, $conexion);
        $calificacion = 10;
        $encuesta = 1;
        $sql = "";

        foreach ($arr as $item) {
            $nombre = $item['nombre'];
            $email = $item['email'];
            $folioParticipante = $item['folioParticipante'];
            $folioExpositor = $item['folioExpositor'];
            $tiempo = $item['puntosParticipante'];
            $participacion = $item['puntosExpositor'];
            $tipoAsistencia = $item['tipoAsistencia'];
            $idPersonal = $item['idPersonal'];
            $idCapacitacion = $item['idCapacitacion'];

            if($idPersonal == 0) {
                $folio = $folioParticipante;
                $personal = "(SELECT idPersonal FROM tblPersonal WHERE email = '$email')";
                if($tipoAsistencia == 4) {
                    $folio = $folioParticipante.",".$folioExpositor;
                }
                $consulta = "INSERT INTO tbl_TRN_asistentesCapacitacion (idCapacitacion, idPersonal, calificacion, asistencia, tiempo, encuesta, dpc, tipoAsistencia, folio, participacion, estatus) VALUES($idCapacitacion, $personal, $calificacion, 1, $tiempo, $encuesta, 1, $tipoAsistencia, '$folio', $participacion, 1);";
            } else {
                $folio = $folioParticipante;
                $consulta = "UPDATE tbl_TRN_asistentesCapacitacion SET calificacion = $calificacion, encuesta = $encuesta, folio = '$folio', tiempo = $tiempo, participacion = $participacion, asistencia = 1, dpc = 1 WHERE idCapacitacion = $idCapacitacion AND idPersonal = $idPersonal;";       
                if($tipoAsistencia == 4) {
                    $folio = $folioParticipante.",".$folioExpositor;
                    $consulta = "UPDATE tbl_TRN_asistentesCapacitacion SET calificacion = $calificacion, encuesta = $encuesta, folio = '$folio', tiempo = $tiempo, participacion = $participacion, tipoAsistencia = $tipoAsistencia, asistencia = 1, dpc = 1 WHERE idCapacitacion = $idCapacitacion AND idPersonal = $idPersonal;";
                }
            }

            $sql .= "$consulta \n";
        }
        return $sql;
    }

    function transformarArreglo($data, $modalidad, $conexion) {
        $arregloInicial = $data["datos"];
        $idCapacitacion = (int)$data["idCapacitacion"];
        $resultados = array();
    
        foreach ($arregloInicial as $registro) {
            $nombre = $registro[0];
            $email = $registro[1];
            $folio = $registro[2];
            $puntos = (int)(((float)$registro[3]) * 60);
            $tipo = explode(" ", $registro[4])[0];

            // var_dump($tipo);
            if($email === "genaro.mejia@crowe.mx") {
                $email = "genaro.rodriguez@crowe.mx";
            }
            
            $personal = "(SELECT idPersonal FROM tblPersonal WHERE email = '$email')";
            $VERIFICAR = "SELECT * FROM tbl_TRN_asistentesCapacitacion WHERE idPersonal = $personal AND idCapacitacion = $idCapacitacion;";
            $resultado = mysqli_query($conexion, $VERIFICAR);

            if ($row = mysqli_fetch_array($resultado)) {
                $idPersonal = (int)$row['idPersonal'];
            } else {
                $idPersonal = 0;
            }

    
            // Verificar si el email ya existe en $resultados
            if (isset($resultados[$email])) {
                // El email ya existe, actualizar el registro correspondiente
                if ($tipo == 'Participante') {
                    $resultados[$email]['folioParticipante'] = $folio;
                    $resultados[$email]['puntosParticipante'] = $puntos;
                } else {
                    $resultados[$email]['folioExpositor'] = $folio;
                    $resultados[$email]['puntosExpositor'] = $puntos;
                }
            } else {

                // var_dump($folio, $tipo);
                // El email no existe, agregar un nuevo registro
                $resultados[$email] = array(
                    'nombre' => $nombre,
                    'email' => $email,
                    'folioParticipante' => ($tipo == 'Participante') ? $folio : '',
                    'folioExpositor' => ($tipo == 'Expositor') ? $folio : '',
                    'puntosParticipante' => ($tipo == 'Participante') ? $puntos : 0,
                    'puntosExpositor' => ($tipo == 'Expositor') ? $puntos : 0,
                    'tipoAsistencia' => ($tipo == 'Expositor' ? 4 : $modalidad),
                    'idPersonal' => ($idPersonal),
                    'idCapacitacion' => ($idCapacitacion),
                );
            }
        }
    
        return array_values($resultados);
    }

    $archivos = [
        array( "url" => "./archivos/Folios CCPM 2023 - C1.csv",  "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C2.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C3.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C4.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C5.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C6.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C7.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C8.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C9.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C10.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C11.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C12.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C13.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C14 Presencial.csv", "tipo" => 1),
        array( "url" => "./archivos/Folios CCPM 2023 - C15.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C16.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C17.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C18.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C19.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C20.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C21 Presencial.csv", "tipo" => 1),
        array( "url" => "./archivos/Folios CCPM 2023 - C22.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C23.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C24.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C25.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C26.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C27.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C28 Presencial.csv", "tipo" => 1),
        array( "url" => "./archivos/Folios CCPM 2023 - C29.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C30 Presencial.csv", "tipo" => 1),
        array( "url" => "./archivos/Folios CCPM 2023 - C31.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C32.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C33 Presencial.csv", "tipo" => 1),
        array( "url" => "./archivos/Folios CCPM 2023 - C34.csv", "tipo" => 2),
        array( "url" => "./archivos/Folios CCPM 2023 - C35.csv", "tipo" => 2),
    ];
    $sql = "";
    for($i = 0; $i < count($archivos); $i++) {
        $arr = getArray($archivos[$i]["url"], 4, 1, 3, 4);
        $sql .= generateSQL($arr, $archivos[$i]["tipo"], $conexion)."\n\n\n";
    }

    echo json_encode($sql);