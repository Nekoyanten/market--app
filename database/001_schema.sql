-- Todo vive en su propio esquema: no choca con otras tablas de la misma base.
CREATE SCHEMA IF NOT EXISTS market;
SET search_path TO market;

CREATE TABLE users (
    id            BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    firstname     VARCHAR(60)  NOT NULL,
    lastname      VARCHAR(60)  NOT NULL,
    email         VARCHAR(200) NOT NULL,
    password      TEXT         NOT NULL,                 -- resultado de password_hash ('' = no puede entrar)
    mobile_number VARCHAR(20)  NOT NULL,
    ide_number    VARCHAR(15),                           -- opcional
    address       TEXT,                                  -- opcional al registrarse
    url_photo     TEXT         NOT NULL DEFAULT '/img/usuario.svg',
    role          TEXT         NOT NULL DEFAULT 'customer' CHECK (role IN ('customer', 'admin')),
    status        BOOLEAN      NOT NULL DEFAULT TRUE,
    created_at    TIMESTAMPTZ  NOT NULL DEFAULT now(),
    updated_at    TIMESTAMPTZ  NOT NULL DEFAULT now(),
    deleted_at    TIMESTAMPTZ
);
-- Una cuenta borrada no impide volver a usar su correo o su identificación
CREATE UNIQUE INDEX users_email ON users (lower(email)) WHERE deleted_at IS NULL;
CREATE UNIQUE INDEX users_ide   ON users (ide_number)   WHERE deleted_at IS NULL;

-- La foto de perfil es privada: solo la ven su dueño y la administración
CREATE TABLE user_photos (
    user_id BIGINT PRIMARY KEY REFERENCES users ON DELETE CASCADE,
    key     CHAR(32) NOT NULL UNIQUE,
    content BYTEA    NOT NULL
);

CREATE TABLE login_attempts (
    email        VARCHAR(200) NOT NULL,
    attempted_at TIMESTAMPTZ  NOT NULL DEFAULT now()
);
CREATE INDEX login_attempts_recent ON login_attempts (email, attempted_at);

-- Un emprendimiento del barrio. Cualquier cuenta puede pedir uno; la administración lo aprueba.
CREATE TABLE sellers (
    id           BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id      BIGINT      NOT NULL UNIQUE REFERENCES users ON DELETE CASCADE,  -- una cuenta, un emprendimiento
    slug         TEXT        NOT NULL UNIQUE,
    name         VARCHAR(60) NOT NULL,
    story        TEXT        NOT NULL,                  -- quiénes son y qué hacen
    neighborhood VARCHAR(60) NOT NULL,                  -- barrio
    phone        VARCHAR(20) NOT NULL,                  -- para coordinar la entrega
    pickup       TEXT        NOT NULL,                  -- dónde y cuándo se puede retirar
    photo        TEXT,                                  -- /imagen/<clave> o una imagen de muestra
    status       TEXT        NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'approved', 'paused', 'rejected')),
    review_note  TEXT,                                  -- lo que la administración le explica al emprendimiento
    created_at   TIMESTAMPTZ NOT NULL DEFAULT now(),
    reviewed_at  TIMESTAMPTZ
);

-- Imágenes que suben los emprendimientos. Son públicas y la clave cambia con cada imagen nueva.
CREATE TABLE images (
    key        CHAR(32)    PRIMARY KEY,
    owner_id   BIGINT      NOT NULL REFERENCES users ON DELETE CASCADE,
    type       TEXT        NOT NULL CHECK (type IN ('image/webp', 'image/jpeg')),
    content    BYTEA       NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT now()
);

CREATE TABLE categories (
    id   SMALLINT PRIMARY KEY,
    slug TEXT NOT NULL UNIQUE,
    name TEXT NOT NULL
);

