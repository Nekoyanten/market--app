-- Datos de muestra: emprendimientos y productos inventados para probar la feria.
-- Las cuentas @feria.demo no pueden entrar hasta que bin/setup.php les ponga la clave de DEMO_PASSWORD.
SET search_path TO market;

INSERT INTO categories (id, slug, name) VALUES
    (1, 'moda', 'Moda y accesorios'), (2, 'belleza', 'Cuidado natural'), (3, 'electronica', 'Tecnología'),
    (4, 'hogar', 'Casa y artesanía'), (5, 'deportes', 'Deporte');

INSERT INTO coupons (code, percent) VALUES ('BIENVENIDA10', 10);

INSERT INTO users (firstname, lastname, email, password, mobile_number) VALUES
    ('Marta',  'Ríos',     'marta@feria.demo',  '', '3001112233'),
    ('Jorge',  'Peña',     'jorge@feria.demo',  '', '3002223344'),
    ('Luisa',  'Gómez',    'luisa@feria.demo',  '', '3003334455'),
    ('Camila', 'Torres',   'camila@feria.demo', '', '3004445566'),
    ('Andrés', 'Mora',     'andres@feria.demo', '', '3005556677'),
    ('Pedro',  'Silva',    'pedro@feria.demo',  '', '3006667788'),
    ('Diana',  'Ruiz',     'diana@feria.demo',  '', '3007778899'),
    ('Rosa',   'Cárdenas', 'rosa@feria.demo',   '', '3008889900'),
    ('Sofía',  'Vecina',   'sofia@feria.demo',  '', '3009990011');

INSERT INTO sellers (user_id, slug, name, story, neighborhood, phone, pickup, photo, status, created_at, reviewed_at)
SELECT u.id, v.slug, v.name, v.story, v.neighborhood, u.mobile_number, v.pickup, v.photo, v.status, now() - v.age, CASE WHEN v.status = 'approved' THEN now() - v.age + interval '1 day' END
FROM (VALUES
    ('marta@feria.demo',  'barro-vivo',      'Barro Vivo',          'Marta aprendió cerámica con su abuela y hoy trabaja el barro en el patio de su casa. Cada pieza se modela y se esmalta a mano, así que ninguna es igual a otra.', 'El Prado',     'Calle 12 # 4-20, de lunes a sábado de 9 a. m. a 6 p. m.', '/img/productos/taza.webp',      'approved', interval '60 days'),
    ('jorge@feria.demo',  'vivero-la-esquina', 'Vivero La Esquina', 'Jorge rescata esquejes y semillas del barrio y los cría en su terraza. Te explica cómo cuidar cada planta antes de llevarla.',                              'Los Pinos',    'Carrera 8 # 15-02, todos los días de 8 a. m. a 5 p. m.',   '/img/productos/planta.webp',    'approved', interval '45 days'),
    ('luisa@feria.demo',  'cuero-y-puntada', 'Cuero y Puntada',     'Luisa cose bolsos y accesorios con retazos de cuero que las fábricas descartan. Le da una segunda vida a un material que iba a la basura.',                 'San Martín',   'Salón comunal de San Martín, sábados de 10 a. m. a 2 p. m.', '/img/productos/bolso.webp',     'approved', interval '40 days'),
    ('camila@feria.demo', 'botica-alba',     'Botica Alba',         'Camila es química y prepara cosmética natural en lotes pequeños, con ingredientes que compra a productores de la región.',                                  'Villa Luz',    'Calle 30 # 9-41, de martes a viernes de 2 a 7 p. m.',       '/img/productos/perfume.webp',   'approved', interval '30 days'),
    ('andres@feria.demo', 'retec',           'ReTec',               'Andrés repara y revisa aparatos usados para que duren más. Todo sale probado y con tres meses de garantía en su taller.',                                   'La Esperanza', 'Taller en la Avenida 5 # 22-10, de lunes a viernes de 9 a. m. a 6 p. m.', '/img/productos/audifonos.webp', 'approved', interval '25 days'),
    ('pedro@feria.demo',  'taller-miel',     'Taller Miel',         'Pedro es carpintero desde hace veinte años. Restaura muebles viejos y fabrica piezas nuevas con madera recuperada.',                                        'El Prado',     'Calle 14 # 6-33, con cita previa por teléfono.',            '/img/productos/silla.webp',     'approved', interval '20 days'),
    ('diana@feria.demo',  'barrio-activo',   'Barrio Activo',       'Diana entrena al equipo de baloncesto del barrio. Lo que vende ayuda a pagar los uniformes y los viajes de los chicos.',                                    'Los Pinos',    'Cancha del parque Los Pinos, de lunes a viernes de 4 a 7 p. m.', '/img/productos/balon.webp', 'approved', interval '15 days'),
    ('rosa@feria.demo',   'panaderia-dona-rosa', 'Panadería Doña Rosa', 'Rosa hornea pan de masa madre y galletas caseras. Quiere vender en la feria para llegar a más vecinos.',                                                  'San Martín',   'Calle 21 # 3-15, de lunes a sábado desde las 6 a. m.',      NULL,                            'pending',  interval '1 day')
) AS v (email, slug, name, story, neighborhood, pickup, photo, status, age)
JOIN users u ON u.email = v.email;

