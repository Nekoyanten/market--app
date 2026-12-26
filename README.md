# Mercado Vecino

Una feria en línea para los emprendimientos de un barrio. Cada emprendimiento publica sus productos con fotos y atiende sus propios pedidos, y los vecinos compran directo a quien hace las cosas. Está hecha con PHP y PostgreSQL, sin framework.

![Portada: lo que se hace en el barrio, con los números de la feria y los emprendimientos](docs/inicio.jpg)

Es una demostración: los emprendimientos son inventados y no se cobra nada.

## El problema que resuelve

Quien cose bolsos, repara audífonos o cría plantas en su terraza suele vender por WhatsApp o en la feria del sábado. No tiene una vitrina donde se vean sus productos y sus precios, ni una forma ordenada de recibir pedidos. Mercado Vecino le da las dos cosas sin que tenga que armar una tienda propia. El dinero se queda en el barrio, y la portada muestra cuánto ha sido.

## Qué se puede hacer

**Si compras**
- Buscar por producto, emprendimiento o barrio. La búsqueda no distingue tildes.
- Armar un solo carrito con productos de varios emprendimientos, aun sin cuenta.
- Elegir domicilio o retiro (el retiro no paga envío), usar un cupón y seguir el avance de cada parte del pedido.

**Si vendes**
- Pedir entrar a la feria desde «Vende aquí».
- Una vez aprobado, subir productos con foto, editar precios y unidades, y ocultar lo que se acabó.
- Recibir pedidos y avanzarlos: nuevo → preparando → listo → entregado. Si cancelas, las unidades vuelven al inventario.

**Si administras**
- Aprobar, pausar o rechazar emprendimientos, con un mensaje para cada uno.
- Editar o borrar cuentas y corregir cualquier producto.

![Página pública de un emprendimiento con su historia, punto de retiro y productos](docs/emprendedor.jpg)

![Panel de pedidos recibidos de un emprendimiento](docs/panel.jpg)

## Lo que me enseñó

El proyecto empezó como un ejercicio de registro de usuarios. Al revisarlo encontré fallas que hoy sé reconocer:

| Antes | Ahora | Por qué importa |
|---|---|---|
| El texto del formulario se pegaba a la consulta SQL | Consultas con parámetros | Se podía entrar a una cuenta sin la contraseña |
| Contraseñas con MD5 | `password_hash` y `password_verify` | MD5 es tan rápido que se adivina por fuerza bruta |
| Cualquiera veía, editaba y borraba usuarios | Cada ruta declara quién entra | Los datos personales quedaban expuestos |
| Se borraba con un enlace | Formulario POST con código de sesión | Bastaba con que alguien abriera el enlace |
| Clave de la base de datos en el código | Archivo `.env` fuera de Git | El repositorio es público |
| Los nombres se mostraban sin proteger | Todo texto se escapa | Un nombre podía contener un script |

Convertirla en una feria con varios vendedores trajo problemas nuevos:

| Problema | Cómo lo resolví |
|---|---|
| Un emprendimiento podría editar el producto de otro cambiando el número en la dirección | El producto se busca junto con el emprendimiento de la sesión: `WHERE id = ? AND seller_id = ?`. Si no es suyo, la página responde 404 |
| Alguien podría subir un script con nombre de imagen | Cada foto se vuelve a dibujar con GD al tamaño exacto. Lo que no es imagen se rechaza, y el código pegado al final de una imagen real se pierde |
| Un carrito tiene productos de varios emprendimientos | El pedido se divide en partes (`order_sellers`) y cada una lleva su estado. Cada emprendimiento ve solo su parte |
| Los estados podrían saltarse o deshacerse | Una tabla fija dice a qué estado se puede pasar desde cada uno. Lo entregado ya no cambia y cancelar devuelve las unidades en la misma transacción |
| Un emprendimiento pausado seguiría vendiendo | Una sola condición (`p.active AND s.status = 'approved'`) decide qué ve el público, y la usan el catálogo, el carrito y la compra |

## Arquitectura

```mermaid
flowchart LR
  Navegador --> Entrada[public/index.php]
  Entrada --> App[App: sesión, código y permisos]
  App --> Controlador
  Controlador --> Modelo
  Modelo --> PostgreSQL[(PostgreSQL)]
  Controlador --> Vista
  Vista --> Navegador
```

