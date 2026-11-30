BEGIN TRANSACTION;
CREATE TABLE cupones_usados (
 id INTEGER PRIMARY KEY AUTOINCREMENT, codigo TEXT NOT NULL, paciente_id INTEGER NOT NULL, fecha_uso TEXT DEFAULT CURRENT_TIMESTAMP);
INSERT INTO "cupones_usados" VALUES(1,'12332',43,'2026-10-08 18:38:28');
CREATE TABLE paciente_servicios (id INTEGER PRIMARY KEY AUTOINCREMENT, paciente_id INTEGER NOT NULL, servicio_id INTEGER NOT NULL);
INSERT INTO "paciente_servicios" VALUES(46,18,6);
INSERT INTO "paciente_servicios" VALUES(47,18,4);
INSERT INTO "paciente_servicios" VALUES(48,18,2);
INSERT INTO "paciente_servicios" VALUES(49,18,1);
INSERT INTO "paciente_servicios" VALUES(56,21,14);
INSERT INTO "paciente_servicios" VALUES(65,23,14);
INSERT INTO "paciente_servicios" VALUES(66,22,14);
INSERT INTO "paciente_servicios" VALUES(70,10,1);
INSERT INTO "paciente_servicios" VALUES(79,4,5);
INSERT INTO "paciente_servicios" VALUES(80,4,4);
INSERT INTO "paciente_servicios" VALUES(81,4,2);
INSERT INTO "paciente_servicios" VALUES(82,4,1);
INSERT INTO "paciente_servicios" VALUES(83,3,5);
INSERT INTO "paciente_servicios" VALUES(84,3,4);
INSERT INTO "paciente_servicios" VALUES(85,3,3);
INSERT INTO "paciente_servicios" VALUES(86,3,1);
INSERT INTO "paciente_servicios" VALUES(100,29,14);
INSERT INTO "paciente_servicios" VALUES(101,25,14);
INSERT INTO "paciente_servicios" VALUES(104,19,6);
INSERT INTO "paciente_servicios" VALUES(105,19,4);
INSERT INTO "paciente_servicios" VALUES(115,15,6);
INSERT INTO "paciente_servicios" VALUES(116,15,4);
INSERT INTO "paciente_servicios" VALUES(117,15,2);
INSERT INTO "paciente_servicios" VALUES(118,30,6);
INSERT INTO "paciente_servicios" VALUES(119,30,5);
INSERT INTO "paciente_servicios" VALUES(120,30,4);
INSERT INTO "paciente_servicios" VALUES(121,30,2);
INSERT INTO "paciente_servicios" VALUES(127,31,13);
INSERT INTO "paciente_servicios" VALUES(144,38,14);
INSERT INTO "paciente_servicios" VALUES(145,37,14);
INSERT INTO "paciente_servicios" VALUES(146,39,1);
INSERT INTO "paciente_servicios" VALUES(147,41,5);
INSERT INTO "paciente_servicios" VALUES(148,41,4);
INSERT INTO "paciente_servicios" VALUES(149,41,2);
INSERT INTO "paciente_servicios" VALUES(150,41,1);
INSERT INTO "paciente_servicios" VALUES(164,43,3);
INSERT INTO "paciente_servicios" VALUES(165,43,2);
INSERT INTO "paciente_servicios" VALUES(166,43,1);
INSERT INTO "paciente_servicios" VALUES(167,16,14);
INSERT INTO "paciente_servicios" VALUES(170,24,1);
INSERT INTO "paciente_servicios" VALUES(171,44,5);
INSERT INTO "paciente_servicios" VALUES(172,44,4);
INSERT INTO "paciente_servicios" VALUES(173,44,3);
INSERT INTO "paciente_servicios" VALUES(174,44,1);
INSERT INTO "paciente_servicios" VALUES(184,45,12);
INSERT INTO "paciente_servicios" VALUES(185,45,11);
INSERT INTO "paciente_servicios" VALUES(186,45,9);
CREATE TABLE paciente_servicios_medicina (id INTEGER PRIMARY KEY AUTOINCREMENT, paciente_id INTEGER NOT NULL, servicio_id INTEGER NOT NULL, UNIQUE(paciente_id, servicio_id), FOREIGN KEY(paciente_id) REFERENCES pacientes_medicina(id) ON DELETE CASCADE, FOREIGN KEY(servicio_id) REFERENCES servicios_medicina(id) ON DELETE RESTRICT);
CREATE TABLE paciente_servicios_nutricion (id INTEGER PRIMARY KEY AUTOINCREMENT, paciente_id INTEGER NOT NULL, servicio_id INTEGER NOT NULL, UNIQUE(paciente_id, servicio_id), FOREIGN KEY(paciente_id) REFERENCES pacientes_nutricion(id) ON DELETE CASCADE, FOREIGN KEY(servicio_id) REFERENCES servicios_nutricion(id) ON DELETE RESTRICT);
CREATE TABLE pacientes_fisioterapia (
 id INTEGER PRIMARY KEY AUTOINCREMENT, fecha TEXT, hora TEXT, nombre TEXT NOT NULL, telefono TEXT, servicios TEXT, nota_especial TEXT, precio_pagar NUMERIC DEFAULT 0, pago NUMERIC DEFAULT 0, asistio TEXT DEFAULT 'Pendiente', created_at TEXT DEFAULT CURRENT_TIMESTAMP, servicio_id INTEGER, servicios_ids TEXT, servicio_descuento_id INTEGER, tipo_paciente TEXT DEFAULT 'Normal', dias_fijos TEXT, estado_cita TEXT DEFAULT 'Agendada', cupon TEXT, es_gratuito INTEGER DEFAULT 0, monto_descuento NUMERIC DEFAULT 0);
