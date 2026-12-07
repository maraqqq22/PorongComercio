-- =====================================================
-- PorongComercio
-- Funcionalidad: Idioma / traducciones del contenido de la BBDD
-- Descripción: Tablas donde se guardan las traducciones de productos
--              y categorías (se rellenan solas desde idioma.php).
--              No modifica ninguna tabla existente.
-- Nota:        Sin claves foráneas a propósito, para que no falle
--              si 'productos' o 'categorias' tienen otro tipo de id.
-- =====================================================

-- 1. Traducciones de productos (una fila por producto e idioma)
CREATE TABLE IF NOT EXISTS productos_traducciones (
    id_producto INT NOT NULL,
    idioma CHAR(2) NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT NULL,
    PRIMARY KEY (id_producto, idioma)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Traducciones de categorías (una fila por categoría e idioma)
CREATE TABLE IF NOT EXISTS categorias_traducciones (
    id_categoria INT NOT NULL,
    idioma CHAR(2) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    PRIMARY KEY (id_categoria, idioma)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Categorías iniciales en inglés (se buscan por nombre, no por id).
--    Si 'categorias' está vacía, estas líneas simplemente no insertan nada.
INSERT IGNORE INTO categorias_traducciones (id_categoria, idioma, nombre)
SELECT id, 'en', 'Electronics' FROM categorias WHERE nombre = 'Electrónica';

INSERT IGNORE INTO categorias_traducciones (id_categoria, idioma, nombre)
SELECT id, 'en', 'Peripherals' FROM categorias WHERE nombre = 'Periféricos';

INSERT IGNORE INTO categorias_traducciones (id_categoria, idioma, nombre)
SELECT id, 'en', 'Accessories' FROM categorias WHERE nombre = 'Accesorios';

INSERT IGNORE INTO categorias_traducciones (id_categoria, idioma, nombre)
SELECT id, 'en', 'Office' FROM categorias WHERE nombre = 'Oficina';