CREATE TABLE products (
    id             BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    seller_id      BIGINT   NOT NULL REFERENCES sellers,
    category_id    SMALLINT NOT NULL REFERENCES categories,
    slug           TEXT     NOT NULL UNIQUE,
    name           VARCHAR(60) NOT NULL,
    variant        VARCHAR(60) NOT NULL,
    description    TEXT     NOT NULL,
    image          TEXT     NOT NULL,                    -- dirección de la imagen
    price          INTEGER  NOT NULL CHECK (price > 0),  -- pesos, sin decimales
    previous_price INTEGER  CHECK (previous_price > price),
    stock          INTEGER  NOT NULL CHECK (stock >= 0),
    active         BOOLEAN  NOT NULL DEFAULT TRUE,
    created_at     TIMESTAMPTZ NOT NULL DEFAULT now()
);
CREATE INDEX products_category ON products (category_id);
CREATE INDEX products_seller   ON products (seller_id);

CREATE TABLE cart_items (
    user_id    BIGINT  NOT NULL REFERENCES users ON DELETE CASCADE,
    product_id BIGINT  NOT NULL REFERENCES products ON DELETE CASCADE,
    quantity   INTEGER NOT NULL CHECK (quantity BETWEEN 1 AND 10),
    added_at   TIMESTAMPTZ NOT NULL DEFAULT now(),
    PRIMARY KEY (user_id, product_id)
);

CREATE TABLE favorites (
    user_id    BIGINT NOT NULL REFERENCES users ON DELETE CASCADE,
    product_id BIGINT NOT NULL REFERENCES products ON DELETE CASCADE,
    added_at   TIMESTAMPTZ NOT NULL DEFAULT now(),
    PRIMARY KEY (user_id, product_id)
);

CREATE TABLE coupons (
    code    VARCHAR(30) PRIMARY KEY,
    percent SMALLINT NOT NULL CHECK (percent BETWEEN 1 AND 90),
    active  BOOLEAN  NOT NULL DEFAULT TRUE
);

CREATE TABLE orders (
    id          BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    user_id     BIGINT  NOT NULL REFERENCES users,
    delivery    TEXT    NOT NULL CHECK (delivery IN ('domicilio', 'retiro')),
    address     TEXT    NOT NULL,                        -- vacía cuando se retira
    mobile      VARCHAR(20) NOT NULL,
    coupon_code VARCHAR(30) REFERENCES coupons,
    subtotal    INTEGER NOT NULL,
    discount    INTEGER NOT NULL,
    shipping    INTEGER NOT NULL,
    total       INTEGER NOT NULL CHECK (total = subtotal - discount + shipping),
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    UNIQUE (user_id, coupon_code)                        -- cada cupón, una vez por persona
);

-- Un pedido puede tener productos de varios emprendimientos: cada uno lleva su propio estado
CREATE TABLE order_sellers (
    order_id   BIGINT NOT NULL REFERENCES orders ON DELETE CASCADE,
    seller_id  BIGINT NOT NULL REFERENCES sellers,
    status     TEXT   NOT NULL DEFAULT 'nuevo' CHECK (status IN ('nuevo', 'preparando', 'listo', 'entregado', 'cancelado')),
    updated_at TIMESTAMPTZ NOT NULL DEFAULT now(),
    PRIMARY KEY (order_id, seller_id)
);
CREATE INDEX order_sellers_seller ON order_sellers (seller_id, status);

-- El pedido guarda el nombre y el precio del momento de la compra
CREATE TABLE order_items (
    order_id   BIGINT  NOT NULL,
    seller_id  BIGINT  NOT NULL,
    product_id BIGINT  NOT NULL REFERENCES products,
    name       TEXT    NOT NULL,
    price      INTEGER NOT NULL,
    quantity   INTEGER NOT NULL CHECK (quantity > 0),
    PRIMARY KEY (order_id, product_id),
    FOREIGN KEY (order_id, seller_id) REFERENCES order_sellers ON DELETE CASCADE
);
