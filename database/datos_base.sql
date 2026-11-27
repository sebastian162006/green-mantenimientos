-- Datos de referencia (catálogos). No contienen datos personales.
INSERT INTO rol (nombre) VALUES ('administrador'), ('tecnico'), ('cliente');
INSERT INTO tipo_empleado (nombre) VALUES ('Administrador'), ('Asesor comercial'), ('Técnico');
INSERT INTO tipo_sistema (nombre, unidad_sugerida) VALUES
  ('Pozo séptico', 'm3'), ('Trampa de grasa', 'kg'), ('Tanque de agua potable', 'und'), ('Otro', 'und');
INSERT INTO tipo_servicio (nombre, descripcion, unidad_sugerida, id_tipo_sistema) VALUES
  ('Evacuación de pozo séptico', 'Extracción y transporte de lodos y aguas residuales del pozo.', 'm3', 1),
  ('Limpieza de trampa de grasa', 'Retiro de grasas y residuos sólidos de la trampa.', 'kg', 2),
  ('Lavado de tanque de agua potable', 'Lavado y desinfección de tanques de almacenamiento (TAP).', 'und', 3),
  ('Destaponamiento', 'Desobstrucción de tuberías y sistemas taponados.', 'und', NULL),
  ('Otro servicio', 'Servicio que no encaja en las categorías anteriores.', 'und', NULL);
INSERT INTO estado_solicitud (nombre, orden, es_final) VALUES
  ('Registrada', 1, 0), ('Asignada', 2, 0), ('En ejecución', 3, 0), ('Finalizada', 4, 1), ('Cancelada', 5, 1);
INSERT INTO municipio (nombre, departamento) VALUES
  ('Medellín','Antioquia'),('Bello','Antioquia'),('Copacabana','Antioquia'),('Itagüí','Antioquia'),
  ('Envigado','Antioquia'),('Sabaneta','Antioquia'),('La Estrella','Antioquia'),('Caldas','Antioquia'),
  ('Girardota','Antioquia'),('Barbosa','Antioquia'),('El Retiro','Antioquia'),('Rionegro','Antioquia');
