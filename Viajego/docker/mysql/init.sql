-- La base de datos 'viajego_db' es creada por la variable MYSQL_DATABASE en docker-compose.yml

-- 1. TABLAS DE USUARIOS
USE viajego_db;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. TABLAS DE VUELOS (ACTUALIZADO)
DROP TABLE IF EXISTS vuelos; 

CREATE TABLE vuelos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo_vuelo VARCHAR(10) NOT NULL UNIQUE,
    origen_iata VARCHAR(3) NOT NULL,
    destino_iata VARCHAR(3) NOT NULL,
    fecha_salida DATETIME NOT NULL,
    precio DECIMAL(10, 2) NOT NULL,
    asientos_disponibles INT NOT NULL,
    -- NUEVOS CAMPOS AÑADIDOS
    aerolinea VARCHAR(100) NOT NULL,
    clase_base VARCHAR(50) NOT NULL,
    servicios_a_bordo VARCHAR(255)
);

-- INSERCIÓN DE DATOS DE PRUEBA (VUELOS) - 6 Vuelos con 2 Aerolíneas
INSERT INTO vuelos (codigo_vuelo, origen_iata, destino_iata, fecha_salida, precio, asientos_disponibles, aerolinea, clase_base, servicios_a_bordo) VALUES
('GO101', 'MEX', 'CUN', '2026-03-10 10:00:00', 2500.50, 150, 'Aerovía México', 'Económica', 'Maleta 10kg, WiFi'),
('GO102', 'MTY', 'CUN', '2026-03-10 14:30:00', 2800.00, 80, 'Aerovía México', 'Económica', 'Maleta 10kg'),
('Y4305', 'CUN', 'MEX', '2026-03-25 18:00:00', 1850.00, 120, 'Volarexpress', 'Económica', 'Asiento Estándar'),
('AM890', 'JAL', 'LAX', '2026-04-05 08:00:00', 4500.99, 50, 'Aerovía México', 'Premium', 'Maleta 25kg, Comida, Entretenimiento'),
('VIV202', 'MEX', 'HUX', '2026-03-20 18:00:00', 1800.00, 100, 'Volarexpress', 'Básica', 'Asiento Estándar'),
('Y4550', 'MID', 'CUN', '2026-05-01 12:00:00', 1500.00, 60, 'Volarexpress', 'Económica', 'Maleta 10kg, WiFi');


-- 3. TABLAS DE HOTELES
DROP TABLE IF EXISTS hoteles; 

CREATE TABLE hoteles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    ciudad VARCHAR(100) NOT NULL,
    estrellas INT NOT NULL,
    descripcion TEXT,
    precio_noche DECIMAL(10, 2) NOT NULL,
    disponibilidad BOOLEAN NOT NULL DEFAULT TRUE,
    servicios VARCHAR(255) NOT NULL,
    agencia VARCHAR(100) NOT NULL
);

-- INSERCIÓN DE DATOS DE PRUEBA (HOTELES)
INSERT INTO hoteles (nombre, ciudad, estrellas, precio_noche, servicios, agencia) VALUES
('Grand Oasis Cancún', 'Cancún', 5, 3500.00, 'Alberca, Wifi, Servicio de Comida', 'Sol Caribe Vacations'),
('Hotel Riu Plaza Guadalajara', 'Guadalajara', 4, 1800.50, 'Wifi, Estacionamiento, Servicio de Comida', 'Aventura Tours'),
('The Reef Marina Huatulco', 'Huatulco', 4, 2200.00, 'Alberca, Wifi, Servicio de Comida', 'Sol Caribe Vacations'),
('Hyatt Regency Ciudad de México', 'Ciudad de México', 5, 4100.00, 'Wifi, Servicio de Comida, Estacionamiento', 'Aventura Tours'),
('Fiesta Americana Cozumel', 'Cozumel', 4, 3150.00, 'Alberca, Wifi, Servicio de Comida', 'Sol Caribe Vacations'),
('Hotel Morales Histórico', 'Guadalajara', 3, 1250.00, 'Wifi, Estacionamiento', 'Aventura Tours');

-- 4. OTRAS TABLAS INICIALES (AUTOBUSES)
CREATE TABLE IF NOT EXISTS rutas_autobus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    origen VARCHAR(100) NOT NULL,
    destino VARCHAR(100) NOT NULL,
    precio DECIMAL(10, 2) NOT NULL
);

-- 5. TABLA DE RESERVAS
CREATE TABLE IF NOT EXISTS reservas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    reservation_code VARCHAR(50) NOT NULL UNIQUE,
    hotel_name VARCHAR(255) NOT NULL,
    agency VARCHAR(100) NOT NULL,
    date_start DATE NOT NULL,
    date_end DATE NOT NULL,
    room_type VARCHAR(100) NOT NULL,
    meal_plan VARCHAR(100) NOT NULL,
    total_price DECIMAL(10, 2) NOT NULL,
    status VARCHAR(50) NOT NULL,
    pdf_filename VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES usuarios(id)
);

-- 6. PERMISOS
FLUSH PRIVILEGES;