INSERT INTO "pacientes_fisioterapia" VALUES(3,'2026-09-24','17:00:00','Juanita Guadalupe Mejia Fuentes','9103799553','valoracion funcional y seguimiento de diagnostico, Crioterapia, Electroterapia, Masoterapia','Se le cobraran 450 pesos por servicios de Crioterapia (70), electroterapia(130) masoterapia son 150 pero se le retira asi que son 0, por ultimo lesiones deportivas 200 ',350,500,'Sí','2026-09-25 18:23:00',NULL,NULL,NULL,'Normal',NULL,'Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(4,'2026-09-28','17:00:00','Juanita Guadalupe Mejia Fuentes','1 9103799553','valoracion funcional y seguimiento de diagnostico, Termoterapia, Electroterapia, Masoterapia','4 servicios, despues consultar cual seria el precio  acobrar',350,500,'Sí','2026-09-25 18:25:13',NULL,NULL,NULL,'Normal',NULL,'Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(5,'2026-09-25','17:00:00','Alfonso Villarreal','8621103953','','como servicios se le agregan electroterapia, ejercicios y fisioterapia neurologica, 350 seria el precio  cobrado por la terapeuta',0,350,'Sí','2026-09-25 18:28:12',NULL,NULL,NULL,'Normal',NULL,'Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(10,'2026-09-28','18:00:00','Martha Cecilia Vazquez Rodriguez','8781228687','valoracion funcional y seguimiento de diagnostico','',150,200,'Sí','2026-09-28 19:04:47',NULL,NULL,NULL,'Normal',NULL,'Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(15,'2026-09-28','16:00:00','Martha Cecilia Vazquez Rodriguez','8781228687','Termoterapia, Electroterapia, Terapia manual (ejercicios)','SERVICIO GRATUITO',400,0,'Sí','2026-09-28 23:40:55',NULL,NULL,NULL,'Normal','','Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(16,'2026-09-29','17:58:00','Nora flores','','','350 por el taller de geriatrica',350,500,'Sí','2026-09-29 22:59:17',NULL,NULL,NULL,'Geriatrico_Fijo','martes','Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(17,'2026-09-29','18:01:00','Gloria','','','Taller geriatrica',350,350,'Sí','2026-09-29 23:02:08',NULL,NULL,NULL,'Normal',NULL,'Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(18,'2026-09-30','16:00:00','Juanita Guadalupe Mejia Fuentes','9103799553','valoracion funcional y seguimiento de diagnostico, Termoterapia, Electroterapia, Terapia manual (ejercicios)','Se le quita el mas pesado, en este caso terapia manual, de 500 por los 3 servicios ahora son 350',350,500,'Sí','2026-09-30 18:44:21',NULL,NULL,NULL,'Normal',NULL,'Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(19,'2026-10-05','17:00:00','Juanita Guadalupe Mejia Fuentes','9103799553','Electroterapia, Terapia manual (ejercicios)','Aqui me falto cobrar 75 pesos mas - de los dos servicios aparte la valoracion de 150 pasa a 75 pesos que me faltaron cobrar (debido a que solo son 2 servicios se cobra la mitad de la valoracion. Dado caso de que sean 3 servicios mas la valoracion, solo quitar uno de los 3 servicios mas caro y dejar la valoracion completa de 150)',330,400,'Sí','2026-09-30 22:10:30',NULL,NULL,NULL,'Normal','','Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(21,'2026-10-01','18:00:00','Gloria','','Taller Geriatria','',350,350,'Sí','2026-10-01 22:30:22',NULL,NULL,NULL,'Normal',NULL,'Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(22,'2026-10-01','18:00:00','Nora flores','','Taller Geriatria','terapia geriatrica',350,350,'Sí','2026-10-01 22:31:12',NULL,NULL,NULL,'Normal',NULL,'Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(23,'2026-10-02','16:00:00','Alfonso Villarreal','','Taller Geriatria','',350,500,'Sí','2026-10-02 20:44:38',NULL,NULL,NULL,'Normal',NULL,'Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(24,'2026-10-08','17:00:00','Maria de los Angeles Patlan','8621108420','valoracion funcional y seguimiento de diagnostico','Primera vez - jueves 8 oct',150,500,'Sí','2026-10-02 22:20:52',NULL,NULL,NULL,'Normal','','Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(25,'2026-10-06','18:00:00','Nora flores','8621107566','Taller Geriatria','Paciente fijo (martes y jueves 6 pm normalmente pero igual confirmar)',350,500,'Sí','2026-10-06 15:59:58',NULL,NULL,NULL,'Geriatrico_Fijo','Martes, Jueves','Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(29,'2026-10-06','18:00:00','Gloria','8621015095',NULL,'terapia geriatrica, martes y jueves 6 pm igual confirmar',350,400,'Sí','2026-10-06 16:48:41',NULL,NULL,NULL,'Geriatrico_Fijo','Martes, Jueves','Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(30,'2026-10-06','19:00:00','Martha Cecilia Vazquez Rodriguez','8781228687',NULL,'OJO servicio gratuito ',550,0,'Sí','2026-10-06 19:35:29',NULL,NULL,NULL,'Normal','','Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(31,'2026-10-07','16:00:00','Martha Elena Rodriguez Martinez','8621238547',NULL,'',0,0,'Sí','2026-10-07 18:31:06',NULL,NULL,NULL,'Normal','','Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(37,'2026-10-08','18:00:00','Nora flores','8621107566',NULL,'Dia jueves 8 de octubre 2026',350,0,'Pendiente','2026-10-08 00:50:41',NULL,NULL,NULL,'Geriatrico_Fijo','jueves','Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(38,'2026-10-08','18:00:00','Gloria','8621015095',NULL,'Dia jueves 8 de octubre 2026',350,0,'Pendiente','2026-10-08 00:52:17',NULL,NULL,NULL,'Geriatrico_Fijo','jueves','Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(39,'2026-10-08','16:00:00','Paula Rodriguez','8621239947',NULL,'primera vez - hora y dia pendientes',150,0,'Pendiente','2026-10-08 00:59:06',NULL,NULL,NULL,'Normal','','Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(40,'2026-10-08','16:00:00','Alfonso Villarreal','8621103953',NULL,'viernes - 4 pm - servicios pendientes',350,0,'Pendiente','2026-10-08 01:01:10',NULL,NULL,NULL,'Normal','','Agendada',NULL,0,0);
INSERT INTO "pacientes_fisioterapia" VALUES(41,'2026-10-09','17:00:00','Juanita Guadalupe Mejia Fuentes','9103799553',NULL,'viernes 5 pm',430,0,'Pendiente','2026-10-08 01:04:00',NULL,NULL,2,'Normal','','Agendada',NULL,0,70);
INSERT INTO "pacientes_fisioterapia" VALUES(43,'2026-10-08','13:38:00','prueba cupones','',NULL,'cupon prueba',0,0,'Sí','2026-10-08 18:38:28',NULL,NULL,NULL,'Normal','','Agendada','12332',1,0);
INSERT INTO "pacientes_fisioterapia" VALUES(44,'2026-10-12','16:00:00','Maria de los Angeles Patlan','',NULL,'Para el dia lunes a las 4 - y confirmar con Paula Rodriguez tambien que esta agendadad para ese mismo dia (lunes 12)',430,0,'Pendiente','2026-10-08 22:51:57',NULL,NULL,3,'Normal','','Agendada',NULL,0,70);
INSERT INTO "pacientes_fisioterapia" VALUES(45,'2026-10-09','11:25:00','Prueba familiar','',NULL,'',275,0,'Pendiente','2026-10-09 16:28:33',NULL,NULL,12,'Normal','','Agendada',NULL,0,65);
CREATE TABLE pacientes_medicina (id INTEGER PRIMARY KEY AUTOINCREMENT, fecha TEXT, hora TEXT, nombre TEXT NOT NULL, telefono TEXT, motivo_consulta TEXT, diagnostico TEXT, tratamiento TEXT, nota_especial TEXT, precio_pagar NUMERIC NOT NULL DEFAULT 0, pago NUMERIC NOT NULL DEFAULT 0, asistio TEXT NOT NULL DEFAULT 'Pendiente', monto_descuento NUMERIC NOT NULL DEFAULT 0, creado_en TEXT DEFAULT CURRENT_TIMESTAMP, actualizado_en TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE pacientes_nutricion (id INTEGER PRIMARY KEY AUTOINCREMENT, fecha TEXT, hora TEXT, nombre TEXT NOT NULL, telefono TEXT, peso NUMERIC, talla NUMERIC, imc NUMERIC, objetivo TEXT, plan_alimenticio TEXT, nota_especial TEXT, precio_pagar NUMERIC NOT NULL DEFAULT 0, pago NUMERIC NOT NULL DEFAULT 0, asistio TEXT NOT NULL DEFAULT 'Pendiente', monto_descuento NUMERIC NOT NULL DEFAULT 0, creado_en TEXT DEFAULT CURRENT_TIMESTAMP, actualizado_en TEXT DEFAULT CURRENT_TIMESTAMP, cupon TEXT, es_gratuito INTEGER DEFAULT 0, servicio_descuento_id INTEGER);
CREATE TABLE servicios_fisioterapia (id INTEGER PRIMARY KEY AUTOINCREMENT, fisioterapia TEXT NOT NULL, precio NUMERIC DEFAULT 0, color TEXT DEFAULT 'rosa');
INSERT INTO "servicios_fisioterapia" VALUES(1,'valoracion funcional y seguimiento de diagnostico',150,'rojo');
INSERT INTO "servicios_fisioterapia" VALUES(2,'Termoterapia',70,'rosa');
INSERT INTO "servicios_fisioterapia" VALUES(3,'Crioterapia',70,'rosa');
INSERT INTO "servicios_fisioterapia" VALUES(4,'Electroterapia',130,'rosa');
INSERT INTO "servicios_fisioterapia" VALUES(5,'Masoterapia',150,'rosa');
INSERT INTO "servicios_fisioterapia" VALUES(6,'Terapia manual (ejercicios)',200,'rosa');
INSERT INTO "servicios_fisioterapia" VALUES(7,'Fisioterapia respiratoria (asma, EPOC)',250,'azul');
INSERT INTO "servicios_fisioterapia" VALUES(8,'Fisioterapia Neurologica (ACV Paralisis facial)',250,'azul');
INSERT INTO "servicios_fisioterapia" VALUES(9,'Masaje de descarga',80,'rosa');
INSERT INTO "servicios_fisioterapia" VALUES(10,'Lesiones deportivas',200,'azul');
INSERT INTO "servicios_fisioterapia" VALUES(11,'Estimulacion temprana',130,'rosa');
INSERT INTO "servicios_fisioterapia" VALUES(12,'Desgaste progresivo (Fisio Geriatrica)',130,'azul');
INSERT INTO "servicios_fisioterapia" VALUES(13,'pendiente',0,'rosa');
INSERT INTO "servicios_fisioterapia" VALUES(14,'Taller Geriatria',350,'rosa');
CREATE TABLE servicios_medicina (id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL, precio NUMERIC NOT NULL DEFAULT 0, descripcion TEXT, activo INTEGER NOT NULL DEFAULT 1, creado_en TEXT DEFAULT CURRENT_TIMESTAMP);
INSERT INTO "servicios_medicina" VALUES(1,'Consulta general',400,'Consulta médica de primera vez o seguimiento',1,'2026-10-12 17:08:18');
INSERT INTO "servicios_medicina" VALUES(2,'Consulta de seguimiento',300,'Control de paciente ya diagnosticado',1,'2026-10-12 17:08:18');
INSERT INTO "servicios_medicina" VALUES(3,'Receta / Valoración rápida',200,'Emisión de receta o revisión breve',1,'2026-10-12 17:08:18');
CREATE TABLE servicios_nutricion (id INTEGER PRIMARY KEY AUTOINCREMENT, nombre TEXT NOT NULL, precio NUMERIC NOT NULL DEFAULT 0, descripcion TEXT, activo INTEGER NOT NULL DEFAULT 1, creado_en TEXT DEFAULT CURRENT_TIMESTAMP);
INSERT INTO "servicios_nutricion" VALUES(1,'Consulta nutricional inicial',450,'Valoración antropométrica y plan inicial',1,'2026-10-12 17:08:18');
INSERT INTO "servicios_nutricion" VALUES(2,'Seguimiento nutricional',350,'Control de avance y ajuste de plan',1,'2026-10-12 17:08:18');
INSERT INTO "servicios_nutricion" VALUES(3,'Plan alimenticio personalizado',500,'Diseño de menú semanal detallado',1,'2026-10-12 17:08:18');
DELETE FROM "sqlite_sequence";
INSERT INTO "sqlite_sequence" VALUES('cupones_usados',1);
INSERT INTO "sqlite_sequence" VALUES('pacientes_fisioterapia',45);
INSERT INTO "sqlite_sequence" VALUES('paciente_servicios',186);
INSERT INTO "sqlite_sequence" VALUES('servicios_fisioterapia',14);
INSERT INTO "sqlite_sequence" VALUES('servicios_medicina',3);
INSERT INTO "sqlite_sequence" VALUES('servicios_nutricion',3);
COMMIT;

-- Tabla de cupones registrados (folios con servicio autorizado y caducidad)
CREATE TABLE IF NOT EXISTS cupones (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  folio TEXT NOT NULL UNIQUE,
  area TEXT NOT NULL CHECK(area IN ('fisioterapia','medicina')),
  servicio_id INTEGER NOT NULL,
  fecha_caducidad TEXT NOT NULL,
  activo INTEGER NOT NULL DEFAULT 1,
  usado INTEGER NOT NULL DEFAULT 0,
  paciente_id INTEGER,
  fecha_uso TEXT,
  nota TEXT,
  creado_en TEXT DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_cupones_folio ON cupones(folio);
CREATE INDEX IF NOT EXISTS idx_cupones_area ON cupones(area);
