-- Crear base de datos
CREATE DATABASE IF NOT EXISTS biblioteca_db;
USE biblioteca_db;

-- Tabla de usuarios
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    telefono VARCHAR(20),
    tipo ENUM('estudiante', 'profesor', 'administrativo') NOT NULL,
    estado ENUM('activo', 'inactivo') DEFAULT 'activo',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de libros
CREATE TABLE IF NOT EXISTS libros (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(255) NOT NULL,
    autor VARCHAR(255) NOT NULL,
    isbn VARCHAR(20) UNIQUE,
    categoria VARCHAR(100),
    estado ENUM('disponible', 'prestado', 'mantenimiento') DEFAULT 'disponible',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de préstamos
CREATE TABLE IF NOT EXISTS prestamos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    libro_id INT NOT NULL,
    usuario_id INT NOT NULL,
    fecha_prestamo DATE NOT NULL,
    fecha_devolucion_prevista DATE NOT NULL,
    fecha_devolucion_real DATE NULL,
    estado ENUM('activo', 'devuelto', 'vencido') DEFAULT 'activo',
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (libro_id) REFERENCES libros(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- Insertar datos de ejemplo
INSERT INTO usuarios (nombre, email, telefono, tipo, estado) VALUES
('María González', 'maria.gonzalez@email.com', '555-0101', 'estudiante', 'activo'),
('Carlos López', 'carlos.lopez@email.com', '555-0102', 'profesor', 'activo'),
('Ana Martínez', 'ana.martinez@email.com', '555-0103', 'administrativo', 'activo'),
('Pedro Sánchez', 'pedro.sanchez@email.com', '555-0104', 'estudiante', 'activo'),
('Laura Rodríguez', 'laura.rodriguez@email.com', '555-0105', 'profesor', 'activo');

INSERT INTO libros (titulo, autor, isbn, categoria, estado) VALUES
('Cien años de soledad', 'Gabriel García Márquez', '978-3-16-148410-0', 'Novela', 'disponible'),
('El Quijote', 'Miguel de Cervantes', '978-84-376-0494-7', 'Novela', 'disponible'),
('1984', 'George Orwell', '978-0-452-28423-4', 'Distopía', 'disponible'),
('La sombra del viento', 'Carlos Ruiz Zafón', '978-84-9759-742-7', 'Misterio', 'disponible'),
('El código Da Vinci', 'Dan Brown', '978-0-385-50420-5', 'Thriller', 'disponible'),
('Harry Potter y la piedra filosofal', 'J.K. Rowling', '978-84-9838-001-1', 'Fantasía', 'disponible'),
('El principito', 'Antoine de Saint-Exupéry', '978-2-07-061275-8', 'Infantil', 'disponible'),
('Donde el corazón te lleve', 'Susanna Tamaro', '978-84-204-4888-5', 'Drama', 'disponible');

INSERT INTO prestamos (libro_id, usuario_id, fecha_prestamo, fecha_devolucion_prevista, estado) VALUES
(3, 1, '2024-01-15', '2024-01-30', 'devuelto'),
(5, 2, '2024-01-20', '2024-02-04', 'activo'),
(7, 4, '2024-01-25', '2024-02-09', 'activo');
