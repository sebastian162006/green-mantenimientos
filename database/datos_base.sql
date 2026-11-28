-- Datos de referencia (catálogos). No contienen datos personales.
INSERT INTO rol (nombre) VALUES ('administrador'), ('tecnico'), ('cliente');
INSERT INTO tipo_empleado (nombre) VALUES ('Administrador'), ('Asesor comercial'), ('Técnico');
INSERT INTO tipo_sistema (nombre, unidad_sugerida) VALUES
  ('Pozo séptico', 'm3'), ('Trampa de grasa', 'm3'), ('Tanque de agua potable', 'und');
INSERT INTO tipo_servicio (nombre, descripcion, unidad_sugerida, id_tipo_sistema) VALUES
  ('Mantenimiento de pozo séptico', 'Evacuación de lodos y aguas residuales, limpieza e higienización del pozo séptico.', 'm3', 1),
  ('Mantenimiento de trampa de grasa', 'Succión, retiro de grasas y residuos sólidos, limpieza e higienización de la trampa de grasa.', 'm3', 2),
  ('Mantenimiento de tanques de agua potable', 'Lavado y desinfección de tanques de almacenamiento de agua potable.', 'und', 3),
  ('Instalaciones de pozos y trampas', 'Instalación de pozos sépticos y trampas de grasa nuevos.', 'und', NULL);
INSERT INTO estado_solicitud (nombre, orden, es_final) VALUES
  ('Registrada', 1, 0), ('Asignada', 2, 0), ('En ejecución', 3, 0), ('Finalizada', 4, 1), ('Cancelada', 5, 1);
INSERT INTO municipio (nombre, departamento) VALUES
  ('Medellín','Antioquia'),('Bello','Antioquia'),('Copacabana','Antioquia'),('Itagüí','Antioquia'),
  ('Envigado','Antioquia'),('Sabaneta','Antioquia'),('La Estrella','Antioquia'),('Caldas','Antioquia'),
  ('Girardota','Antioquia'),('Barbosa','Antioquia'),('El Retiro','Antioquia'),('Rionegro','Antioquia');
