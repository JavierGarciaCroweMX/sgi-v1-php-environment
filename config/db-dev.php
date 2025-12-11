<?php
	// Carga la configuración  D3s4rr0ll0Cr0w319
	$config = parse_ini_file('db.ini'); 


	// Conexión con los datos del 'config.ini' 
	$conexion = mysqli_connect($config['host'], $config['username'], $config['password'], $config['dbname']); 
	// $conexion = mysqli_connect("34.170.146.8", "usuarioReportes", "us3rR3p0rt3sSG1Crow3", "sgiCrowePruebas");


	// Si la conexión falla, aparece el error 
	if($conexion === false) { 
		echo 'Error al conectarse a la BD. <br>'.mysqli_connect_error(); 
	} 
	if (!mysqli_set_charset($conexion, "utf8")) {
		echo 'Error al establecer UTF8. <br>'.mysqli_connect_error();
	} 

	//error_reporting(0);
	error_reporting(E_ERROR | E_WARNING | E_PARSE | E_NOTICE);

	//require("./../")
	//$conn = mysqli_connect('localhost',$config['username'],$config['password'],$config['dbname']) or die("Connection failed: " . mysqli_connect_error());	
?>
