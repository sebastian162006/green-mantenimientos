-- Esquema portable (MySQL 8 / SQLite 3). El instalador sustituye el marcador de motor
-- y la palabra clave de autoincremento según el gestor configurado (ver database/instalar.php).

CREATE TABLE rol (
  id_rol INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  nombre VARCHAR(30) NOT NULL,
  UNIQUE (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tipo_empleado (
  id_tipo_empleado INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  nombre VARCHAR(40) NOT NULL,
  UNIQUE (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE empleado (
  id_empleado INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  documento VARCHAR(20) NOT NULL,
  nombres VARCHAR(80) NOT NULL,
  apellidos VARCHAR(80) NOT NULL,
  telefono VARCHAR(15) NOT NULL,
  correo VARCHAR(100) NOT NULL,
  id_tipo_empleado INTEGER NOT NULL,
  activo INTEGER NOT NULL DEFAULT 1,
  creado_en DATETIME NOT NULL,
  UNIQUE (documento),
  UNIQUE (correo),
  FOREIGN KEY (id_tipo_empleado) REFERENCES tipo_empleado (id_tipo_empleado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cliente (
  id_cliente INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  tipo_cliente VARCHAR(12) NOT NULL CHECK (tipo_cliente IN ('residencial','comercial')),
  tipo_documento VARCHAR(5) NOT NULL CHECK (tipo_documento IN ('CC','NIT','CE')),
  documento VARCHAR(20) NOT NULL,
  nombres VARCHAR(80) NOT NULL,
  apellidos VARCHAR(80) NULL,
  telefono VARCHAR(15) NOT NULL,
  correo VARCHAR(100) NOT NULL,
  autoriza_datos INTEGER NOT NULL DEFAULT 0,
  fecha_autorizacion DATETIME NULL,
  activo INTEGER NOT NULL DEFAULT 1,
  creado_en DATETIME NOT NULL,
  UNIQUE (documento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuario (
  id_usuario INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  correo VARCHAR(100) NOT NULL,
  clave_hash VARCHAR(255) NOT NULL,
  id_rol INTEGER NOT NULL,
  id_cliente INTEGER NULL,
  id_empleado INTEGER NULL,
  activo INTEGER NOT NULL DEFAULT 1,
  intentos_fallidos INTEGER NOT NULL DEFAULT 0,
  bloqueado_hasta DATETIME NULL,
  ultimo_acceso DATETIME NULL,
  creado_en DATETIME NOT NULL,
  UNIQUE (correo),
  FOREIGN KEY (id_rol) REFERENCES rol (id_rol),
  FOREIGN KEY (id_cliente) REFERENCES cliente (id_cliente),
  FOREIGN KEY (id_empleado) REFERENCES empleado (id_empleado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE municipio (
  id_municipio INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  nombre VARCHAR(60) NOT NULL,
  departamento VARCHAR(40) NOT NULL,
  UNIQUE (nombre, departamento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ubicacion (
  id_ubicacion INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  id_cliente INTEGER NOT NULL,
  alias VARCHAR(60) NOT NULL,
  direccion VARCHAR(160) NOT NULL,
  id_municipio INTEGER NOT NULL,
  referencia VARCHAR(160) NULL,
  contacto_nombre VARCHAR(80) NOT NULL,
  contacto_telefono VARCHAR(15) NOT NULL,
  activo INTEGER NOT NULL DEFAULT 1,
  creado_en DATETIME NOT NULL,
  FOREIGN KEY (id_cliente) REFERENCES cliente (id_cliente),
  FOREIGN KEY (id_municipio) REFERENCES municipio (id_municipio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tipo_sistema (
  id_tipo_sistema INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  nombre VARCHAR(40) NOT NULL,
  unidad_sugerida VARCHAR(5) NOT NULL,
  UNIQUE (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sistema (
  id_sistema INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  id_ubicacion INTEGER NOT NULL,
  id_tipo_sistema INTEGER NOT NULL,
  cantidad INTEGER NOT NULL DEFAULT 1,
  capacidad_m3 DECIMAL(10,3) NULL,
  capacidad_unidad VARCHAR(2) NOT NULL DEFAULT 'm3' CHECK (capacidad_unidad IN ('m3','L')),
  descripcion VARCHAR(160) NULL,
  activo INTEGER NOT NULL DEFAULT 1,
  FOREIGN KEY (id_ubicacion) REFERENCES ubicacion (id_ubicacion),
  FOREIGN KEY (id_tipo_sistema) REFERENCES tipo_sistema (id_tipo_sistema)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tipo_servicio (
  id_tipo_servicio INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  nombre VARCHAR(60) NOT NULL,
  descripcion VARCHAR(200) NULL,
  unidad_sugerida VARCHAR(5) NOT NULL,
  id_tipo_sistema INTEGER NULL,
  activo INTEGER NOT NULL DEFAULT 1,
  UNIQUE (nombre),
  FOREIGN KEY (id_tipo_sistema) REFERENCES tipo_sistema (id_tipo_sistema)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE estado_solicitud (
  id_estado INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  nombre VARCHAR(30) NOT NULL,
  orden INTEGER NOT NULL,
  es_final INTEGER NOT NULL DEFAULT 0,
  UNIQUE (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE solicitud (
  id_solicitud INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  numero VARCHAR(20) NOT NULL,
  id_cliente INTEGER NOT NULL,
  id_ubicacion INTEGER NOT NULL,
  id_estado INTEGER NOT NULL,
  canal VARCHAR(12) NOT NULL CHECK (canal IN ('web','telefono','whatsapp','presencial')),
  fecha_preferida DATE NOT NULL,
  franja VARCHAR(10) NOT NULL CHECK (franja IN ('manana','tarde','cualquiera')),
  contacto_nombre VARCHAR(80) NOT NULL,
  contacto_telefono VARCHAR(15) NOT NULL,
  descripcion VARCHAR(500) NULL,
  id_tecnico INTEGER NULL,
  fecha_programada DATE NULL,
  creado_por INTEGER NOT NULL,
  creado_en DATETIME NOT NULL,
  actualizado_en DATETIME NOT NULL,
  UNIQUE (numero),
  FOREIGN KEY (id_cliente) REFERENCES cliente (id_cliente),
  FOREIGN KEY (id_ubicacion) REFERENCES ubicacion (id_ubicacion),
  FOREIGN KEY (id_estado) REFERENCES estado_solicitud (id_estado),
  FOREIGN KEY (id_tecnico) REFERENCES empleado (id_empleado),
  FOREIGN KEY (creado_por) REFERENCES usuario (id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE solicitud_item (
  id_item INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  id_solicitud INTEGER NOT NULL,
  id_tipo_servicio INTEGER NOT NULL,
  id_sistema INTEGER NULL,
  nota VARCHAR(160) NULL,
  FOREIGN KEY (id_solicitud) REFERENCES solicitud (id_solicitud),
  FOREIGN KEY (id_tipo_servicio) REFERENCES tipo_servicio (id_tipo_servicio),
  FOREIGN KEY (id_sistema) REFERENCES sistema (id_sistema)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE historial_estado (
  id_historial INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  id_solicitud INTEGER NOT NULL,
  id_estado_anterior INTEGER NULL,
  id_estado_nuevo INTEGER NOT NULL,
  id_usuario INTEGER NOT NULL,
  observacion VARCHAR(300) NULL,
  fecha DATETIME NOT NULL,
  FOREIGN KEY (id_solicitud) REFERENCES solicitud (id_solicitud),
  FOREIGN KEY (id_estado_anterior) REFERENCES estado_solicitud (id_estado),
  FOREIGN KEY (id_estado_nuevo) REFERENCES estado_solicitud (id_estado),
  FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reporte_servicio (
  id_reporte INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  id_solicitud INTEGER NOT NULL,
  id_tecnico INTEGER NOT NULL,
  fecha_ejecucion DATE NOT NULL,
  hora_inicio VARCHAR(5) NOT NULL,
  hora_fin VARCHAR(5) NOT NULL,
  recibido_por VARCHAR(80) NOT NULL,
  documento_recibe VARCHAR(20) NOT NULL,
  conductor VARCHAR(80) NULL,
  placa VARCHAR(10) NULL,
  observaciones VARCHAR(500) NULL,
  codigo_verificacion VARCHAR(16) NOT NULL,
  creado_en DATETIME NOT NULL,
  UNIQUE (id_solicitud),
  FOREIGN KEY (id_solicitud) REFERENCES solicitud (id_solicitud),
  FOREIGN KEY (id_tecnico) REFERENCES empleado (id_empleado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reporte_cantidad (
  id_cantidad INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  id_reporte INTEGER NOT NULL,
  id_tipo_servicio INTEGER NOT NULL,
  cantidad DECIMAL(10,2) NOT NULL,
  unidad VARCHAR(5) NOT NULL CHECK (unidad IN ('m3','L','kg','und')),
  detalle VARCHAR(120) NULL,
  FOREIGN KEY (id_reporte) REFERENCES reporte_servicio (id_reporte),
  FOREIGN KEY (id_tipo_servicio) REFERENCES tipo_servicio (id_tipo_servicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE disposicion_final (
  id_disposicion INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  id_reporte INTEGER NOT NULL,
  sitio VARCHAR(120) NOT NULL,
  numero_control VARCHAR(30) NOT NULL,
  fecha_hora DATETIME NOT NULL,
  tipo_residuo VARCHAR(60) NOT NULL,
  cantidad DECIMAL(10,2) NOT NULL,
  unidad VARCHAR(5) NOT NULL CHECK (unidad IN ('m3','L','kg','und')),
  tiquete_bascula VARCHAR(30) NULL,
  FOREIGN KEY (id_reporte) REFERENCES reporte_servicio (id_reporte)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE token_recuperacion (
  id_token INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  id_usuario INTEGER NOT NULL,
  token_hash VARCHAR(64) NOT NULL,
  expira_en DATETIME NOT NULL,
  usado INTEGER NOT NULL DEFAULT 0,
  creado_en DATETIME NOT NULL,
  FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE auditoria (
  id_auditoria INTEGER NOT NULL PRIMARY KEY AUTO_INCREMENT,
  id_usuario INTEGER NULL,
  accion VARCHAR(40) NOT NULL,
  entidad VARCHAR(40) NOT NULL,
  id_entidad INTEGER NULL,
  detalle VARCHAR(300) NULL,
  ip VARCHAR(45) NULL,
  fecha DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE INDEX ix_solicitud_estado ON solicitud (id_estado);
CREATE INDEX ix_solicitud_cliente ON solicitud (id_cliente);
CREATE INDEX ix_solicitud_tecnico ON solicitud (id_tecnico);
CREATE INDEX ix_solicitud_fecha ON solicitud (fecha_preferida);
CREATE INDEX ix_historial_solicitud ON historial_estado (id_solicitud);
CREATE INDEX ix_ubicacion_cliente ON ubicacion (id_cliente);
CREATE INDEX ix_item_solicitud ON solicitud_item (id_solicitud);
CREATE INDEX ix_auditoria_fecha ON auditoria (fecha);
