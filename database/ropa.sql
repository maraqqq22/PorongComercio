-- =====================================================
-- PorongComercio
-- Funcionalidad: Catálogo de ropa con imágenes
-- Descripción:
--   1. Añade la columna `imagen` a `productos`.
--   2. Convierte los 4 productos de prueba (ids 1 a 4) en ropa real,
--      conservando sus ids para no romper carritos ni pedidos.
--   3. Crea las categorías de ropa y los productos nuevos.
--   4. Relaciona cada producto con su categoría.
--   5. Elimina las categorías y productos de tecnología antiguos.
--
-- Requisitos: tener importados usuarios, productos y categorias.
-- Se puede ejecutar varias veces sin duplicar datos.
-- Pensado para MariaDB (XAMPP).
--
-- Las imágenes se guardan en assets/img/productos/. La columna
-- `imagen` solo contiene el nombre del archivo (rop-001.jpg, ...).
-- =====================================================

SET NAMES utf8mb4;


-- 1. Columna para la imagen del producto
ALTER TABLE `productos`
    ADD COLUMN IF NOT EXISTS `imagen` varchar(255) DEFAULT NULL AFTER `valoracion`;


-- 2. Convertir los productos de prueba en ropa real (mismos ids)
UPDATE `productos`
SET `referencia` = CASE `referencia`
        WHEN 'zapas _chulas'    THEN 'ROP-014'
        WHEN 'pantacas_chulos'  THEN 'ROP-006'
        WHEN 'peluca_chula'     THEN 'ROP-017'
        WHEN 'camisa_elegante'  THEN 'ROP-005'
    END
WHERE `referencia` IN ('zapas _chulas', 'pantacas_chulos', 'peluca_chula', 'camisa_elegante');


-- 3. Catálogo: inserta los productos y actualiza los que ya existan
--    (la referencia es única, así que no se duplican al repetir el script)
INSERT INTO `productos`
    (`referencia`, `nombre`, `precio`, `precio_rebajado`, `descripcion`, `valoracion`, `imagen`)
VALUES
    ('ROP-001', 'Camiseta básica blanca', 14.99, NULL,
     'Camiseta de algodón de corte clásico y cuello redondo. Una prenda básica que combina con todo.',
     4.3, 'rop-001.jpg'),

    ('ROP-002', 'Camiseta básica negra', 14.99, 11.99,
     'Camiseta de algodón en color negro, de tacto suave y corte regular. Imprescindible en cualquier armario.',
     4.5, 'rop-002.jpg'),

    ('ROP-003', 'Camiseta estampada vintage', 22.90, NULL,
     'Camiseta de algodón con estampado de aire retro y acabado desgastado. Corte holgado y cómodo.',
     4.0, 'rop-003.jpg'),

    ('ROP-004', 'Polo azul marino', 29.90, 24.90,
     'Polo de manga corta en azul marino con cuello clásico y botones. Ideal para un look casual y arreglado.',
     4.2, 'rop-004.jpg'),

    ('ROP-005', 'Camisa de lino beige', 49.90, 39.90,
     'Camisa de lino ligera y fresca, perfecta para los días de calor. Se puede llevar dentro o fuera del pantalón.',
     4.8, 'rop-005.jpg'),

    ('ROP-006', 'Pantalón chino beige', 39.90, NULL,
     'Pantalón chino de corte recto en algodón elástico. Cómodo para el día a día y para ocasiones más formales.',
     4.4, 'rop-006.jpg'),

    ('ROP-007', 'Vaquero slim azul', 44.90, 34.90,
     'Vaquero de corte slim en azul medio, con tejido elástico que se adapta al cuerpo sin apretar.',
     4.6, 'rop-007.jpg'),

    ('ROP-008', 'Pantalón jogger gris', 32.00, NULL,
     'Pantalón jogger de felpa en gris, con cintura elástica con cordón y puños ajustados.',
     3.9, 'rop-008.jpg'),

    ('ROP-009', 'Bermuda cargo verde', 27.90, 22.90,
     'Bermuda de algodón en verde militar con bolsillos laterales. Resistente y fresca para el verano.',
     3.8, 'rop-009.jpg'),

    ('ROP-010', 'Sudadera con capucha gris', 39.90, NULL,
     'Sudadera de felpa con capucha, bolsillo canguro y cordones ajustables. Calentita y muy cómoda.',
     4.7, 'rop-010.jpg'),

    ('ROP-011', 'Jersey de cuello alto negro', 34.90, 27.90,
     'Jersey de punto fino con cuello alto en color negro. Una prenda versátil para los días fríos.',
     4.1, 'rop-011.jpg'),

    ('ROP-012', 'Chaqueta vaquera', 59.90, NULL,
     'Chaqueta de denim en azul clásico con botones metálicos y dos bolsillos en el pecho.',
     4.5, 'rop-012.jpg'),

    ('ROP-013', 'Chaqueta de cuero negra', 129.90, 99.90,
     'Chaqueta de cuero negra de estilo motero, con cremallera y bolsillos laterales. Un clásico que no pasa de moda.',
     4.9, 'rop-013.jpg'),

    ('ROP-014', 'Zapatillas urbanas blancas', 54.90, 44.90,
     'Zapatillas blancas de estilo urbano con suela de goma y plantilla acolchada. Combinan con cualquier outfit.',
     4.8, 'rop-014.jpg'),

    ('ROP-015', 'Zapatillas running negras', 64.90, NULL,
     'Zapatillas deportivas con amortiguación y tejido transpirable, pensadas para correr y entrenar.',
     4.3, 'rop-015.jpg'),

    ('ROP-016', 'Botas de piel marrones', 89.90, NULL,
     'Botas de piel en tono marrón con suela resistente y cierre de cordones. Duraderas y con mucho carácter.',
     4.6, 'rop-016.jpg'),

    ('ROP-017', 'Gorra negra', 15.90, NULL,
     'Gorra de algodón en negro con visera curva y cierre ajustable en la parte trasera.',
     3.6, 'rop-017.jpg'),

    ('ROP-018', 'Bufanda de lana gris', 19.90, NULL,
     'Bufanda de lana suave en gris, larga y cálida, para completar cualquier look de invierno.',
     4.0, 'rop-018.jpg'),

    ('ROP-019', 'Cinturón de cuero', 24.90, 19.90,
     'Cinturón de cuero con hebilla metálica clásica. Se adapta tanto a vaqueros como a pantalones de vestir.',
     4.1, 'rop-019.jpg')