| Carpeta | Contenido |
|---|---|
| `public/` | Lo único visible desde internet: entrada, estilos, JavaScript e imágenes de muestra |
| `src/routes.php` | Todas las direcciones y quién puede entrar a cada una |
| `src/Controllers/` | Reciben los datos, los validan y responden. `PanelController` es el del emprendimiento |
| `src/Models/` | Consultas y reglas: usuarios, emprendimientos, productos, imágenes, carrito y pedidos |
| `src/Picture.php` | Limpia y recorta las fotos que se suben |
| `views/` | HTML. `views/panel/` es el panel del emprendimiento |
| `database/` | Tablas y datos de muestra |
| `tests/` | Pruebas automáticas |
| `docs/` | Manual, casos de uso, plan de pruebas y modelo de datos |

Decisiones:

- **Hay cinco niveles de permiso:** todos, sin sesión, con sesión, emprendimiento aprobado y administración. Cada ruta declara el suyo y `App` lo revisa antes de llamar al controlador.
- **El precio lo pone el servidor.** El formulario solo envía el monto que vio la persona. Si cambió, se le avisa antes de comprar.
- **Las unidades no se venden dos veces.** Al confirmar se reservan las filas con `FOR UPDATE`. Una prueba lanza seis compras simultáneas de la última unidad y solo una pasa.
- **Las fotos viven en PostgreSQL**, así el servidor no necesita una carpeta con permisos de escritura. La dirección de cada foto cambia cuando se reemplaza, de modo que el navegador puede guardarla un año.
- **Funciona sin JavaScript.** Con JavaScript, el carrito cambia sin recargar y se ve la foto antes de subirla.

El modelo de datos completo está en [docs/modelo-de-datos.md](docs/modelo-de-datos.md).

## Ejecutarlo

Necesitas PHP 8.2 o superior con las extensiones `pdo_pgsql`, `gd` y `mbstring`, y PostgreSQL.

1. Copia `.env.example` como `.env` y escribe la contraseña de tu PostgreSQL.
   - Para entrar a la administración, completa `ADMIN_EMAIL` y `ADMIN_PASSWORD`.
   - Para probar con las cuentas de muestra, escribe una clave de 10 letras o más en `DEMO_PASSWORD`.
2. Ejecuta:

   ```bash
   php bin/setup.php
   php -S localhost:8080 -t public public/index.php
   ```

3. Abre http://localhost:8080

Con `DEMO_PASSWORD`, estas cuentas entran con esa clave:

| Cuenta | Para qué |
|---|---|
| `marta@feria.demo` | Emprendimiento Barro Vivo: panel, productos y pedidos |
| `andres@feria.demo` | Emprendimiento ReTec |
| `sofia@feria.demo` | Vecina con pedidos en distintos estados |
| `rosa@feria.demo` | Solicitud pendiente: la puede aprobar la administración |

Con Docker basta `docker compose up --build`.

En XAMPP, abre `php.ini` y quita el `;` de `extension=pdo_pgsql` y `extension=gd`.

## Pruebas

```bash
composer install
composer test
```

Son 54 pruebas que visitan la aplicación como un navegador, sin encender un servidor. Usan una base de datos aparte, `marketapp_test`, que se crea de nuevo cada vez. GitHub Actions las corre en cada cambio. Qué cubre cada una está en [docs/plan-de-pruebas.md](docs/plan-de-pruebas.md).

## Documentación

- [Manual de usuario](docs/manual-de-usuario.md): cómo comprar, vender y administrar.
- [Casos de uso](docs/casos-de-uso.md): quién hace qué, paso a paso.
- [Plan de pruebas](docs/plan-de-pruebas.md): qué se prueba y por qué.
- [Modelo de datos](docs/modelo-de-datos.md): las tablas y cómo se relacionan.

## Limitaciones

- No envía correos: no se avisa por correo de un pedido nuevo ni se recupera la contraseña.
- No cobra en línea. Se paga a cada emprendimiento al recibir.
- El bloqueo tras cinco intentos es por correo, así que alguien podría bloquear a otra persona durante 15 minutos.
- Cada producto tiene una sola foto.

## Licencia

GPL-3.0. Los íconos son de Lucide y la letra es Hanken Grotesk, con sus propias licencias. Las imágenes de los productos se hicieron para este proyecto.

---

De datos dispersos a algo con forma.
