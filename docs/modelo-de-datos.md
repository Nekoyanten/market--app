# Modelo de datos

Todas las tablas viven en el esquema `market` de PostgreSQL. La definición completa está en [`database/001_schema.sql`](../database/001_schema.sql) y los datos de muestra en [`database/002_catalog.sql`](../database/002_catalog.sql).

```mermaid
erDiagram
  users ||--o| sellers : "puede tener"
  users ||--o| user_photos : "foto privada"
  users ||--o{ images : "sube"
  users ||--o{ cart_items : "carrito"
  users ||--o{ favorites : "guarda"
  users ||--o{ orders : "compra"
  sellers ||--o{ products : "vende"
  categories ||--o{ products : "agrupa"
  orders ||--|{ order_sellers : "se divide en"
  sellers ||--o{ order_sellers : "atiende"
  order_sellers ||--|{ order_items : "contiene"
  products ||--o{ order_items : "se vendió en"
  coupons ||--o{ orders : "descuenta"
```

## Tablas

| Tabla | Para qué | Reglas que cuida la base |
|---|---|---|
| `users` | Cuentas | Correo único sin importar mayúsculas, entre cuentas no borradas. Rol `customer` o `admin` |
| `user_photos` | Foto de perfil, privada | Una por cuenta |
| `login_attempts` | Intentos de entrar | Se usa para bloquear tras cinco intentos en 15 minutos |
| `sellers` | Emprendimientos | Uno por cuenta. Estado `pending`, `approved`, `paused` o `rejected`. Enlace único |
| `images` | Fotos que suben los emprendimientos | Solo WebP o JPEG. La clave es aleatoria y cambia con cada foto |
| `categories` | Categorías | Enlace único |
| `products` | Productos | Precio mayor que 0, precio anterior mayor que el actual, unidades nunca negativas |
| `cart_items` | Carrito de cada cuenta | De 1 a 10 unidades por producto |
| `favorites` | Favoritos | Un producto, una vez por cuenta |
| `coupons` | Cupones | De 1 a 90 % |
| `orders` | Pedidos | `total = subtotal − descuento + envío`. Entrega `domicilio` o `retiro`. Cada cupón, una vez por cuenta |
| `order_sellers` | La parte de cada emprendimiento en un pedido | Estado `nuevo`, `preparando`, `listo`, `entregado` o `cancelado` |
| `order_items` | Productos de cada parte | Guarda el nombre y el precio del momento de la compra |

## Por qué así

- **`order_sellers` existe porque un carrito mezcla emprendimientos.** Sin esa tabla, el estado viviría en `orders` y un emprendimiento no podría marcar «entregado» sin afectar a los demás. `order_items` apunta a `(order_id, seller_id)`, así un producto no puede quedar en la parte de otro emprendimiento.
- **El pedido copia el nombre y el precio.** Si mañana el producto cambia de precio, el pedido de ayer sigue mostrando lo que se pagó.
- **Las cuentas se borran «suave».** La fila queda, sin datos personales, para no romper los pedidos de otros emprendimientos.
- **Lo visible se decide en un solo lugar.** `Products::VISIBLE` (`p.active AND s.status = 'approved'`) lo usan el catálogo, el carrito y la compra. Pausar un emprendimiento esconde todo de una vez.