ON DUPLICATE KEY UPDATE
    `nombre`          = VALUES(`nombre`),
    `precio`          = VALUES(`precio`),
    `precio_rebajado` = VALUES(`precio_rebajado`),
    `descripcion`     = VALUES(`descripcion`),
    `valoracion`      = VALUES(`valoracion`),
    `imagen`          = VALUES(`imagen`);


-- 4. Categorías de ropa ("Accesorios" ya existía y no se duplica)
INSERT IGNORE INTO `categorias` (`nombre`) VALUES
    ('Camisetas y camisas'),
    ('Pantalones'),
    ('Jerséis y chaquetas'),
    ('Calzado'),
    ('Accesorios');


-- 5. Relacionar cada producto con su categoría
INSERT IGNORE INTO `producto_categoria` (`id_producto`, `id_categoria`)
SELECT p.`id`, c.`id`
FROM `productos` AS p
INNER JOIN `categorias` AS c
    ON c.`nombre` = 'Camisetas y camisas'
WHERE p.`referencia` IN ('ROP-001', 'ROP-002', 'ROP-003', 'ROP-004', 'ROP-005');

INSERT IGNORE INTO `producto_categoria` (`id_producto`, `id_categoria`)
SELECT p.`id`, c.`id`
FROM `productos` AS p
INNER JOIN `categorias` AS c
    ON c.`nombre` = 'Pantalones'
WHERE p.`referencia` IN ('ROP-006', 'ROP-007', 'ROP-008', 'ROP-009');

INSERT IGNORE INTO `producto_categoria` (`id_producto`, `id_categoria`)
SELECT p.`id`, c.`id`
FROM `productos` AS p
INNER JOIN `categorias` AS c
    ON c.`nombre` = 'Jerséis y chaquetas'
WHERE p.`referencia` IN ('ROP-010', 'ROP-011', 'ROP-012', 'ROP-013');

INSERT IGNORE INTO `producto_categoria` (`id_producto`, `id_categoria`)
SELECT p.`id`, c.`id`
FROM `productos` AS p
INNER JOIN `categorias` AS c
    ON c.`nombre` = 'Calzado'
WHERE p.`referencia` IN ('ROP-014', 'ROP-015', 'ROP-016');

INSERT IGNORE INTO `producto_categoria` (`id_producto`, `id_categoria`)
SELECT p.`id`, c.`id`
FROM `productos` AS p
INNER JOIN `categorias` AS c
    ON c.`nombre` = 'Accesorios'
WHERE p.`referencia` IN ('ROP-017', 'ROP-018', 'ROP-019');


-- =====================================================
-- 6. Limpiar lo de tecnología (ya no se usa en la tienda de ropa).
--    Al borrar una categoría se borran también sus relaciones con
--    productos (ON DELETE CASCADE). "Accesorios" se conserva.
-- =====================================================
DELETE FROM `productos` WHERE `referencia` LIKE 'TEC-%';
DELETE FROM `categorias` WHERE `nombre` IN ('Electrónica', 'Periféricos', 'Oficina');
