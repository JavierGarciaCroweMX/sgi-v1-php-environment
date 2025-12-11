<?php
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");

    setlocale(LC_ALL,"es_MX.UTF-8");
    setlocale(LC_ALL,"es_ES");


    require("../common/helpers/general.php");
    
    $_environment = validate_origin("localhost");

    if(!$_environment[0]) {
        return error_authorization();
    }

    require("../../config/$_environment[1]");
    require("../common/helpers/consulta.php");
    require("../lib/qrcode/qrlib.php");
    require("./fpdf.php");
    
    // $diploma = json_decode($_POST["diploma"], true);
    $diploma = ["idCapacitacion" => 14, "idPersonal" => 2, "folio" => "2572839"];
    
    $idCapacitacion = $diploma["idCapacitacion"];
    $idPersonal = $diploma["idPersonal"];
    $folio = $diploma["folio"];
    $flagConstancia = false;

    $sql = "SELECT CONCAT(c.titulo, ' ', b.nombrePersonal, ' ', b.apellidoP, ' ', b.apellidoM) AS personal, b.sexo FROM tblPersonal b LEFT JOIN catCarrerasTitulos c ON (b.Carrera = c.idCarrera) WHERE b.idPersonal = ?";


    $data = execQuery($sql, $conexion, [$idPersonal]);
    $json_data[0] = $data[0];
    $data = $json_data[0][0];

    $personal = $data["personal"]; // NOMBRE DEL PERSONAL
    $sexo = $data["sexo"] == 1 ? "Mujer" : "Hombre";

    $sql = "SELECT a.nombre AS titulo, ROUND(a.tiempo/60, 2) AS duracion, ROUND(a.tiempo/60, 2) AS puntosDPC, b.nombreModalidad AS modalidad, a.modalidad AS tipoAsistenciaCapacitacion, a.tipo, a.dcp AS dpc,
                YEAR(a.fechaRegistro) AS fecha, a.fechaInicio, a.fechaFin,
                c.idPersonal, CONCAT (e.titulo, ' ', d.nombrePersonal, ' ', d.apellidoP, ' ', d.apellidoM) AS responsable
                FROM tbl_TRN_capacitacion a 
                LEFT JOIN cat_TRN_modalidadCapacitacion b ON (a.modalidad = b.idModalidad)
                LEFT JOIN cat_TRN_responsableCapacitacion c ON (a.responsable = c.idPersonal)
                LEFT JOIN tblPersonal d ON (c.idPersonal = d.idPersonal)
                LEFT JOIN catCarrerasTitulos e ON (d.Carrera = e.idCarrera)
            WHERE a.idCapacitacion = ?";
    
    $data = execQuery($sql, $conexion, [$idCapacitacion]);
    $json_data[0] = $data[0];
    $data = $json_data[0][0];
    
    $titulo = $data["titulo"]; // NOMBRE DE LA CAPACITACIÓN
    $duracion = $data["duracion"];
    $modalidad = $data["modalidad"];
    // $tipo = $diploma["tipo"];
    $tipoAsistenciaCapacitacion = $data["tipoAsistenciaCapacitacion"];
    
    $fecha = $data["fecha"];
    $nombreResponsable = $data["responsable"];
    $fechaInicio = $data["fechaInicio"];
    $fechaFin = $data["fechaFin"];
    
    $salon = "";
    $calle = "";
    $ciudad = "";
    $codigoPostal = "";
    $estado = "";
    $noExt = "";
    
    if($tipoAsistenciaCapacitacion == 3 || $tipoAsistenciaCapacitacion == 1) {
        
        $sql = "SELECT * FROM tbl_TRN_ubicacionCapacitacion WHERE idCapacitacion = ?";
        $data = execQuery($sql, $conexion, [$idCapacitacion]);
        $json_data[0] = $data[0];
        $data = $json_data[0][0];
        
        $salon = $data["salon"];
        $calle = $data["calle"];
        $ciudad = $data["ciudad"];
        $codigoPostal = $data["codigoPostal"];
        $estado = $data["estado"];
        $noExt = $data["noExt"];
        
    }
    
    $sql = "SELECT ROUND(tiempo/60, 2) AS puntosDPC, dpc, tipoAsistencia, IF(participacion > 0, 1, 0) AS esConstancia FROM tbl_TRN_asistentesCapacitacion WHERE idCapacitacion = ? AND idPersonal = ?;";
    $data = execQuery($sql, $conexion, [$idCapacitacion, $idPersonal]);
    $json_data[0] = $data[0];
    $data = $json_data[0][0];
    
    
    $puntosDPC = $data["puntosDPC"];
    $dpc = $data["dpc"];
    $tipoAsistencia = $data["tipoAsistencia"];
    $esConstancia = boolval($data["esConstancia"]) && $flagConstancia;

    $tema = ""; // SI ES CONSTANCIA Y SOLO EXPUSO UN TEMA TRAER ESTO
    $text = ""; // TODOS LOS TEMAS YA SEAN EXPUESTOS O DEL PROGRAMA
    $noTemas = 0;

    if($esConstancia) {

        $sql = "SELECT CONCAT(tema, ' (', ROUND(duracion/60, 2), ');') AS temas, COUNT(tema) AS numTemas FROM tbl_TRN_programaEvento a LEFT JOIN tbl_TRN_expositor b ON (a.idCapacitacion = b.idTema) WHERE a.idCapacitacion = ? AND b.idPersonal = ?";
        $data = execQuery($sql, $conexion, [$idCapacitacion, $idPersonal]);
        $json_data[0] = $data[0];
        $data = $json_data[0][0];
        $text = $data["temas"];
        $tema = $data["temas"];
        $noTemas = $data["numTemas"];
        

    } else {

        $sql = "SELECT GROUP_CONCAT(CONCAT(tema, ' (', ROUND(duracion/60, 2), ') ') SEPARATOR ', ') AS temas FROM tbl_TRN_programaEvento a WHERE a.idCapacitacion = ?";
        $data = execQuery($sql, $conexion, [$idCapacitacion]);
        $json_data[0] = $data[0];
        $data = $json_data[0][0];
        $text = $data["temas"];
    }
    
    
    // $temas = $diploma["temas"];
    // $text = trim($diploma["text"]); // TEXTO TEMAS COMPLETOS

    
    $today = getStrDate(time());


    $textoDuracion = generateTextDate($fechaInicio, $fechaFin);
    
    // $textoDuracion = $diploma["textoDuracion"];



    
    $sql = "SELECT CONCAT(c.titulo, ' ', b.nombrePersonal, ' ', b.apellidoP, ' ', b.apellidoM) AS directorGeneral, a.firmaDG as firma, a.fondo, a.textoDPCTruePresencial as textoPresencial, a.textoDPCTrueVirtual as textoVirtual, a.ml
                    FROM tbl_TRN_diplomaConfiguracion a 
                    LEFT JOIN tblPersonal b ON (a.idDirector = b.idPersonal) 
                    LEFT JOIN catCarrerasTitulos c ON (b.Carrera = c.idCarrera) WHERE ? BETWEEN a.fechaInicio AND a.fechaFin";


    $data = execQuery($sql, $conexion, [$fecha]);
    $json_data[0] = $data[0];
    
    $firmaDG = $json_data[0][0]['firma'];
    $directorGeneral = $json_data[0][0]['directorGeneral'];
    $fondo = $json_data[0][0]['fondo'];
    $textoPresencial = $json_data[0][0]['textoPresencial'];
    $textoVirtual = $json_data[0][0]['textoVirtual'];

    $sql = "SELECT b.urlImage AS firma, b.descripcion FROM tbl_TRN_capacitacion a LEFT JOIN cat_TRN_responsableCapacitacion b ON (a.responsable = b.idPersonal) WHERE a.idCapacitacion = ?;";
    $data = execQuery($sql, $conexion, [$idCapacitacion]);
    $json_data[0] = $data[0];

    $firmaResponsable = $json_data[0][0]['firma'];
    $descripcion = $json_data[0][0]['descripcion'];

    $sql = "SELECT tieneCertificado, certificado from tblPersonal WHERE idPersonal = ?";
    $data = execQuery($sql, $conexion, [$idPersonal]);
    $json_data[0] = $data[0];

    $tieneCertificado = $json_data[0][0]["tieneCertificado"];
    $codigoCertificado = $json_data[0][0]["certificado"];


    $marginLeft = 0;

    // Crear una instancia de FPDF con orientación horizontal y tamaño de página carta
    $pdf = new FPDF_Protection("L", "mm", array(279.4,215.9));
    $pdf->SetProtection(array("print"));
    $pdf->SetFont("Arial");
    $pdf->AddPage();
    $pdf->SetAutoPageBreak(false);
    
    $pdf->Image("$fondo", -1, 0, 281, 216);

    $pdf->SetFont("Arial", "B", 8);
    $pdf->SetTextColor(0, 0, 0);

    $pdf->SetXY(144, 10);
    $pdf->Cell(0, 0, utf8_decode($dpc == 0 ? "" : $modalidad == "Presencial" ? $textoPresencial : $textoVirtual));

    $length = strlen($folio);

    if($length <= 9) {
        $pdf->SetFont("Arial", "B", 9);
        $pdf->SetXY(244, 18.5);
        $pdf->Cell(0, 10, utf8_decode($dpc == "1" ? $folio : ""), 0, 1);
    } else if($length > 9 && $length <= 14) {
        $pdf->SetFont("Arial", "B", 9);
        $pdf->SetXY(241, 18.5);
        $pdf->Cell(0, 10, utf8_decode($dpc == "1" ? $folio : ""), 0, 1);
    } else if ($length > 13) {
        $pdf->SetFont("Arial", "B", 9);
        $pdf->SetXY(238, 18.5);
        $pdf->Cell(0, 10, utf8_decode($dpc == "1" ? $folio : ""), 0, 1);
    }

    


    $space = 15;

    // I N I C I O     D E L     T E X T O
    $pdf->SetFont("Arial", "B", 16);
    $pdf->SetY($space);
    $pdf->Cell(0, 20, utf8_decode("Gossler, S.C."), 0, 1, "C");
    $space += 15;

    $pdf->SetY($space);
    $pdf->SetFont("Arial", "", 14);
    $pdf->Cell(0, 10, utf8_decode("otorga la presente"), 0, 1, "C");
    $space += 5;

    $pdf->SetY($space);
    $pdf->SetFont("Arial", "B", 26);
    $pdf->Cell(0, 26, utf8_decode( $esConstancia ? "C O N S T A N C I A" : "D I P L O M A"), 0, 1, "C");
    $space += 20;

    $pdf->SetY($space);
    $pdf->SetFont("Arial", "", 10.5);
    $pdf->Cell(0, 5, utf8_decode($sexo == "Mujer" ? "a la" : "al"), 0, 1, "C");
    $space += 1;

    $pdf->SetY($space);
    $pdf->SetFont("Arial", "B", 22);
    $pdf->Cell(0, 22, utf8_decode($personal), 0, 1, "C");
    $space += 23;

    // $space += 5;
    

    $textConstancia = "Por su participación en: $titulo";

    if($esConstancia) {

        $textConstancia = "Por su participación en $titulo como expositor con el tema:";
        if($noTemas > 1) {
            $textConstancia = "Por su participación en $titulo como expositor en los temas:";
        }
        
    }

    $pdf->SetX(65);
    $pdf->SetFont("Arial", "", 14);

    $pdf->MultiCell(150, 6, utf8_decode($textConstancia), 0, "C");
    $space += 10;

    if ($esConstancia && $noTemas > 1) {
        $inicia = 65;
        $limite = 150;

        $pdf->SetX($inicia);
        $pdf->SetFont("Arial", "", 8);

        // $pdf->MultiCell($limite, 4, utf8_decode("\n "), 0, "C");
        $pdf->SetFont("Arial", "B", 12);
        $pdf->MultiCell($limite, 7, utf8_decode("\n\"$text\"\n\n"), 0, "C");
        // $pdf->MultiCell($limite, 4, utf8_decode("\n "), 0, "C");

    } else if($esConstancia) {
        $inicia = 65;
        $limite = 150;

        $pdf->SetX($inicia);
        $pdf->SetFont("Arial", "", 8);

        // $pdf->MultiCell($limite, 4, utf8_decode("\n "), 0, "C");
        $pdf->SetFont("Arial", "B", 20);
        $pdf->MultiCell($limite, 7, utf8_decode("\n\"$tema\"\n\n"), 0, "C");
        // $pdf->MultiCell($limite, 4, utf8_decode("\n "), 0, "C");
    } else {
        // $pdf->MultiCell($limite, 1, utf8_decode("\n "), 0, "C");
        $inicia = 38;
        $limite = 200;

        $pdf->SetX($inicia);
        $pdf->SetFont("Arial", "", 8);
        $pdf->MultiCell($limite, 3, utf8_decode("\n".$text."\n\n"), 0, "C");
        // $pdf->MultiCell($limite, 1, utf8_decode("\n "), 0, "C");
    }

    $space += 17;

    
    
    $pdf->SetX(65);
    $pdf->SetFont("Arial", "", 10);

    $horas = $duracion;
    $txtParticipacion = $esConstancia ? "participacion" : "duración";
    $horasTxt = (float)$horas == (float)1 ? "hora" : "horas";

    $textFinal = "";
    
    if ($tipoAsistenciaCapacitacion == 2 && $tipoAsistencia == 4) {
        $textFinal = "que fue impartido en modalidad virtual $textoDuracion y tuvo una duración de $horas $horasTxt.";
    } else if ($tipoAsistenciaCapacitacion == 2 && $tipoAsistencia == 2) {
        $textFinal = "que fue impartido en modalidad virtual $textoDuracion y tuvo una duración de $horas $horasTxt.";
    } else {
        $textFinal = "que fue impartido en el $salon, ubicado en $calle $noExt, $ciudad, $estado, C.P. $codigoPostal, $textoDuracion y tuvo una $txtParticipacion de $horas $horasTxt.";
    }

    $pdf->MultiCell(150, 4, utf8_decode($textFinal), 0, "C");

    $textFinal = "";

    if($tieneCertificado == 1) {
        $pdf->SetX(55);
        $pdf->SetFont("Arial", "B", 10);
        $textFinal = "\nNúmero de registro de socio en el Colegio de Contadores Públicos de México, A.C. $codigoCertificado";
        $pdf->MultiCell(170, 4, utf8_decode($textFinal), 0, "C");
    }

    
    $pdf->SetX(65);
    $pdf->SetFont("Arial", "", 10);

    if($dpc == "1") {
        $textFinal = "\n Con base en la Tabla de Puntuación vigente del IMCP y en el Reglamento de Capacitadoras ante el Colegio de Contadores Públicos de México, A.C., le otorga $puntosDPC puntos con valor para el programa de Educación Profesional Continua.";
    }
    
    $textFinal .= $modalidad == "Presencial" ? "\n \n \n $estado a $today" : "\n \n \n$today";
    
    $pdf->MultiCell(150, 4, utf8_decode($textFinal), 0, "C");
    

    $space = 190;
    $spaceEnd = $space;

    $marginLeft-=10;

    $pdf->Image("$firmaDG", $marginLeft + 84, $space - 16, 43, 25);

    $pdf->SetXY($marginLeft + 78, $space); $space += 4;
    $pdf->SetFont("Arial", "B", 9);
    $pdf->Cell(0, 10, utf8_decode("$directorGeneral"), 0, 1);
    $pdf->SetFont("Arial", "", 9);
    $pdf->SetXY($marginLeft + 90, $space);
    $pdf->Cell(0, 10, utf8_decode("Director General"), 0, 1);

    $pdf->Image("$firmaResponsable", $marginLeft + 178, $spaceEnd - 16, 43, 25);

    // $pdf->SetXY($marginLeft + 172, $spaceEnd); $spaceEnd += 8;
    // $pdf->SetFont("Arial", "B", 9);
    // $pdf->Cell(0, 10, utf8_decode("$nombreResponsable"), 0, 1);

    $pdf->SetFont("Arial", "B", 9);
    $pdf->SetXY($marginLeft + 164, $spaceEnd + 4); $spaceEnd += 8;
    $pdf->MultiCell(70, 3, utf8_decode($nombreResponsable), 0, "C");
    
    $pdf->SetFont("Arial", "", 9);
    $pdf->SetXY($marginLeft + 174, $spaceEnd); $spaceEnd += 3;
    $pdf->MultiCell(50, 3, utf8_decode($descripcion), 0, "C");

    $datos = [
        "idPersonal" => (int)$idPersonal,
        "idCapacitacion" => (int)$idCapacitacion,
        "folio" => $folio
    ];

    $token = base64url_encode($datos);
    $token = urlencode($token);
    
    //Declaramos una carpeta temporal para guardar la imágenes generadas
	$dir = '.temp/';
	
	//Si no existe la carpeta la creamos
	if (!file_exists($dir))
        mkdir($dir);

    $filename = $dir.'test.png';
 
    //Parámetros de Configuración

    $url = $_environment[3]["site_url"];
    $tamaño = 10; //Tamaño de Pixel
	$level = 'L'; //Precisión Baja
	$framSize = 3; //Tamaño en blanco
    $contenido = "$url/diploma/verify?token=$token";
	
        //Enviamos los parámetros a la Función para generar código QR 
	QRcode::png($contenido, $filename, $level, $tamaño, $framSize);

    // Insertar el código QR en el PDF
    $pdf->Image($filename, 125, 175, 30, 30);
    
    ob_start();
    $pdf->Output();
    $pdfContent = ob_get_clean();

    // Establecer las cabeceras para indicar que se trata de un PDF
    header("Content-Type: application/pdf");
    header("Content-Disposition: inline; filename='mi_pdf.pdf'");

    $fechaActual = date('Ymd');

    $pdfFileName = "diploma_$fecha_actual.pdf";
    $pdf->Output($pdfFileName, 'F');

    // Devolver el PDF como un BLOB
    echo $pdfContent;



    function generateTextDate($fecha1, $fecha2) {
        $inicio_timestamp = strtotime($fecha1);
        $fin_timestamp = strtotime($fecha2);

        // Verificar si las fechas son del mismo día
        if (date("Y-m-d", $inicio_timestamp) == date("Y-m-d", $fin_timestamp)) {
            // Mismo día
            $mensaje = "el " . getStrDate($inicio_timestamp) . " de las " . date("H:i", $inicio_timestamp) . " a las " . date("H:i", $fin_timestamp);
        } else {
            // Días diferentes
            $mensaje = "del " . getStrDate($inicio_timestamp) . " a las " . date("H:i", $inicio_timestamp) . " al " . getStrDate($fin_timestamp) . " a las " . date("H:i", $fin_timestamp) ;
        }


        return $mensaje;
    }

    function getStrDate($date) {
        $meses = array("Enero","Febrero","Marzo","Abril","Mayo","Junio","Julio","Agosto","Septiembre","Octubre","Noviembre","Diciembre");
        $formato1 = "j \\d\\e";
        $formato2 = "\\d\\e Y";


        return date($formato1, $date) . " " . $meses[date('n', $date) - 1] . " " . date($formato2, $date);
    }