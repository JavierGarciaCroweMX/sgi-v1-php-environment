DROP TABLE IF EXISTS tbl_TRN_diplomaConfiguracion;
CREATE TABLE `tbl_TRN_diplomaConfiguracion` (
  `idRegistro` int NOT NULL AUTO_INCREMENT,
  `fechaInicio` int NOT NULL,
  `fechaFin` int NOT NULL,
  `ml` int NOT NULL,
  `fs` int NOT NULL,
  `fondo` varchar(255) COLLATE utf8mb3_spanish2_ci NOT NULL,
  `textoDPCTruePresencial` varchar(255) COLLATE utf8mb3_spanish2_ci NOT NULL,
  `textoDPCTrueVirtual` varchar(255) COLLATE utf8mb3_spanish2_ci NOT NULL,
  `textoDPCFalse` varchar(255) COLLATE utf8mb3_spanish2_ci NOT NULL,
  `marginFirma1` varchar(255) COLLATE utf8mb3_spanish2_ci NOT NULL,
  `marginFirma2` varchar(255) COLLATE utf8mb3_spanish2_ci NOT NULL,
  `idDirector` int NOT NULL,
  `firmaDG` varchar(255) NOT NULL,
  FOREIGN KEY (idDirector) REFERENCES tblPersonal(idPersonal),
  PRIMARY KEY (`idRegistro`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_spanish2_ci;

INSERT INTO tbl_TRN_diplomaConfiguracion (idRegistro, fechaInicio, fechaFin, ml, fs, fondo, textoDPCTruePresencial, textoDPCTrueVirtual, textoDPCFalse, marginFirma1, marginFirma2, idDirector, firmaDG)
VALUES ('1', '2023', '2024', '0', '2', 'http://localhost/erpcrowe/assets/bg.jpg', 'Clave de registro CCPM-MP1019-0122 ante el Colegio de Contadores Públicos de México, A.C.', 
'Clave de registro CCPM-ME1019-0122 ante el Colegio de Contadores Públicos de México, A.C.', '\n', '[150, 0, 0, 0]', '[300, 0, 0, 0]', '1', 'http://localhost/erpcrowe/firmas/firma_dg_pablo_mendoza.png'),
('2', '2022', '2022', '150', '2', 'http://localhost/erpcrowe/assets/bg.jpg', 'Clave de registro CCPM-MP1019-0122\nante el Colegio de Contadores Públicos de México, A.C.', 
'Clave de registro CCPM-ME1019-0122\nante el Colegio de Contadores Públicos de México, A.C.', '\n\n', '[250, 20, 0, 0]', '[400, 20, 0, 0]', '1', 'http://localhost/erpcrowe/firmas/firma_dg_hector_garcia.png');

SELECT * FROM tbl_TRN_expositor;

DROP TABLE IF EXISTS tbl_TRN_expositores;

CREATE TABLE tbl_TRN_expositores (
	idRegistro INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
    idTema INTEGER NOT NULL,
    idPersonal INTEGER NULL,
    nombres VARCHAR(255) NULL,
    apellidoP VARCHAR(255) NULL,
    apellidoM VARCHAR(255) NULL,
    idTitulo INTEGER NULL,
    esExterno INTEGER NOT NULL,
    FOREIGN KEY (idPersonal) REFERENCES tblPersonal(idPersonal),
    FOREIGN KEY (idTema) REFERENCES tbl_TRN_programaEvento(idPrograma)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_spanish2_ci;


INSERT INTO tbl_TRN_expositores (idTema, idPersonal, nombres, apellidoP, apellidoM, idTitulo, esExterno) (SELECT a.idPrograma AS idTema, b.idPersonal, null as nombres, null as apellidoP, null as apellidoM, null AS idTitulo, 0 as esExterno FROM tbl_TRN_programaEvento a
													LEFT JOIN tbl_TRN_expositor b ON (a.idExpositor = b.idExpositor) WHERE b.esExterno = 0 ORDER BY a.idPrograma);
                                                    
INSERT INTO tbl_TRN_expositores (idTema, idPersonal, nombres, apellidoP, apellidoM, idTitulo, esExterno) (SELECT a.idPrograma AS idTema, b.idPersonal, b.nombres, b.apellidoPaterno as apellidoP, b.apellidoMaterno as apellidoM, 
(SELECT c.idCarrera FROM catCarrerasTitulos c WHERE b.tituloProfesional = c.titulo LIMIT 1) AS idTitulo, 1 as esExterno FROM tbl_TRN_programaEvento a
													LEFT JOIN tbl_TRN_expositor b ON (a.idExpositor = b.idExpositor) WHERE b.esExterno = 1 ORDER BY a.idPrograma);

ALTER TABLE tbl_TRN_expositor RENAME TO tbl_TRN_expositor_backup;
ALTER TABLE tbl_TRN_expositores RENAME TO tbl_TRN_expositor;

ALTER TABLE tbl_TRN_capacitacion DROP COLUMN fechaNotificacion;
ALTER TABLE tbl_TRN_asistentesCapacitacion ADD COLUMN participacion INTEGER NOT NULL DEFAULT 0;
ALTER TABLE tbl_TRN_asistentesCapacitacion ADD COLUMN estatus boolean NOT NULL default 1;

ALTER TABLE cat_TRN_responsableCapacitacion ADD COLUMN descripcion VARCHAR(255);
UPDATE cat_TRN_responsableCapacitacion SET descripcion = "Presidente de la Comisión de Gestión de la calidad de la Firma" WHERE idPersonal > 0;

ALTER TABLE tbl_TRN_oficinaCapacitacion MODIFY idOficina integer NULL;
ALTER TABLE tbl_TRN_oficinaCapacitacion ADD COLUMN adicionales INTEGER NOT NULL DEFAULT 0;

ALTER TABLE tbl_TRN_programaEvento ADD COLUMN duracion INTEGER NOT NULL;

ALTER TABLE tbl_TRN_programaEvento DROP CONSTRAINT tbl_TRN_programaEvento_ibfk_1;
ALTER TABLE tbl_TRN_programaEvento DROP COLUMN idExpositor;

UPDATE tbl_TRN_programaEvento AS a
JOIN (
    SELECT idPrograma, SUM(TIMESTAMPDIFF(MINUTE, fechaInicio, fechaTermino)) AS duracion2
    FROM tbl_TRN_programaEvento
    GROUP BY idPrograma
) AS b ON a.idPrograma = b.idPrograma
SET a.duracion = b.duracion2;

UPDATE tbl_TRN_asistentesCapacitacion SET tipoAsistencia = 2 WHERE tipoAsistencia = 0 AND idCapacitacion > 0;
UPDATE tbl_TRN_capacitacion SET estatus = 1, calificado = 0  WHERE idCapacitacion > 0;
UPDATE tbl_TRN_asistentesCapacitacion SET calificacion = 0, asistencia = 0, tiempo = 0, encuesta = 0, dpc = 0, folio = NULL, participacion = 0 WHERE idCapacitacion > 0;

-- SELECT * FROM tbl_TRN_diplomaConfiguracion;
-- SELECT * FROM tbl_TRN_asistentesCapacitacion;
-- SELECT * FROM tbl_TRN_oficinaCapacitacion;
-- SELECT * FROM cat_TRN_responsableCapacitacion;
-- SELECT * FROM tbl_TRN_programaEvento;