INSERT INTO products (seller_id, category_id, slug, name, variant, description, image, price, previous_price, stock, created_at)
SELECT s.id, v.category, v.slug, v.name, v.variant, v.description, '/img/productos/' || v.image || '.webp', v.price, v.previous, v.stock, now() - v.age
FROM (VALUES
    ('retec',           3, 'audifonos-nube', 'Audífonos Nube', 'Crema',          'Audífonos de diadema revisados en el taller, con almohadillas nuevas. Tres meses de garantía.', 'audifonos', 289900, 359900, 14, interval '9 days'),
    ('retec',           3, 'reloj-pulso',    'Reloj Pulso',    'Correa violeta', 'Reloj con la hora y la actividad del día. Batería cambiada y correa nueva.',                     'reloj',     459900, 549900,  8, interval '2 days'),
    ('botica-alba',     2, 'perfume-alba',   'Perfume Alba',   '100 ml',         'Agua de perfume floral preparada en lotes pequeños, en frasco de vidrio reutilizable.',          'perfume',   189900, 236900, 11, interval '12 days'),
    ('cuero-y-puntada', 1, 'bolso-oliva',    'Bolso Oliva',    'Verde oliva',    'Bolso de mano cosido a mano con cuero recuperado, con solapa y broche dorado.',                  'bolso',     164900, 219900,  6, interval '5 days'),
    ('cuero-y-puntada', 1, 'gafas-noche',    'Gafas Noche',    'Negro',          'Montura gruesa con lentes violeta oscuro y estuche de cuero hecho en el taller.',                'gafas',     119900, NULL,    20, interval '1 day'),
    ('botica-alba',     2, 'serum-claro',    'Sérum Claro',    '30 ml',          'Sérum con niacinamida al 10 % y aplicador de gotero. Sin perfume.',                               'serum',      54900,  64900, 25, interval '15 days'),
    ('botica-alba',     2, 'labial-cereza',  'Labial Cereza',  'Rojo cereza',    'Labial de acabado satinado con cera de abejas de un apicultor de la región.',                    'labial',     42900, NULL,    30, interval '4 days'),
    ('barro-vivo',      4, 'lampara-duna',   'Lámpara Duna',   'Terracota',      'Lámpara de mesa con base de barro modelada a mano y pantalla en forma de domo.',                 'lampara',   139900, NULL,     9, interval '7 days'),
    ('taller-miel',     4, 'silla-miel',     'Silla Miel',     'Mostaza',        'Silla con brazos restaurada en el taller: madera lijada, barnizada y tapizado nuevo.',           'silla',     529900, 649900,  4, interval '20 days'),
    ('barro-vivo',      4, 'taza-lila',      'Taza Lila',      '350 ml',         'Taza de cerámica esmaltada a mano, con su plato. Se puede usar en el microondas.',               'taza',       34900, NULL,    40, interval '18 days'),
    ('vivero-la-esquina', 4, 'planta-selva', 'Planta Selva',   'Matera blanca',  'Planta de hojas verdes criada en el vivero, con matera y una guía de cuidados.',                 'planta',     59900, NULL,    12, interval '3 days'),
    ('retec',           3, 'parlante-eco',   'Parlante Eco',   'Azul violeta',   'Parlante inalámbrico revisado, con luz en la parte superior y batería nueva.',                   'parlante',  179900, 209900, 15, interval '11 days'),
    ('retec',           3, 'camara-foco',    'Cámara Foco',    'Negro y plata',  'Cámara compacta de estilo clásico, limpia y probada rollo por rollo.',                           'camara',    899900, NULL,     3, interval '6 days'),
    ('barrio-activo',   5, 'balon-cancha',   'Balón Cancha',   'Talla 7',        'Balón de baloncesto para interior y exterior. Lo que pagas ayuda al equipo del barrio.',         'balon',      89900, NULL,    18, interval '14 days'),
    ('barrio-activo',   5, 'mancuernas-hex', 'Mancuernas Hex', 'Par de 5 kg',    'Par de mancuernas hexagonales que no ruedan, para entrenar en casa.',                            'mancuerna', 129900, 149900, 10, interval '8 days'),
    ('barrio-activo',   5, 'termo-bruma',    'Termo Bruma',    '750 ml',         'Termo de acero con asa, con el escudo del equipo grabado.',                                      'termo',      74900, NULL,    22, interval '0 days')
) AS v (seller, category, slug, name, variant, description, image, price, previous, stock, age)
JOIN sellers s ON s.slug = v.seller;
