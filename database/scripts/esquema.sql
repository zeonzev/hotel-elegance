-- Hotel Elegance · esquema de la base de datos (MySQL 5.7+ / MariaDB 10.4+)

SET NAMES utf8mb4;
SET time_zone = '-04:00';
SET FOREIGN_KEY_CHECKS = 0;

DROP DATABASE IF EXISTS `hotel_elegance`;
CREATE DATABASE `hotel_elegance` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `hotel_elegance`;

-- Configuración general del hotel (clave / valor)
CREATE TABLE configuracion (
  clave        VARCHAR(60)  NOT NULL,
  valor        TEXT         NULL,
  descripcion  VARCHAR(255) NULL,
  PRIMARY KEY (clave)
) ENGINE=InnoDB;

-- PAQUETE: SESIONES (Usuario, Rol, Empleado)
CREATE TABLE rol (
  id_rol       TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre       VARCHAR(30)  NOT NULL,
  descripcion  VARCHAR(255) NULL,
  estado       TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id_rol),
  UNIQUE KEY uq_rol_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE cargo (
  id_cargo     SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre       VARCHAR(80)  NOT NULL,
  estado       TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id_cargo),
  UNIQUE KEY uq_cargo_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE empleado (
  id_empleado        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ci                 VARCHAR(20)  NOT NULL,
  nombres            VARCHAR(80)  NOT NULL,
  apellidos          VARCHAR(80)  NOT NULL,
  id_cargo           SMALLINT UNSIGNED NOT NULL,
  telefono           VARCHAR(25)  NULL,
  correo             VARCHAR(120) NULL,
  direccion          VARCHAR(200) NULL,
  fecha_contratacion DATE         NOT NULL,
  estado             ENUM('ACTIVO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  creado_en          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en     DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  eliminado          TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Borrado lógico',
  fecha_eliminacion  DATETIME     NULL,
  PRIMARY KEY (id_empleado),
  UNIQUE KEY uq_empleado_ci (ci),
  UNIQUE KEY uq_empleado_correo (correo),
  KEY idx_empleado_cargo (id_cargo),
  CONSTRAINT fk_empleado_cargo FOREIGN KEY (id_cargo) REFERENCES cargo (id_cargo)
) ENGINE=InnoDB;

CREATE TABLE usuario (
  id_usuario          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_empleado         INT UNSIGNED NOT NULL,
  id_rol              TINYINT UNSIGNED NOT NULL,
  nombre_usuario      VARCHAR(40)  NOT NULL,
  contrasena_hash     VARCHAR(255) NOT NULL,
  estado              ENUM('ACTIVO','BLOQUEADO','INACTIVO') NOT NULL DEFAULT 'ACTIVO',
  cambiar_contrasena  TINYINT(1)   NOT NULL DEFAULT 1,
  intentos_fallidos   TINYINT UNSIGNED NOT NULL DEFAULT 0,
  ultimo_acceso       DATETIME     NULL,
  creado_en           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en      DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  eliminado          TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Borrado lógico',
  fecha_eliminacion  DATETIME     NULL,
  PRIMARY KEY (id_usuario),
  UNIQUE KEY uq_usuario_nombre (nombre_usuario),
  UNIQUE KEY uq_usuario_empleado (id_empleado),
  KEY idx_usuario_rol (id_rol),
  CONSTRAINT fk_usuario_empleado FOREIGN KEY (id_empleado) REFERENCES empleado (id_empleado),
  CONSTRAINT fk_usuario_rol      FOREIGN KEY (id_rol)      REFERENCES rol (id_rol)
) ENGINE=InnoDB;

-- PAQUETE: GESTIÓN DE HUÉSPEDES
CREATE TABLE tipo_documento (
  id_tipo_documento TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre            VARCHAR(60) NOT NULL,
  sigla             VARCHAR(10) NOT NULL,
  PRIMARY KEY (id_tipo_documento),
  UNIQUE KEY uq_tipo_documento_sigla (sigla)
) ENGINE=InnoDB;

CREATE TABLE pais (
  id_pais     SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre      VARCHAR(60) NOT NULL,
  gentilicio  VARCHAR(60) NOT NULL COMMENT 'Nacionalidad: Boliviana, Peruana...',
  prefijo_telefono VARCHAR(5) NOT NULL COMMENT 'Código de país: +591',
  digitos_min TINYINT UNSIGNED NOT NULL COMMENT 'Dígitos del número sin el código',
  digitos_max TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (id_pais),
  UNIQUE KEY uq_pais_nombre (nombre),
  UNIQUE KEY uq_pais_gentilicio (gentilicio)
) ENGINE=InnoDB;

CREATE TABLE ciudad (
  id_ciudad  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_pais    SMALLINT UNSIGNED NOT NULL,
  nombre     VARCHAR(80) NOT NULL,
  PRIMARY KEY (id_ciudad),
  UNIQUE KEY uq_ciudad_pais_nombre (id_pais, nombre),
  CONSTRAINT fk_ciudad_pais FOREIGN KEY (id_pais) REFERENCES pais (id_pais)
) ENGINE=InnoDB;

CREATE TABLE huesped (
  id_huesped          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_tipo_documento   TINYINT UNSIGNED NOT NULL,
  nro_documento       VARCHAR(30)  NOT NULL,
  nombres             VARCHAR(80)  NOT NULL,
  apellidos           VARCHAR(80)  NOT NULL,
  id_pais             SMALLINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'Nacionalidad (1 = Bolivia)',
  id_ciudad           INT UNSIGNED NULL COMMENT 'Ciudad de procedencia',
  telefono            VARCHAR(25)  NULL,
  correo              VARCHAR(120) NULL,
  fecha_nacimiento    DATE         NULL,
  observaciones       TEXT         NULL,
  creado_en           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en      DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  eliminado          TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Borrado lógico',
  fecha_eliminacion  DATETIME     NULL,
  PRIMARY KEY (id_huesped),
  UNIQUE KEY uq_huesped_documento (id_tipo_documento, nro_documento),
  KEY idx_huesped_nombre (apellidos, nombres),
  KEY idx_huesped_pais (id_pais),
  KEY idx_huesped_ciudad (id_ciudad),
  CONSTRAINT fk_huesped_tipo_documento FOREIGN KEY (id_tipo_documento) REFERENCES tipo_documento (id_tipo_documento),
  CONSTRAINT fk_huesped_pais   FOREIGN KEY (id_pais)   REFERENCES pais (id_pais),
  CONSTRAINT fk_huesped_ciudad FOREIGN KEY (id_ciudad) REFERENCES ciudad (id_ciudad)
) ENGINE=InnoDB;

-- Cuenta en línea del cliente (portal «Mi cuenta» del sitio web): una por huésped
CREATE TABLE cuenta_cliente (
  id_cuenta          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_huesped         INT UNSIGNED NOT NULL,
  correo             VARCHAR(120) NOT NULL COMMENT 'Usuario para ingresar',
  contrasena_hash    VARCHAR(255) NOT NULL,
  estado             ENUM('ACTIVA','INACTIVA') NOT NULL DEFAULT 'ACTIVA',
  intentos_fallidos  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  bloqueada_hasta    DATETIME     NULL COMMENT 'Bloqueo temporal por intentos fallidos',
  ultimo_acceso      DATETIME     NULL,
  creado_en          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  eliminado          TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Borrado lógico',
  fecha_eliminacion  DATETIME     NULL,
  PRIMARY KEY (id_cuenta),
  UNIQUE KEY uq_cuenta_huesped (id_huesped),
  UNIQUE KEY uq_cuenta_correo (correo),
  CONSTRAINT fk_cuenta_huesped FOREIGN KEY (id_huesped) REFERENCES huesped (id_huesped)
) ENGINE=InnoDB;

-- PAQUETE: GESTIÓN DE HABITACIONES
CREATE TABLE categoria_habitacion (
  id_categoria   SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre         VARCHAR(60)   NOT NULL,
  descripcion    TEXT          NULL,
  capacidad      TINYINT UNSIGNED NOT NULL,
  tarifa_base    DECIMAL(10,2) NOT NULL,
  camas          VARCHAR(80)   NULL,
  superficie_m2  SMALLINT UNSIGNED NULL,
  imagen         VARCHAR(120)  NULL,
  estado         TINYINT(1)    NOT NULL DEFAULT 1,
  eliminado          TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Borrado lógico',
  fecha_eliminacion  DATETIME     NULL,
  PRIMARY KEY (id_categoria),
  UNIQUE KEY uq_categoria_nombre (nombre),
  CONSTRAINT chk_categoria_capacidad CHECK (capacidad > 0),
  CONSTRAINT chk_categoria_tarifa    CHECK (tarifa_base > 0)
) ENGINE=InnoDB;

CREATE TABLE comodidad (
  id_comodidad  SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre        VARCHAR(80) NOT NULL,
  PRIMARY KEY (id_comodidad),
  UNIQUE KEY uq_comodidad_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE categoria_comodidad (
  id_categoria  SMALLINT UNSIGNED NOT NULL,
  id_comodidad  SMALLINT UNSIGNED NOT NULL,
  orden         TINYINT UNSIGNED  NOT NULL DEFAULT 1,
  PRIMARY KEY (id_categoria, id_comodidad),
  KEY idx_categoria_comodidad_comodidad (id_comodidad),
  CONSTRAINT fk_catcom_categoria FOREIGN KEY (id_categoria) REFERENCES categoria_habitacion (id_categoria) ON DELETE CASCADE,
  CONSTRAINT fk_catcom_comodidad FOREIGN KEY (id_comodidad) REFERENCES comodidad (id_comodidad) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE habitacion (
  id_habitacion  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  numero         VARCHAR(10)  NOT NULL,
  piso           TINYINT      NOT NULL,
  id_categoria   SMALLINT UNSIGNED NOT NULL,
  descripcion    VARCHAR(255) NULL,
  estado         ENUM('DISPONIBLE','OCUPADA','LIMPIEZA','MANTENIMIENTO') NOT NULL DEFAULT 'DISPONIBLE',
  creado_en      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  eliminado          TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Borrado lógico',
  fecha_eliminacion  DATETIME     NULL,
  PRIMARY KEY (id_habitacion),
  UNIQUE KEY uq_habitacion_numero (numero),
  KEY idx_habitacion_categoria (id_categoria),
  KEY idx_habitacion_estado (estado),
  -- CU-09 3a: no se puede eliminar una categoría con habitaciones asignadas
  CONSTRAINT fk_habitacion_categoria FOREIGN KEY (id_categoria) REFERENCES categoria_habitacion (id_categoria) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE historial_estado_habitacion (
  id_historial     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_habitacion    INT UNSIGNED NOT NULL,
  estado_anterior  VARCHAR(20)  NOT NULL,
  estado_nuevo     VARCHAR(20)  NOT NULL,
  motivo           VARCHAR(255) NULL,
  id_usuario       INT UNSIGNED NULL,
  fecha            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_historial),
  KEY idx_historial_habitacion (id_habitacion, fecha),
  CONSTRAINT fk_historial_habitacion FOREIGN KEY (id_habitacion) REFERENCES habitacion (id_habitacion) ON DELETE CASCADE,
  CONSTRAINT fk_historial_usuario    FOREIGN KEY (id_usuario)    REFERENCES usuario (id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB;

-- PAQUETE: GESTIÓN DE RESERVAS (Reserva, DetalleReserva, Estadia, Cancelacion)
CREATE TABLE canal_reserva (
  id_canal  TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre    VARCHAR(40) NOT NULL,
  icono     VARCHAR(40) NULL,
  estado    TINYINT(1)  NOT NULL DEFAULT 1,
  PRIMARY KEY (id_canal),
  UNIQUE KEY uq_canal_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE reserva (
  id_reserva          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo              VARCHAR(20)  NOT NULL,
  id_huesped          INT UNSIGNED NOT NULL,
  id_canal            TINYINT UNSIGNED NOT NULL,
  id_usuario          INT UNSIGNED NULL COMMENT 'Usuario que registró la reserva',
  fecha_ingreso       DATE         NOT NULL,
  fecha_salida        DATE         NOT NULL,
  cantidad_personas   TINYINT UNSIGNED NOT NULL DEFAULT 1,
  estado              ENUM('PENDIENTE','CONFIRMADA','EN_CURSO','FINALIZADA','CANCELADA','NO_SHOW') NOT NULL DEFAULT 'CONFIRMADA',
  es_sobreventa       TINYINT(1)   NOT NULL DEFAULT 0,
  observaciones       TEXT         NULL,
  fecha_registro      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_modificacion  DATETIME     NULL,
  PRIMARY KEY (id_reserva),
  UNIQUE KEY uq_reserva_codigo (codigo),
  KEY idx_reserva_huesped (id_huesped),
  KEY idx_reserva_periodo (fecha_ingreso, fecha_salida),
  KEY idx_reserva_estado (estado),
  CONSTRAINT fk_reserva_huesped FOREIGN KEY (id_huesped) REFERENCES huesped (id_huesped) ON DELETE RESTRICT,
  CONSTRAINT fk_reserva_canal   FOREIGN KEY (id_canal)   REFERENCES canal_reserva (id_canal),
  CONSTRAINT fk_reserva_usuario FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_reserva_fechas CHECK (fecha_salida > fecha_ingreso)
) ENGINE=InnoDB;

CREATE TABLE detalle_reserva (
  id_detalle     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_reserva     INT UNSIGNED NOT NULL,
  id_categoria   SMALLINT UNSIGNED NOT NULL,
  id_habitacion  INT UNSIGNED NULL COMMENT 'NULL = reserva en sobreventa sin habitación asignada',
  subtotal       DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (id_detalle),
  UNIQUE KEY uq_detalle_reserva_habitacion (id_reserva, id_habitacion),
  KEY idx_detalle_habitacion (id_habitacion),
  KEY idx_detalle_categoria (id_categoria),
  CONSTRAINT fk_detalle_reserva    FOREIGN KEY (id_reserva)    REFERENCES reserva (id_reserva) ON DELETE CASCADE,
  CONSTRAINT fk_detalle_categoria  FOREIGN KEY (id_categoria)  REFERENCES categoria_habitacion (id_categoria),
  -- CU-08 4a: no se puede eliminar una habitación con reservas asociadas
  CONSTRAINT fk_detalle_habitacion FOREIGN KEY (id_habitacion) REFERENCES habitacion (id_habitacion) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE estadia (
  id_estadia           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_reserva           INT UNSIGNED NOT NULL,
  fecha_checkin        DATETIME     NOT NULL,
  fecha_checkout       DATETIME     NULL,
  id_usuario_checkin   INT UNSIGNED NULL,
  id_usuario_checkout  INT UNSIGNED NULL,
  observaciones        TEXT         NULL,
  PRIMARY KEY (id_estadia),
  UNIQUE KEY uq_estadia_reserva (id_reserva),
  KEY idx_estadia_abierta (fecha_checkout),
  CONSTRAINT fk_estadia_reserva  FOREIGN KEY (id_reserva)          REFERENCES reserva (id_reserva) ON DELETE CASCADE,
  CONSTRAINT fk_estadia_checkin  FOREIGN KEY (id_usuario_checkin)  REFERENCES usuario (id_usuario) ON DELETE SET NULL,
  CONSTRAINT fk_estadia_checkout FOREIGN KEY (id_usuario_checkout) REFERENCES usuario (id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE cancelacion (
  id_cancelacion  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_reserva      INT UNSIGNED NOT NULL,
  tipo_motivo     ENUM('CAMBIO_DE_PLANES','SALUD','TRABAJO','BLOQUEOS_O_CLIMA','PRECIO','OTRA_OPCION','ERROR_DE_REGISTRO','OTRO') NOT NULL,
  descripcion     VARCHAR(255) NOT NULL,
  id_usuario      INT UNSIGNED NULL,
  fecha           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_cancelacion),
  UNIQUE KEY uq_cancelacion_reserva (id_reserva),
  KEY idx_cancelacion_tipo (tipo_motivo),
  CONSTRAINT fk_cancelacion_reserva FOREIGN KEY (id_reserva) REFERENCES reserva (id_reserva) ON DELETE CASCADE,
  CONSTRAINT fk_cancelacion_usuario FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE consumo (
  id_consumo       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_reserva       INT UNSIGNED NOT NULL,
  concepto         VARCHAR(120)  NOT NULL,
  cantidad         SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  precio_unitario  DECIMAL(10,2) NOT NULL,
  fecha            DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_usuario       INT UNSIGNED  NULL,
  PRIMARY KEY (id_consumo),
  KEY idx_consumo_reserva (id_reserva),
  CONSTRAINT fk_consumo_reserva FOREIGN KEY (id_reserva) REFERENCES reserva (id_reserva) ON DELETE CASCADE,
  CONSTRAINT fk_consumo_usuario FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_consumo_cantidad CHECK (cantidad > 0),
  CONSTRAINT chk_consumo_precio   CHECK (precio_unitario > 0)
) ENGINE=InnoDB;

CREATE TABLE metodo_pago (
  id_metodo_pago       TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre               VARCHAR(40) NOT NULL,
  requiere_referencia  TINYINT(1)  NOT NULL DEFAULT 0,
  estado               TINYINT(1)  NOT NULL DEFAULT 1,
  PRIMARY KEY (id_metodo_pago),
  UNIQUE KEY uq_metodo_pago_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE pago (
  id_pago         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_reserva      INT UNSIGNED NOT NULL,
  id_metodo_pago  TINYINT UNSIGNED NOT NULL,
  concepto        ENUM('ANTICIPO','HOSPEDAJE','CONSUMO','PENALIDAD') NOT NULL DEFAULT 'HOSPEDAJE',
  monto           DECIMAL(10,2) NOT NULL,
  referencia      VARCHAR(80)   NULL,
  moneda          CHAR(3)       NOT NULL DEFAULT 'BOB' COMMENT 'Moneda en que pagó el cliente: BOB o USD',
  monto_moneda    DECIMAL(10,2) NULL COMMENT 'Monto en la moneda original (si pagó en USD)',
  tipo_cambio     DECIMAL(8,4)  NULL COMMENT 'Bs por 1 USD usado en la conversión',
  fecha           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_usuario      INT UNSIGNED  NULL,
  eliminado          TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Borrado lógico',
  fecha_eliminacion  DATETIME     NULL,
  PRIMARY KEY (id_pago),
  KEY idx_pago_reserva (id_reserva),
  KEY idx_pago_fecha (fecha),
  CONSTRAINT fk_pago_reserva FOREIGN KEY (id_reserva)     REFERENCES reserva (id_reserva) ON DELETE CASCADE,
  CONSTRAINT fk_pago_metodo  FOREIGN KEY (id_metodo_pago) REFERENCES metodo_pago (id_metodo_pago),
  CONSTRAINT fk_pago_usuario FOREIGN KEY (id_usuario)     REFERENCES usuario (id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_pago_monto CHECK (monto > 0),
  CONSTRAINT chk_pago_moneda CHECK (moneda IN ('BOB', 'USD'))
) ENGINE=InnoDB;

-- Tipo de cambio oficial del dólar (Banco Central de Bolivia), uno por día
CREATE TABLE tipo_cambio (
  id_tipo_cambio  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  fecha           DATE          NOT NULL,
  moneda          CHAR(3)       NOT NULL DEFAULT 'USD',
  valor           DECIMAL(8,4)  NOT NULL COMMENT 'Bolivianos por 1 unidad de la moneda',
  fuente          VARCHAR(120)  NOT NULL,
  consultado_en   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_tipo_cambio),
  UNIQUE KEY uq_tipo_cambio_fecha (fecha, moneda),
  CONSTRAINT chk_tipo_cambio_valor CHECK (valor > 0)
) ENGINE=InnoDB;

-- Factura de la estadía (CU-16)
CREATE TABLE factura (
  id_factura        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  numero            VARCHAR(20)   NOT NULL,
  id_reserva        INT UNSIGNED  NOT NULL,
  nit_ci            VARCHAR(20)   NOT NULL COMMENT 'NIT o CI del cliente',
  razon_social      VARCHAR(120)  NOT NULL,
  fecha_emision     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  estado            ENUM('VIGENTE','ANULADA') NOT NULL DEFAULT 'VIGENTE',
  motivo_anulacion  VARCHAR(255)  NULL,
  fecha_anulacion   DATETIME      NULL,
  id_usuario        INT UNSIGNED  NULL,
  PRIMARY KEY (id_factura),
  UNIQUE KEY uq_factura_numero (numero),
  KEY idx_factura_reserva (id_reserva),
  KEY idx_factura_fecha (fecha_emision),
  CONSTRAINT fk_factura_reserva FOREIGN KEY (id_reserva) REFERENCES reserva (id_reserva) ON DELETE RESTRICT,
  CONSTRAINT fk_factura_usuario FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE detalle_factura (
  id_detalle_factura  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_factura          INT UNSIGNED NOT NULL,
  concepto            VARCHAR(160)  NOT NULL,
  cantidad            SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  precio_unitario     DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (id_detalle_factura),
  KEY idx_detalle_factura (id_factura),
  CONSTRAINT fk_detalle_factura FOREIGN KEY (id_factura) REFERENCES factura (id_factura) ON DELETE CASCADE,
  CONSTRAINT chk_detalle_factura_cantidad CHECK (cantidad > 0),
  CONSTRAINT chk_detalle_factura_precio   CHECK (precio_unitario >= 0)
) ENGINE=InnoDB;

-- PAQUETE: POLÍTICA DE SOBREVENTA
CREATE TABLE tasa_historica (
  id_tasa           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  anio              SMALLINT UNSIGNED NOT NULL,
  mes               TINYINT UNSIGNED  NOT NULL,
  total_reservas    INT UNSIGNED NOT NULL,
  cancelaciones     INT UNSIGNED NOT NULL,
  no_show           INT UNSIGNED NOT NULL,
  fecha_calculo     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_tasa),
  UNIQUE KEY uq_tasa_periodo (anio, mes)
) ENGINE=InnoDB;

CREATE TABLE configuracion_sobreventa (
  id_configuracion       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  umbral_ocupacion       DECIMAL(5,2)  NOT NULL DEFAULT 90.00 COMMENT 'Porcentaje',
  costo_reubicacion      DECIMAL(10,2) NOT NULL DEFAULT 650.00 COMMENT 'Bs por huésped reubicado',
  max_reservas_extra     TINYINT UNSIGNED NOT NULL DEFAULT 3,
  meses_historial        TINYINT UNSIGNED NOT NULL DEFAULT 12,
  incluir_cancelaciones  TINYINT(1)    NOT NULL DEFAULT 0 COMMENT '1 = la probabilidad de ausencia suma cancelaciones tardías',
  vigente                TINYINT(1)    NOT NULL DEFAULT 1,
  id_usuario             INT UNSIGNED  NULL,
  fecha                  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_configuracion),
  CONSTRAINT fk_config_sobreventa_usuario FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_config_umbral CHECK (umbral_ocupacion BETWEEN 50 AND 100)
) ENGINE=InnoDB;

CREATE TABLE evaluacion_sobreventa (
  id_evaluacion          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  fecha_objetivo         DATE          NOT NULL,
  capacidad              SMALLINT UNSIGNED NOT NULL,
  reservas_confirmadas   SMALLINT UNSIGNED NOT NULL,
  ocupacion              DECIMAL(5,2)  NOT NULL,
  p_no_show              DECIMAL(6,4)  NOT NULL,
  ingreso                DECIMAL(10,2) NOT NULL,
  costo_reubicacion      DECIMAL(10,2) NOT NULL,
  ve_simple              DECIMAL(12,2) NOT NULL COMMENT 'VE = p·I − (1 − p)·C (informe CU-18)',
  ve_aceptar             DECIMAL(12,2) NOT NULL COMMENT 'Modelo binomial',
  ve_rechazar            DECIMAL(12,2) NOT NULL DEFAULT 0,
  nivel_optimo           TINYINT UNSIGNED NOT NULL DEFAULT 0,
  decision               ENUM('ACEPTAR','RECHAZAR') NOT NULL,
  origen                 ENUM('MANUAL','RESERVA') NOT NULL DEFAULT 'MANUAL',
  decision_usuario       ENUM('CONTINUAR','CANCELAR') NULL,
  id_reserva             INT UNSIGNED  NULL,
  id_usuario             INT UNSIGNED  NULL,
  fecha                  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_evaluacion),
  KEY idx_evaluacion_fecha (fecha_objetivo),
  CONSTRAINT fk_evaluacion_reserva FOREIGN KEY (id_reserva) REFERENCES reserva (id_reserva) ON DELETE SET NULL,
  CONSTRAINT fk_evaluacion_usuario FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB;

-- PAQUETE: ESTIMACIÓN DE DEMANDA Y TARIFAS
CREATE TABLE temporada (
  id_temporada  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre        VARCHAR(80)  NOT NULL,
  tipo          ENUM('ALTA','BAJA','ESPECIAL') NOT NULL,
  fecha_inicio  DATE         NOT NULL,
  fecha_fin     DATE         NOT NULL,
  descripcion   VARCHAR(255) NULL,
  color         CHAR(7)      NOT NULL DEFAULT '#C6A15B',
  estado        TINYINT(1)   NOT NULL DEFAULT 1,
  creado_en     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  eliminado          TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Borrado lógico',
  fecha_eliminacion  DATETIME     NULL,
  PRIMARY KEY (id_temporada),
  KEY idx_temporada_fechas (fecha_inicio, fecha_fin),
  CONSTRAINT chk_temporada_fechas CHECK (fecha_fin >= fecha_inicio)
) ENGINE=InnoDB;

CREATE TABLE tarifa_temporada (
  id_tarifa     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_temporada  INT UNSIGNED NOT NULL,
  id_categoria  SMALLINT UNSIGNED NOT NULL,
  precio_noche  DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (id_tarifa),
  UNIQUE KEY uq_tarifa_temporada_categoria (id_temporada, id_categoria),
  CONSTRAINT fk_tarifa_temporada FOREIGN KEY (id_temporada) REFERENCES temporada (id_temporada) ON DELETE CASCADE,
  CONSTRAINT fk_tarifa_categoria FOREIGN KEY (id_categoria) REFERENCES categoria_habitacion (id_categoria) ON DELETE CASCADE,
  CONSTRAINT chk_tarifa_precio CHECK (precio_noche > 0)
) ENGINE=InnoDB;

CREATE TABLE sugerencia_tarifa (
  id_sugerencia        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  fecha_desde          DATE          NOT NULL,
  fecha_hasta          DATE          NOT NULL,
  id_categoria         SMALLINT UNSIGNED NOT NULL,
  ocupacion_historica  DECIMAL(5,2)  NOT NULL,
  dias_muestra         SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  factor               DECIMAL(5,3)  NOT NULL,
  tarifa_base          DECIMAL(10,2) NOT NULL,
  tarifa_sugerida      DECIMAL(10,2) NOT NULL,
  aplicada             TINYINT(1)    NOT NULL DEFAULT 0,
  id_temporada         INT UNSIGNED  NULL,
  id_usuario           INT UNSIGNED  NULL,
  fecha                DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_sugerencia),
  CONSTRAINT fk_sugerencia_categoria FOREIGN KEY (id_categoria) REFERENCES categoria_habitacion (id_categoria) ON DELETE CASCADE,
  CONSTRAINT fk_sugerencia_temporada FOREIGN KEY (id_temporada) REFERENCES temporada (id_temporada) ON DELETE SET NULL,
  CONSTRAINT fk_sugerencia_usuario   FOREIGN KEY (id_usuario)   REFERENCES usuario (id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB;

-- SITIO PÚBLICO Y AUDITORÍA
CREATE TABLE solicitud_reserva (
  id_solicitud       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombres            VARCHAR(80)  NOT NULL,
  apellidos          VARCHAR(80)  NOT NULL,
  id_tipo_documento  TINYINT UNSIGNED NOT NULL DEFAULT 1,
  nro_documento      VARCHAR(30)  NOT NULL,
  id_pais            SMALLINT UNSIGNED NOT NULL COMMENT 'Nacionalidad',
  id_ciudad          INT UNSIGNED NULL COMMENT 'Ciudad de procedencia',
  correo             VARCHAR(120) NOT NULL,
  telefono           VARCHAR(25)  NOT NULL,
  id_categoria       SMALLINT UNSIGNED NOT NULL,
  fecha_ingreso      DATE         NOT NULL,
  fecha_salida       DATE         NOT NULL,
  cantidad_personas  TINYINT UNSIGNED NOT NULL DEFAULT 1,
  mensaje            TEXT         NULL,
  monto_estimado     DECIMAL(10,2) NULL,
  estado             ENUM('NUEVA','ATENDIDA','DESCARTADA') NOT NULL DEFAULT 'NUEVA',
  id_reserva         INT UNSIGNED NULL,
  id_cuenta          INT UNSIGNED NULL COMMENT 'Cliente con cuenta que la envió',
  ip                 VARCHAR(45)  NULL,
  fecha              DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  eliminado          TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Borrado lógico',
  fecha_eliminacion  DATETIME     NULL,
  PRIMARY KEY (id_solicitud),
  KEY idx_solicitud_estado (estado),
  CONSTRAINT fk_solicitud_categoria FOREIGN KEY (id_categoria) REFERENCES categoria_habitacion (id_categoria),
  CONSTRAINT fk_solicitud_reserva   FOREIGN KEY (id_reserva)   REFERENCES reserva (id_reserva) ON DELETE SET NULL,
  CONSTRAINT fk_solicitud_tipo_doc  FOREIGN KEY (id_tipo_documento) REFERENCES tipo_documento (id_tipo_documento),
  CONSTRAINT fk_solicitud_pais      FOREIGN KEY (id_pais)   REFERENCES pais (id_pais),
  CONSTRAINT fk_solicitud_ciudad    FOREIGN KEY (id_ciudad) REFERENCES ciudad (id_ciudad),
  CONSTRAINT fk_solicitud_cuenta    FOREIGN KEY (id_cuenta) REFERENCES cuenta_cliente (id_cuenta)
) ENGINE=InnoDB;

-- Huéspedes que esperan habitación en fechas sin disponibilidad
CREATE TABLE lista_espera (
  id_espera          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_huesped         INT UNSIGNED NOT NULL,
  id_categoria       SMALLINT UNSIGNED NOT NULL,
  fecha_ingreso      DATE         NOT NULL,
  fecha_salida       DATE         NOT NULL,
  cantidad_personas  TINYINT UNSIGNED NOT NULL DEFAULT 1,
  estado             ENUM('EN_ESPERA','AVISAR','ATENDIDA','DESCARTADA') NOT NULL DEFAULT 'EN_ESPERA',
  observaciones      VARCHAR(255) NULL,
  id_reserva         INT UNSIGNED NULL,
  id_usuario         INT UNSIGNED NULL,
  fecha_registro     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  eliminado          TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Borrado lógico',
  fecha_eliminacion  DATETIME     NULL,
  PRIMARY KEY (id_espera),
  KEY idx_espera_estado (estado, fecha_ingreso),
  CONSTRAINT fk_espera_huesped   FOREIGN KEY (id_huesped)   REFERENCES huesped (id_huesped) ON DELETE CASCADE,
  CONSTRAINT fk_espera_categoria FOREIGN KEY (id_categoria) REFERENCES categoria_habitacion (id_categoria),
  CONSTRAINT fk_espera_reserva   FOREIGN KEY (id_reserva)   REFERENCES reserva (id_reserva) ON DELETE SET NULL,
  CONSTRAINT fk_espera_usuario   FOREIGN KEY (id_usuario)   REFERENCES usuario (id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_espera_fechas CHECK (fecha_salida > fecha_ingreso)
) ENGINE=InnoDB;

CREATE TABLE mensaje_contacto (
  id_mensaje  INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre      VARCHAR(120) NOT NULL,
  correo      VARCHAR(120) NOT NULL,
  telefono    VARCHAR(25)  NULL,
  asunto      VARCHAR(120) NOT NULL,
  mensaje     TEXT         NOT NULL,
  leido       TINYINT(1)   NOT NULL DEFAULT 0,
  fecha       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  eliminado          TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Borrado lógico',
  fecha_eliminacion  DATETIME     NULL,
  PRIMARY KEY (id_mensaje)
) ENGINE=InnoDB;

CREATE TABLE bitacora (
  id_bitacora  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_usuario   INT UNSIGNED NULL,
  modulo       VARCHAR(40)  NOT NULL,
  accion       VARCHAR(60)  NOT NULL,
  descripcion  VARCHAR(255) NULL,
  ip           VARCHAR(45)  NULL,
  fecha        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_bitacora),
  KEY idx_bitacora_fecha (fecha),
  KEY idx_bitacora_modulo (modulo),
  CONSTRAINT fk_bitacora_usuario FOREIGN KEY (id_usuario) REFERENCES usuario (id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB;

-- FUNCIONES ALMACENADAS
DELIMITER $$

-- Monto del hospedaje de una reserva = suma de los subtotales de su detalle
CREATE FUNCTION fn_monto_reserva(p_id_reserva INT UNSIGNED) RETURNS DECIMAL(12,2)
READS SQL DATA
BEGIN
  DECLARE v_total DECIMAL(12,2);
  SELECT COALESCE(SUM(subtotal), 0) INTO v_total FROM detalle_reserva WHERE id_reserva = p_id_reserva;
  RETURN v_total;
END$$

-- Consumos de la estadía = Σ cantidad × precio unitario
CREATE FUNCTION fn_consumos_reserva(p_id_reserva INT UNSIGNED) RETURNS DECIMAL(12,2)
READS SQL DATA
BEGIN
  DECLARE v_total DECIMAL(12,2);
  SELECT COALESCE(SUM(cantidad * precio_unitario), 0) INTO v_total FROM consumo WHERE id_reserva = p_id_reserva;
  RETURN v_total;
END$$

-- Total pagado de una reserva
CREATE FUNCTION fn_pagado_reserva(p_id_reserva INT UNSIGNED) RETURNS DECIMAL(12,2)
READS SQL DATA
BEGIN
  DECLARE v_total DECIMAL(12,2);
  SELECT COALESCE(SUM(monto), 0) INTO v_total FROM pago WHERE id_reserva = p_id_reserva AND eliminado = 0;
  RETURN v_total;
END$$

-- Total de una factura = Σ cantidad × precio unitario de su detalle
CREATE FUNCTION fn_total_factura(p_id_factura INT UNSIGNED) RETURNS DECIMAL(12,2)
READS SQL DATA
BEGIN
  DECLARE v_total DECIMAL(12,2);
  SELECT COALESCE(SUM(cantidad * precio_unitario), 0) INTO v_total FROM detalle_factura WHERE id_factura = p_id_factura;
  RETURN v_total;
END$$

DELIMITER ;

-- VISTAS
CREATE OR REPLACE VIEW vw_huesped AS
SELECT h.id_huesped, h.id_tipo_documento, h.nro_documento, h.nombres, h.apellidos,
       h.id_pais, h.id_ciudad,
       p.gentilicio AS nacionalidad, p.nombre AS pais,
       CASE WHEN ci.id_ciudad IS NULL THEN NULL
            WHEN ci.id_pais = 1 THEN ci.nombre
            ELSE CONCAT(ci.nombre, ', ', pc.nombre) END AS ciudad_procedencia,
       h.telefono, h.correo, h.fecha_nacimiento, h.observaciones, h.creado_en, h.actualizado_en
  FROM huesped h
  JOIN pais p ON p.id_pais = h.id_pais
  LEFT JOIN ciudad ci ON ci.id_ciudad = h.id_ciudad
  LEFT JOIN pais pc ON pc.id_pais = ci.id_pais
 WHERE h.eliminado = 0;

-- Reserva con sus montos calculados (hospedaje y consumos)
CREATE OR REPLACE VIEW vw_reserva AS
SELECT r.id_reserva, r.codigo, r.id_huesped, r.id_canal, r.id_usuario, r.fecha_ingreso, r.fecha_salida,
       r.cantidad_personas, r.estado, r.es_sobreventa, r.observaciones, r.fecha_registro, r.fecha_modificacion,
       fn_monto_reserva(r.id_reserva)    AS monto_total,
       fn_consumos_reserva(r.id_reserva) AS cargos_extra
  FROM reserva r;

-- Solicitud del sitio web con nacionalidad y ciudad en texto
CREATE OR REPLACE VIEW vw_solicitud_reserva AS
SELECT s.id_solicitud, s.nombres, s.apellidos, s.id_tipo_documento, s.nro_documento, s.id_pais, s.id_ciudad,
       p.gentilicio AS nacionalidad,
       CASE WHEN ci.id_ciudad IS NULL THEN NULL
            WHEN ci.id_pais = 1 THEN ci.nombre
            ELSE CONCAT(ci.nombre, ', ', pc.nombre) END AS ciudad_procedencia,
       s.correo, s.telefono, s.id_categoria, s.fecha_ingreso, s.fecha_salida, s.cantidad_personas,
       s.mensaje, s.monto_estimado, s.estado, s.id_reserva, s.id_cuenta, s.ip, s.fecha
  FROM solicitud_reserva s
  JOIN pais p ON p.id_pais = s.id_pais
  LEFT JOIN ciudad ci ON ci.id_ciudad = s.id_ciudad
  LEFT JOIN pais pc ON pc.id_pais = ci.id_pais
 WHERE s.eliminado = 0;

-- Factura con su total calculado, la reserva y el usuario que la emitió
CREATE OR REPLACE VIEW vw_factura AS
SELECT f.id_factura, f.numero, f.id_reserva, f.nit_ci, f.razon_social, f.fecha_emision, f.estado,
       f.motivo_anulacion, f.fecha_anulacion, f.id_usuario,
       fn_total_factura(f.id_factura) AS total,
       r.codigo AS reserva, u.nombre_usuario
  FROM factura f
  JOIN reserva r ON r.id_reserva = f.id_reserva
  LEFT JOIN usuario u ON u.id_usuario = f.id_usuario;

-- CU-17: tasas mensuales calculadas a partir de los conteos
CREATE OR REPLACE VIEW vw_tasa_historica AS
SELECT t.id_tasa, t.anio, t.mes, t.total_reservas, t.cancelaciones, t.no_show,
       ROUND(t.cancelaciones / NULLIF(t.total_reservas, 0), 4) AS tasa_cancelacion,
       ROUND(t.no_show / NULLIF(t.total_reservas, 0), 4)       AS tasa_no_show,
       t.fecha_calculo
  FROM tasa_historica t;

-- CU-07, CU-23, CU-24
CREATE OR REPLACE VIEW vw_historial_huesped AS
SELECT r.id_reserva, r.id_huesped, r.codigo, r.fecha_ingreso, r.fecha_salida,
       DATEDIFF(r.fecha_salida, r.fecha_ingreso) AS noches,
       r.estado, fn_monto_reserva(r.id_reserva) AS monto_total, fn_consumos_reserva(r.id_reserva) AS cargos_extra, r.es_sobreventa,
       c.nombre AS canal,
       e.fecha_checkin, e.fecha_checkout,
       (SELECT GROUP_CONCAT(COALESCE(h.numero, 'Sin asignar') ORDER BY h.numero SEPARATOR ', ')
          FROM detalle_reserva d LEFT JOIN habitacion h ON h.id_habitacion = d.id_habitacion
         WHERE d.id_reserva = r.id_reserva) AS habitaciones,
       (SELECT GROUP_CONCAT(DISTINCT ch.nombre SEPARATOR ', ')
          FROM detalle_reserva d JOIN categoria_habitacion ch ON ch.id_categoria = d.id_categoria
         WHERE d.id_reserva = r.id_reserva) AS categorias,
       fn_pagado_reserva(r.id_reserva) AS pagado
  FROM reserva r
  JOIN canal_reserva c ON c.id_canal = r.id_canal
  LEFT JOIN estadia e ON e.id_reserva = r.id_reserva;

CREATE OR REPLACE VIEW vw_ingresos_mensuales AS
SELECT YEAR(r.fecha_ingreso) AS anio, MONTH(r.fecha_ingreso) AS mes,
       ch.id_categoria, ch.nombre AS categoria,
       COUNT(DISTINCT r.id_reserva) AS reservas,
       SUM(DATEDIFF(r.fecha_salida, r.fecha_ingreso)) AS noches,
       SUM(d.subtotal) AS ingreso
  FROM reserva r
  JOIN detalle_reserva d ON d.id_reserva = r.id_reserva
  JOIN categoria_habitacion ch ON ch.id_categoria = d.id_categoria
 WHERE r.estado NOT IN ('CANCELADA', 'NO_SHOW')
 GROUP BY YEAR(r.fecha_ingreso), MONTH(r.fecha_ingreso), ch.id_categoria, ch.nombre;

CREATE OR REPLACE VIEW vw_reporte_cancelaciones AS
SELECT ca.id_cancelacion, ca.tipo_motivo, ca.descripcion, ca.fecha AS fecha_cancelacion,
       r.id_reserva, r.codigo, r.fecha_ingreso, r.fecha_salida, fn_monto_reserva(r.id_reserva) AS monto_total,
       DATEDIFF(r.fecha_ingreso, DATE(ca.fecha)) AS dias_anticipacion,
       CONCAT(h.nombres, ' ', h.apellidos) AS huesped, pa.gentilicio AS nacionalidad,
       cr.nombre AS canal,
       u.nombre_usuario AS usuario
  FROM cancelacion ca
  JOIN reserva r ON r.id_reserva = ca.id_reserva
  JOIN huesped h ON h.id_huesped = r.id_huesped
  JOIN pais pa ON pa.id_pais = h.id_pais
  JOIN canal_reserva cr ON cr.id_canal = r.id_canal
  LEFT JOIN usuario u ON u.id_usuario = ca.id_usuario;

-- DISPARADORES
DELIMITER $$

CREATE TRIGGER trg_detalle_reserva_antitraslape_ins
BEFORE INSERT ON detalle_reserva FOR EACH ROW
BEGIN
  DECLARE v_ingreso DATE;
  DECLARE v_salida DATE;
  DECLARE v_estado VARCHAR(20);
  DECLARE v_cruces INT DEFAULT 0;
  IF NEW.id_habitacion IS NOT NULL THEN
    SELECT fecha_ingreso, fecha_salida, estado INTO v_ingreso, v_salida, v_estado
      FROM reserva WHERE id_reserva = NEW.id_reserva;
    IF v_estado IN ('PENDIENTE', 'CONFIRMADA', 'EN_CURSO') THEN
      SELECT COUNT(*) INTO v_cruces
        FROM detalle_reserva d
        JOIN reserva r ON r.id_reserva = d.id_reserva
       WHERE d.id_habitacion = NEW.id_habitacion
         AND r.id_reserva <> NEW.id_reserva
         AND r.estado IN ('PENDIENTE', 'CONFIRMADA', 'EN_CURSO')
         AND r.fecha_ingreso < v_salida
         AND r.fecha_salida > v_ingreso;
      IF v_cruces > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'HABITACION_NO_DISPONIBLE: la habitación ya está reservada en esas fechas';
      END IF;
    END IF;
  END IF;
END$$

CREATE TRIGGER trg_detalle_reserva_antitraslape_upd
BEFORE UPDATE ON detalle_reserva FOR EACH ROW
BEGIN
  DECLARE v_ingreso DATE;
  DECLARE v_salida DATE;
  DECLARE v_estado VARCHAR(20);
  DECLARE v_cruces INT DEFAULT 0;
  IF NEW.id_habitacion IS NOT NULL AND NOT (NEW.id_habitacion <=> OLD.id_habitacion) THEN
    SELECT fecha_ingreso, fecha_salida, estado INTO v_ingreso, v_salida, v_estado
      FROM reserva WHERE id_reserva = NEW.id_reserva;
    IF v_estado IN ('PENDIENTE', 'CONFIRMADA', 'EN_CURSO') THEN
      SELECT COUNT(*) INTO v_cruces
        FROM detalle_reserva d
        JOIN reserva r ON r.id_reserva = d.id_reserva
       WHERE d.id_habitacion = NEW.id_habitacion
         AND r.id_reserva <> NEW.id_reserva
         AND r.estado IN ('PENDIENTE', 'CONFIRMADA', 'EN_CURSO')
         AND r.fecha_ingreso < v_salida
         AND r.fecha_salida > v_ingreso;
      IF v_cruces > 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'HABITACION_NO_DISPONIBLE: la habitación ya está reservada en esas fechas';
      END IF;
    END IF;
  END IF;
END$$

CREATE TRIGGER trg_reserva_antitraslape_upd
BEFORE UPDATE ON reserva FOR EACH ROW
BEGIN
  DECLARE v_cruces INT DEFAULT 0;
  IF NEW.estado IN ('PENDIENTE', 'CONFIRMADA', 'EN_CURSO')
     AND (NEW.fecha_ingreso <> OLD.fecha_ingreso OR NEW.fecha_salida <> OLD.fecha_salida
          OR OLD.estado NOT IN ('PENDIENTE', 'CONFIRMADA', 'EN_CURSO')) THEN
    SELECT COUNT(*) INTO v_cruces
      FROM detalle_reserva d1
      JOIN detalle_reserva d2 ON d2.id_habitacion = d1.id_habitacion AND d2.id_reserva <> d1.id_reserva
      JOIN reserva r2 ON r2.id_reserva = d2.id_reserva
     WHERE d1.id_reserva = NEW.id_reserva
       AND d1.id_habitacion IS NOT NULL
       AND r2.estado IN ('PENDIENTE', 'CONFIRMADA', 'EN_CURSO')
       AND r2.fecha_ingreso < NEW.fecha_salida
       AND r2.fecha_salida > NEW.fecha_ingreso;
    IF v_cruces > 0 THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'HABITACION_NO_DISPONIBLE: las nuevas fechas se cruzan con otra reserva';
    END IF;
  END IF;
END$$

-- CU-14 paso 3: al registrar la cancelación, el disparador cambia la reserva a CANCELADA
CREATE TRIGGER trg_cancelacion_reserva
AFTER INSERT ON cancelacion FOR EACH ROW
BEGIN
  UPDATE reserva
     SET estado = 'CANCELADA', fecha_modificacion = NEW.fecha
   WHERE id_reserva = NEW.id_reserva;
END$$

CREATE TRIGGER trg_cancelacion_lista_espera
AFTER INSERT ON cancelacion FOR EACH ROW
BEGIN
  UPDATE lista_espera le
    JOIN reserva r ON r.id_reserva = NEW.id_reserva
     SET le.estado = 'AVISAR'
   WHERE le.estado = 'EN_ESPERA'
     AND le.fecha_ingreso < r.fecha_salida AND le.fecha_salida > r.fecha_ingreso
     AND le.id_categoria IN (SELECT d.id_categoria FROM detalle_reserva d WHERE d.id_reserva = NEW.id_reserva);
END$$

CREATE TRIGGER trg_habitacion_historial
AFTER UPDATE ON habitacion FOR EACH ROW
BEGIN
  IF NEW.estado <> OLD.estado THEN
    INSERT INTO historial_estado_habitacion (id_habitacion, estado_anterior, estado_nuevo, motivo, id_usuario)
    VALUES (NEW.id_habitacion, OLD.estado, NEW.estado, COALESCE(@motivo_estado, 'Cambio de estado'), @id_usuario);
  END IF;
END$$

CREATE TRIGGER trg_pago_bitacora
AFTER INSERT ON pago FOR EACH ROW
BEGIN
  IF @importando IS NULL THEN
    INSERT INTO bitacora (id_usuario, modulo, accion, descripcion, ip)
    SELECT NEW.id_usuario, 'Pagos', 'Registrar pago',
           CONCAT('Bs ', FORMAT(NEW.monto, 2), ' (', LOWER(NEW.concepto), ') en la reserva ', r.codigo, ' · registrado por disparador'),
           'BD'
      FROM reserva r WHERE r.id_reserva = NEW.id_reserva;
  END IF;
END$$

-- BORRADO LÓGICO: «Eliminar» marca eliminado = 1; la fila queda en la base y se puede restaurar
CREATE TRIGGER trg_pago_validar_eliminacion
BEFORE UPDATE ON pago FOR EACH ROW
BEGIN
  IF NEW.eliminado = 1 AND OLD.eliminado = 0
     AND (SELECT estado FROM reserva WHERE id_reserva = OLD.id_reserva) = 'FINALIZADA' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se elimina un pago de una reserva finalizada: ya fue cobrada y facturada.';
  END IF;
END$$

-- Auditoría: cada pago eliminado (o restaurado) queda en la bitácora con su monto
CREATE TRIGGER trg_pago_eliminado_bitacora
AFTER UPDATE ON pago FOR EACH ROW
BEGIN
  IF NEW.eliminado <> OLD.eliminado THEN
    INSERT INTO bitacora (id_usuario, modulo, accion, descripcion, ip)
    SELECT @id_usuario, 'Pagos', IF(NEW.eliminado = 1, 'Eliminar pago', 'Restaurar pago'),
           CONCAT('Bs ', FORMAT(OLD.monto, 2), ' (', LOWER(OLD.concepto), ') de la reserva ', r.codigo, ' · registrado por disparador'),
           'BD'
      FROM reserva r WHERE r.id_reserva = OLD.id_reserva;
  END IF;
END$$

-- Auditoría: huésped eliminado o restaurado
CREATE TRIGGER trg_huesped_eliminado_bitacora
AFTER UPDATE ON huesped FOR EACH ROW
BEGIN
  IF NEW.eliminado <> OLD.eliminado THEN
    INSERT INTO bitacora (id_usuario, modulo, accion, descripcion, ip)
    VALUES (@id_usuario, 'Huéspedes', IF(NEW.eliminado = 1, 'Eliminar huésped', 'Restaurar huésped'),
            LEFT(CONCAT(OLD.nombres, ' ', OLD.apellidos, ' (doc. ', OLD.nro_documento, ') · registrado por disparador'), 255), 'BD');
  END IF;
END$$

-- Nunca debe quedar el sistema sin un administrador activo (ni por él mismo ni por otro usuario)
CREATE TRIGGER trg_usuario_ultimo_admin
BEFORE UPDATE ON usuario FOR EACH ROW
BEGIN
  IF OLD.id_rol = 1 AND OLD.estado = 'ACTIVO' AND OLD.eliminado = 0
     AND (NEW.id_rol <> 1 OR NEW.estado <> 'ACTIVO' OR NEW.eliminado = 1)
     AND (SELECT COUNT(*) FROM usuario WHERE id_rol = 1 AND estado = 'ACTIVO' AND eliminado = 0 AND id_usuario <> OLD.id_usuario) = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Es el único administrador activo: no se puede eliminar, deshabilitar, bloquear ni quitarle el rol.';
  END IF;
END$$

-- Impiden el borrado físico (DELETE) aunque se intente desde phpMyAdmin
CREATE TRIGGER trg_cuenta_cliente_sin_borrado
BEFORE DELETE ON cuenta_cliente FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Borrado lógico: las cuentas de clientes no se borran de la base, se marcan como eliminadas (eliminado = 1).'$$

CREATE TRIGGER trg_empleado_sin_borrado
BEFORE DELETE ON empleado FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Borrado lógico: el personal no se borran de la base, se marcan como eliminados (eliminado = 1).'$$

CREATE TRIGGER trg_usuario_sin_borrado
BEFORE DELETE ON usuario FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Borrado lógico: las cuentas de usuario no se borran de la base, se marcan como eliminados (eliminado = 1).'$$

CREATE TRIGGER trg_huesped_sin_borrado
BEFORE DELETE ON huesped FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Borrado lógico: los huéspedes no se borran de la base, se marcan como eliminados (eliminado = 1).'$$

CREATE TRIGGER trg_categoria_habitacion_sin_borrado
BEFORE DELETE ON categoria_habitacion FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Borrado lógico: las categorías no se borran de la base, se marcan como eliminados (eliminado = 1).'$$

CREATE TRIGGER trg_habitacion_sin_borrado
BEFORE DELETE ON habitacion FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Borrado lógico: las habitaciones no se borran de la base, se marcan como eliminados (eliminado = 1).'$$

CREATE TRIGGER trg_pago_sin_borrado
BEFORE DELETE ON pago FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Borrado lógico: los pagos no se borran de la base, se marcan como eliminados (eliminado = 1).'$$

CREATE TRIGGER trg_temporada_sin_borrado
BEFORE DELETE ON temporada FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Borrado lógico: las temporadas no se borran de la base, se marcan como eliminados (eliminado = 1).'$$

CREATE TRIGGER trg_solicitud_reserva_sin_borrado
BEFORE DELETE ON solicitud_reserva FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Borrado lógico: las solicitudes web no se borran de la base, se marcan como eliminados (eliminado = 1).'$$

CREATE TRIGGER trg_lista_espera_sin_borrado
BEFORE DELETE ON lista_espera FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Borrado lógico: la lista de espera no se borran de la base, se marcan como eliminados (eliminado = 1).'$$

CREATE TRIGGER trg_mensaje_contacto_sin_borrado
BEFORE DELETE ON mensaje_contacto FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Borrado lógico: los mensajes no se borran de la base, se marcan como eliminados (eliminado = 1).'$$

-- Una factura no se elimina: si tiene un error se anula
CREATE TRIGGER trg_factura_no_eliminar
BEFORE DELETE ON factura FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las facturas no se eliminan: si tienen un error se anulan y se emite otra.';
END$$

CREATE TRIGGER trg_factura_proteger
BEFORE UPDATE ON factura FOR EACH ROW
BEGIN
  IF OLD.estado = 'ANULADA' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La factura está anulada y no se puede modificar.';
  END IF;
  IF NOT (NEW.numero <=> OLD.numero AND NEW.id_reserva <=> OLD.id_reserva AND NEW.nit_ci <=> OLD.nit_ci
          AND NEW.razon_social <=> OLD.razon_social AND NEW.fecha_emision <=> OLD.fecha_emision) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los datos de una factura emitida no se modifican: anúlela y emita otra.';
  END IF;
END$$

-- Auditoría de la anulación de facturas
CREATE TRIGGER trg_factura_anulada_bitacora
AFTER UPDATE ON factura FOR EACH ROW
BEGIN
  IF OLD.estado = 'VIGENTE' AND NEW.estado = 'ANULADA' AND @importando IS NULL THEN
    INSERT INTO bitacora (id_usuario, modulo, accion, descripcion, ip)
    VALUES (@id_usuario, 'Facturas', 'Anular factura',
            LEFT(CONCAT('Factura ', NEW.numero, ' anulada: ', COALESCE(NEW.motivo_anulacion, ''), ' · registrado por disparador'), 255), 'BD');
  END IF;
END$$

DELIMITER ;

-- PROCEDIMIENTOS ALMACENADOS
DELIMITER $$

-- CU-17: calcula y guarda los conteos del mes; devuelve las tasas (vw_tasa_historica)
CREATE PROCEDURE sp_calcular_tasa_mensual(IN p_anio SMALLINT UNSIGNED, IN p_mes TINYINT UNSIGNED)
BEGIN
  DECLARE v_inicio DATE;
  DECLARE v_total INT DEFAULT 0;
  DECLARE v_cancelaciones INT DEFAULT 0;
  DECLARE v_no_show INT DEFAULT 0;
  IF p_mes NOT BETWEEN 1 AND 12 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El mes debe estar entre 1 y 12.';
  END IF;
  SET v_inicio = MAKEDATE(p_anio, 1) + INTERVAL (p_mes - 1) MONTH;
  SELECT COUNT(*), COALESCE(SUM(estado = 'CANCELADA'), 0), COALESCE(SUM(estado = 'NO_SHOW'), 0)
    INTO v_total, v_cancelaciones, v_no_show
    FROM reserva
   WHERE fecha_ingreso >= v_inicio AND fecha_ingreso < v_inicio + INTERVAL 1 MONTH;
  -- Flujo 2a: sin reservas en el mes no se calcula
  IF v_total > 0 THEN
    INSERT INTO tasa_historica (anio, mes, total_reservas, cancelaciones, no_show, fecha_calculo)
    VALUES (p_anio, p_mes, v_total, v_cancelaciones, v_no_show, NOW())
    ON DUPLICATE KEY UPDATE total_reservas = VALUES(total_reservas), cancelaciones = VALUES(cancelaciones),
                            no_show = VALUES(no_show), fecha_calculo = NOW();
  END IF;
  SELECT anio, mes, total_reservas, cancelaciones, no_show, tasa_cancelacion, tasa_no_show
    FROM vw_tasa_historica
   WHERE anio = p_anio AND mes = p_mes AND v_total > 0;
END$$

CREATE PROCEDURE sp_cambiar_estado_habitacion(
  IN p_id_habitacion INT UNSIGNED, IN p_estado VARCHAR(20), IN p_motivo VARCHAR(255),
  IN p_id_usuario INT UNSIGNED, IN p_desde_recepcion TINYINT)
BEGIN
  DECLARE v_actual VARCHAR(20);
  DECLARE v_numero VARCHAR(10);
  DECLARE v_alojados INT DEFAULT 0;
  DECLARE v_mensaje VARCHAR(255);
  IF p_estado NOT IN ('DISPONIBLE', 'OCUPADA', 'LIMPIEZA', 'MANTENIMIENTO') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seleccione un estado válido.';
  END IF;
  SELECT estado, numero INTO v_actual, v_numero FROM habitacion WHERE id_habitacion = p_id_habitacion FOR UPDATE;
  IF v_actual IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La habitación no existe.';
  END IF;
  IF v_actual = p_estado THEN
    SELECT 0 AS cambiado;
  ELSE
    IF p_desde_recepcion = 0 AND v_actual = 'OCUPADA' THEN
      SELECT COUNT(*) INTO v_alojados
        FROM detalle_reserva d JOIN reserva r ON r.id_reserva = d.id_reserva
       WHERE d.id_habitacion = p_id_habitacion AND r.estado = 'EN_CURSO';
      IF v_alojados > 0 THEN
        SET v_mensaje = CONCAT('La habitación ', v_numero, ' tiene un huésped alojado. Registre primero su check-out.');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_mensaje;
      END IF;
    END IF;
    SET @motivo_estado = p_motivo, @id_usuario = p_id_usuario;
    UPDATE habitacion SET estado = p_estado WHERE id_habitacion = p_id_habitacion;
    SET @motivo_estado = NULL;
    SELECT 1 AS cambiado;
  END IF;
END$$

CREATE PROCEDURE sp_registrar_pago(
  IN p_id_reserva INT UNSIGNED, IN p_id_metodo TINYINT UNSIGNED, IN p_concepto VARCHAR(20),
  IN p_monto DECIMAL(10,2), IN p_referencia VARCHAR(80), IN p_id_usuario INT UNSIGNED,
  IN p_moneda CHAR(3), IN p_monto_moneda DECIMAL(10,2), IN p_tipo_cambio DECIMAL(8,4))
BEGIN
  DECLARE v_estado VARCHAR(20);
  DECLARE v_saldo DECIMAL(12,2);
  DECLARE v_metodo_activo TINYINT;
  DECLARE v_requiere_ref TINYINT;
  DECLARE v_mensaje VARCHAR(255);
  SELECT estado INTO v_estado FROM reserva WHERE id_reserva = p_id_reserva FOR UPDATE;
  IF v_estado IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La reserva no existe.';
  END IF;
  IF v_estado IN ('CANCELADA', 'FINALIZADA') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se registran pagos en reservas canceladas o finalizadas.';
  END IF;
  IF p_monto IS NULL OR p_monto <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El monto debe ser mayor a cero.';
  END IF;
  IF p_concepto NOT IN ('ANTICIPO', 'HOSPEDAJE', 'CONSUMO', 'PENALIDAD') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Concepto de pago no válido.';
  END IF;
  SET v_saldo = fn_monto_reserva(p_id_reserva) + fn_consumos_reserva(p_id_reserva) - fn_pagado_reserva(p_id_reserva);
  IF p_monto > v_saldo + 0.001 THEN
    SET v_mensaje = CONCAT('El monto supera el saldo pendiente (Bs ', FORMAT(GREATEST(v_saldo, 0), 2), ').');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_mensaje;
  END IF;
  SELECT estado, requiere_referencia INTO v_metodo_activo, v_requiere_ref FROM metodo_pago WHERE id_metodo_pago = p_id_metodo;
  IF v_metodo_activo IS NULL OR v_metodo_activo = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Seleccione un método de pago válido.';
  END IF;
  IF v_requiere_ref = 1 AND (p_referencia IS NULL OR TRIM(p_referencia) = '') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Este método de pago requiere el número de referencia.';
  END IF;
  -- Pago en dólares: el monto en Bs debe ser el monto en USD por el tipo de cambio
  IF COALESCE(p_moneda, 'BOB') NOT IN ('BOB', 'USD') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Moneda no válida: solo bolivianos (BOB) o dólares (USD).';
  END IF;
  IF p_moneda = 'USD' AND (p_tipo_cambio IS NULL OR p_tipo_cambio <= 0 OR p_monto_moneda IS NULL OR p_monto_moneda <= 0
                           OR ABS(ROUND(p_monto_moneda * p_tipo_cambio, 2) - p_monto) > 0.01) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El monto en bolivianos no coincide con el monto en dólares por el tipo de cambio.';
  END IF;
  INSERT INTO pago (id_reserva, id_metodo_pago, concepto, monto, referencia, moneda, monto_moneda, tipo_cambio, id_usuario)
  VALUES (p_id_reserva, p_id_metodo, p_concepto, ROUND(p_monto, 2), NULLIF(TRIM(p_referencia), ''),
          COALESCE(p_moneda, 'BOB'), IF(p_moneda = 'USD', p_monto_moneda, NULL), IF(p_moneda = 'USD', p_tipo_cambio, NULL), p_id_usuario);
  SELECT LAST_INSERT_ID() AS id_pago;
END$$

CREATE PROCEDURE sp_emitir_factura(
  IN p_id_reserva INT UNSIGNED, IN p_nit_ci VARCHAR(20), IN p_razon_social VARCHAR(120), IN p_id_usuario INT UNSIGNED)
BEGIN
  DECLARE v_estado VARCHAR(20);
  DECLARE v_id INT UNSIGNED;
  DECLARE v_numero VARCHAR(20);
  SELECT estado INTO v_estado FROM reserva WHERE id_reserva = p_id_reserva FOR UPDATE;
  IF v_estado IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La reserva no existe.';
  END IF;
  IF v_estado <> 'FINALIZADA' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se factura una reserva finalizada (después del check-out).';
  END IF;
  IF EXISTS (SELECT 1 FROM factura WHERE id_reserva = p_id_reserva AND estado = 'VIGENTE') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La reserva ya tiene una factura vigente. Anúlela para emitir otra.';
  END IF;
  IF p_nit_ci IS NULL OR TRIM(p_nit_ci) NOT REGEXP '^[0-9A-Za-z-]{1,20}$' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ingrese el NIT o CI del cliente (solo números, letras o guion).';
  END IF;
  IF p_razon_social IS NULL OR CHAR_LENGTH(TRIM(p_razon_social)) < 2 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ingrese la razón social o el nombre del cliente.';
  END IF;
  -- Numeración correlativa a partir del último número emitido (sin saltos)
  SELECT CONCAT('FAC-', LPAD(COALESCE(MAX(CAST(SUBSTRING(numero, 5) AS UNSIGNED)), 0) + 1, 6, '0')) INTO v_numero FROM factura;
  INSERT INTO factura (numero, id_reserva, nit_ci, razon_social, id_usuario)
  VALUES (v_numero, p_id_reserva, UPPER(TRIM(p_nit_ci)), TRIM(p_razon_social), p_id_usuario);
  SET v_id = LAST_INSERT_ID();
  -- Hospedaje: una línea por habitación
  INSERT INTO detalle_factura (id_factura, concepto, cantidad, precio_unitario)
  SELECT v_id,
         CONCAT('Hospedaje ', c.nombre, ' · hab. ', COALESCE(h.numero, 's/n'), ' · ',
                DATEDIFF(r.fecha_salida, r.fecha_ingreso), ' noche(s) del ', DATE_FORMAT(r.fecha_ingreso, '%d/%m/%Y')),
         1, d.subtotal
    FROM detalle_reserva d
    JOIN reserva r ON r.id_reserva = d.id_reserva
    JOIN categoria_habitacion c ON c.id_categoria = d.id_categoria
    LEFT JOIN habitacion h ON h.id_habitacion = d.id_habitacion
   WHERE d.id_reserva = p_id_reserva;
  -- Consumos de la estadía
  INSERT INTO detalle_factura (id_factura, concepto, cantidad, precio_unitario)
  SELECT v_id, concepto, cantidad, precio_unitario FROM consumo WHERE id_reserva = p_id_reserva;
  SELECT id_factura, numero, fn_total_factura(id_factura) AS total FROM factura WHERE id_factura = v_id;
END$$

-- Borrado lógico de un huésped registrado por error (solo si no tiene reservas)
CREATE PROCEDURE sp_eliminar_huesped(IN p_id_huesped INT UNSIGNED, IN p_id_usuario INT UNSIGNED)
BEGIN
  DECLARE v_existe INT DEFAULT 0;
  DECLARE v_reservas INT DEFAULT 0;
  DECLARE v_mensaje VARCHAR(255);
  SELECT COUNT(*) INTO v_existe FROM huesped WHERE id_huesped = p_id_huesped AND eliminado = 0;
  IF v_existe = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El huésped no existe.';
  END IF;
  SELECT COUNT(*) INTO v_reservas FROM reserva WHERE id_huesped = p_id_huesped;
  IF v_reservas > 0 THEN
    SET v_mensaje = CONCAT('El huésped tiene ', v_reservas, ' reserva(s) en su historial y no puede eliminarse. Solo se eliminan huéspedes registrados por error, sin reservas.');
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_mensaje;
  END IF;
  SET @id_usuario = p_id_usuario;
  UPDATE huesped SET eliminado = 1, fecha_eliminacion = NOW() WHERE id_huesped = p_id_huesped;
  SELECT ROW_COUNT() AS eliminados;
END$$

-- Borrado lógico de un pago registrado por error
CREATE PROCEDURE sp_eliminar_pago(IN p_id_pago INT UNSIGNED, IN p_id_usuario INT UNSIGNED)
BEGIN
  DECLARE v_reserva INT UNSIGNED;
  SELECT id_reserva INTO v_reserva FROM pago WHERE id_pago = p_id_pago AND eliminado = 0;
  IF v_reserva IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El pago no existe.';
  END IF;
  SET @id_usuario = p_id_usuario;
  UPDATE pago SET eliminado = 1, fecha_eliminacion = NOW() WHERE id_pago = p_id_pago;
  SELECT v_reserva AS id_reserva;
END$$

-- Borrado lógico general: p_restaurar = 0 elimina, 1 restaura (solo tablas permitidas)
CREATE PROCEDURE sp_borrado_logico(IN p_tabla VARCHAR(40), IN p_id INT UNSIGNED, IN p_restaurar TINYINT, IN p_id_usuario INT UNSIGNED)
BEGIN
  DECLARE v_clave VARCHAR(40);
  SET v_clave = CASE p_tabla
    WHEN 'empleado' THEN 'id_empleado'           WHEN 'usuario' THEN 'id_usuario'
    WHEN 'huesped' THEN 'id_huesped'             WHEN 'categoria_habitacion' THEN 'id_categoria'
    WHEN 'habitacion' THEN 'id_habitacion'       WHEN 'pago' THEN 'id_pago'
    WHEN 'temporada' THEN 'id_temporada'         WHEN 'solicitud_reserva' THEN 'id_solicitud'
    WHEN 'lista_espera' THEN 'id_espera'         WHEN 'mensaje_contacto' THEN 'id_mensaje'
    WHEN 'cuenta_cliente' THEN 'id_cuenta'
    ELSE NULL END;
  IF v_clave IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Esa tabla no admite borrado lógico.';
  END IF;
  SET @id_usuario = p_id_usuario;
  SET @bl_nuevo = IF(p_restaurar = 1, 0, 1);
  SET @bl_antes = IF(p_restaurar = 1, 1, 0);
  SET @bl_id = p_id;
  SET @bl_sql = CONCAT('UPDATE ', p_tabla, ' SET eliminado = ?, fecha_eliminacion = ',
                       IF(p_restaurar = 1, 'NULL', 'NOW()'), ' WHERE ', v_clave, ' = ? AND eliminado = ?');
  PREPARE st FROM @bl_sql;
  EXECUTE st USING @bl_nuevo, @bl_id, @bl_antes;
  SET @bl_filas = ROW_COUNT();
  DEALLOCATE PREPARE st;
  IF @bl_filas = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El registro no existe o ya estaba en ese estado.';
  END IF;
  SELECT @bl_filas AS afectados;
END$$

-- Anula una factura vigente indicando el motivo (la bitácora la escribe un disparador)
CREATE PROCEDURE sp_anular_factura(IN p_id_factura INT UNSIGNED, IN p_motivo VARCHAR(255), IN p_id_usuario INT UNSIGNED)
BEGIN
  DECLARE v_estado VARCHAR(20);
  SELECT estado INTO v_estado FROM factura WHERE id_factura = p_id_factura FOR UPDATE;
  IF v_estado IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La factura no existe.';
  END IF;
  IF v_estado = 'ANULADA' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La factura ya está anulada.';
  END IF;
  IF p_motivo IS NULL OR CHAR_LENGTH(TRIM(p_motivo)) < 5 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Indique el motivo de la anulación (mínimo 5 caracteres).';
  END IF;
  SET @id_usuario = p_id_usuario;
  UPDATE factura SET estado = 'ANULADA', motivo_anulacion = TRIM(p_motivo), fecha_anulacion = NOW()
   WHERE id_factura = p_id_factura;
  SELECT id_factura, numero FROM factura WHERE id_factura = p_id_factura;
END$$

DELIMITER ;

-- CATÁLOGOS BASE
INSERT INTO rol (id_rol, nombre, descripcion) VALUES
 (1, 'Administrador', 'Gestiona todo el sistema: personal, cuentas, inventario, tarifas y parámetros.'),
 (2, 'Recepcionista', 'Opera huéspedes, reservas, check-in/check-out y el estado de las habitaciones.'),
 (3, 'Gerente',       'Consulta el dashboard, los reportes, la política de sobreventa y las tarifas.');

INSERT INTO cargo (id_cargo, nombre) VALUES
 (1, 'Gerente General'), (2, 'Administrador(a)'), (3, 'Contador(a)'), (4, 'Recepcionista'),
 (5, 'Jefe(a) de Recepción'), (6, 'Camarera de piso'), (7, 'Técnico de mantenimiento');

INSERT INTO tipo_documento (id_tipo_documento, nombre, sigla) VALUES
 (1, 'Cédula de Identidad', 'CI'), (2, 'Pasaporte', 'PAS'), (3, 'DNI extranjero', 'DNI');

-- Bolivia debe ser el país 1 (las vistas lo usan para mostrar «ciudad» sin el país)
-- Código telefónico y cantidad de dígitos válidos del número (sin el código) para validar teléfonos
INSERT INTO pais (id_pais, nombre, gentilicio, prefijo_telefono, digitos_min, digitos_max) VALUES
 (1, 'Bolivia', 'Boliviana', '+591', 8, 8), (2, 'Perú', 'Peruana', '+51', 8, 9), (3, 'Argentina', 'Argentina', '+54', 10, 11),
 (4, 'Chile', 'Chilena', '+56', 9, 9), (5, 'Brasil', 'Brasileña', '+55', 10, 11), (6, 'España', 'Española', '+34', 9, 9),
 (7, 'Francia', 'Francesa', '+33', 9, 9), (8, 'Alemania', 'Alemana', '+49', 7, 12), (9, 'Estados Unidos', 'Estadounidense', '+1', 10, 10),
 (10, 'Colombia', 'Colombiana', '+57', 10, 10), (11, 'México', 'Mexicana', '+52', 10, 10), (12, 'Ecuador', 'Ecuatoriana', '+593', 8, 9),
 (13, 'Paraguay', 'Paraguaya', '+595', 7, 9), (14, 'Uruguay', 'Uruguaya', '+598', 8, 8), (15, 'Venezuela', 'Venezolana', '+58', 10, 10),
 (16, 'Italia', 'Italiana', '+39', 9, 11), (17, 'Reino Unido', 'Británica', '+44', 10, 10), (18, 'Países Bajos', 'Neerlandesa', '+31', 9, 9),
 (19, 'Suiza', 'Suiza', '+41', 9, 9), (20, 'Canadá', 'Canadiense', '+1', 10, 10), (21, 'China', 'China', '+86', 10, 11),
 (22, 'Japón', 'Japonesa', '+81', 9, 10), (23, 'Corea del Sur', 'Surcoreana', '+82', 9, 10), (24, 'Israel', 'Israelí', '+972', 8, 9),
 (25, 'Australia', 'Australiana', '+61', 9, 9), (26, 'Portugal', 'Portuguesa', '+351', 9, 9), (27, 'Panamá', 'Panameña', '+507', 7, 8),
 (28, 'Costa Rica', 'Costarricense', '+506', 8, 8), (29, 'Cuba', 'Cubana', '+53', 8, 8), (30, 'República Dominicana', 'Dominicana', '+1', 10, 10),
 (31, 'Guatemala', 'Guatemalteca', '+502', 8, 8), (32, 'Honduras', 'Hondureña', '+504', 8, 8), (33, 'El Salvador', 'Salvadoreña', '+503', 8, 8),
 (34, 'Nicaragua', 'Nicaragüense', '+505', 8, 8), (35, 'Bélgica', 'Belga', '+32', 8, 9), (36, 'Austria', 'Austriaca', '+43', 7, 13),
 (37, 'Suecia', 'Sueca', '+46', 7, 10), (38, 'Noruega', 'Noruega', '+47', 8, 8), (39, 'Dinamarca', 'Danesa', '+45', 8, 8),
 (40, 'Irlanda', 'Irlandesa', '+353', 7, 9), (41, 'Polonia', 'Polaca', '+48', 9, 9), (42, 'Rusia', 'Rusa', '+7', 10, 10),
 (43, 'India', 'India', '+91', 10, 10), (44, 'Turquía', 'Turca', '+90', 10, 10), (45, 'Nueva Zelanda', 'Neozelandesa', '+64', 8, 10),
 (46, 'Sudáfrica', 'Sudafricana', '+27', 9, 9), (47, 'Grecia', 'Griega', '+30', 10, 10), (48, 'Finlandia', 'Finlandesa', '+358', 6, 10);

INSERT INTO canal_reserva (id_canal, nombre, icono) VALUES
 (1, 'Presencial', 'bi-person-badge'), (2, 'Teléfono', 'bi-telephone'), (3, 'WhatsApp', 'bi-whatsapp'),
 (4, 'Sitio web', 'bi-globe2'), (5, 'Booking.com', 'bi-buildings'), (6, 'Agencia de viajes', 'bi-briefcase');

INSERT INTO metodo_pago (id_metodo_pago, nombre, requiere_referencia) VALUES
 (1, 'Efectivo', 0), (2, 'QR Simple', 1), (3, 'Tarjeta de débito/crédito', 1), (4, 'Transferencia bancaria', 1);

INSERT INTO configuracion (clave, valor, descripcion) VALUES
 ('hotel_nombre',      'Hotel Elegance', 'Nombre comercial'),
 ('hotel_razon_social','Hotel Elegance S.R.L.', 'Razón social'),
 ('hotel_nit',         '1029384021', 'NIT'),
 ('hotel_direccion',   'Av. Saavedra Díaz Romero N.º 1845, zona Miraflores', 'Dirección'),
 ('hotel_ciudad',      'La Paz, Bolivia', 'Ciudad'),
 ('hotel_telefono',    '+591 2 222 1845', 'Teléfono de recepción'),
 ('hotel_whatsapp',    '+591 712 18450', 'WhatsApp'),
 ('hotel_correo',      'reservas@hotelelegance.bo', 'Correo de reservas'),
 ('hora_checkin',      '14:00', 'Hora de check-in'),
 ('hora_checkout',     '12:00', 'Hora de check-out'),
 ('anticipo_porcentaje','30', 'Porcentaje sugerido de anticipo'),
 ('tarifa_meta_ocupacion','70', 'Ocupación objetivo (%) para la tarifa sugerida'),
 ('tarifa_sensibilidad','0.80', 'Sensibilidad α del factor de ajuste de tarifa'),
 ('tarifa_factor_min', '0.85', 'Factor mínimo de ajuste'),
 ('tarifa_factor_max', '1.40', 'Factor máximo de ajuste'),
 ('tc_modo',           'automatico', 'Tipo de cambio: automatico (Banco Central de Bolivia) o manual'),
 ('tc_manual',         '11.90', 'Tipo de cambio manual (Bs por 1 USD); también se usa si no hay internet');

-- Dato inicial del tipo de cambio por si el equipo no tiene internet (el sistema consulta el BCB cada día)
INSERT INTO tipo_cambio (fecha, moneda, valor, fuente) VALUES (CURDATE() - INTERVAL 1 DAY, 'USD', 11.9000, 'Banco Central de Bolivia (dato inicial de la instalación)');

INSERT INTO configuracion_sobreventa (umbral_ocupacion, costo_reubicacion, max_reservas_extra, meses_historial, incluir_cancelaciones, vigente)
VALUES (90.00, 650.00, 3, 12, 0, 1);

SET FOREIGN_KEY_CHECKS = 1;
