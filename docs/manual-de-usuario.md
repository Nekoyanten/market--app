# Manual de usuario

Mercado Vecino tiene tres tipos de uso: comprar, vender y administrar. Con una misma cuenta se compra y se vende.

## Comprar

### Encontrar productos

- **Catálogo:** todos los productos a la venta. Arriba se filtra por categoría y a la derecha se ordena por fecha, precio o nombre.
- **Buscador:** acepta nombres de productos, de emprendimientos o de barrios. Da igual si escribes con o sin tildes: «camara» encuentra «Cámara».
- **Emprendimientos:** la lista de quienes venden en la feria. Se puede filtrar por barrio. Cada emprendimiento tiene su página con su historia, dónde retirar y sus productos.

Cada producto muestra quién lo hace. Al tocar ese nombre llegas a la página del emprendimiento.

### Carrito

1. Toca el botón del carrito en un producto, o «Agregar al carrito» en su ficha.
2. El carrito se ve a la derecha en pantallas grandes, o en el ícono de arriba.
3. Con los botones − y + cambias la cantidad. El máximo es 10 por producto, o lo que quede disponible.
4. Si tienes un cupón, escríbelo y toca «Aplicar». Para probar, la feria tiene `BIENVENIDA10`, que descuenta el 10 % una sola vez por cuenta.

No necesitas una cuenta para armar el carrito. Al entrar o crear tu cuenta, lo que habías agregado se mantiene.

### Confirmar el pedido

1. Toca «Continuar». Si no has entrado, te pedirá tu cuenta.
2. Elige cómo recibirlo:
   - **A domicilio:** escribe la dirección. El envío cuesta $ 12.000 y es gratis desde $ 150.000.
   - **Lo retiro yo:** no pagas envío. En «Dónde se retira» ves el punto de retiro de cada emprendimiento.
3. Revisa tu teléfono: los emprendimientos te escribirán ahí.
4. Toca «Confirmar pedido».

Si un precio cambió mientras tanto, la página te avisa y te muestra el total nuevo antes de comprar.

### Seguir tus pedidos

En **Mis pedidos** ves todas tus compras. Al abrir una, aparece cada emprendimiento por separado con su avance:

**Nuevo → Preparando → Listo para entregar → Entregado**

Si un emprendimiento cancela su parte, se indica en rojo y esa parte no se cobra.

### Favoritos y cuenta

- El corazón de un producto lo guarda en **Favoritos**.
- En **Mi cuenta** cambias tus datos, tu foto y tu contraseña. Para cambiar el correo se pide la contraseña actual.
- Al cambiar la contraseña, se cierran tus sesiones en otros equipos.

## Vender

### Pedir entrar a la feria

1. Entra con tu cuenta (o créala) y toca **Vende aquí**.
2. Escribe el nombre de tu emprendimiento, tu barrio, qué haces, tu teléfono y dónde y cuándo te pueden retirar.
3. Acepta las reglas de la feria y envía la solicitud.

Tu solicitud queda **En revisión**. En la misma página ves en qué va y el mensaje de la administración, si te deja uno.

### Tu panel

Cuando la administración aprueba tu solicitud, aparecen tres opciones nuevas en el menú:

- **Mi emprendimiento:** pedidos nuevos, pedidos por entregar, productos a la venta y cuánto has vendido y entregado. También avisa qué productos tienen 3 unidades o menos.
- **Mis productos:** la lista de tus productos, con precio, unidades y estado.
- **Pedidos recibidos:** lo que te compraron.

### Publicar un producto

1. En **Mis productos**, toca **Publicar producto**.
2. Elige una foto. Antes de enviarla ves cómo queda. Usa JPG, PNG o WebP de hasta 5 MB; la foto se recorta al centro.
3. Completa nombre, presentación (color, tamaño o cantidad), categoría y descripción.
4. Escribe el precio en pesos, sin decimales. «12.900» y «12900» valen igual.
5. Si lo rebajaste, escribe el precio anterior: debe ser mayor que el actual y en la feria aparecerá tachado.
6. Escribe cuántas unidades tienes y toca **Publicar**.

Para cambiar algo, toca el lápiz del producto. Si no eliges una foto nueva, se mantiene la actual. Desmarca **Mostrar en la feria** para ocultar un producto sin borrarlo.

### Atender pedidos

En **Pedidos recibidos** ves solo tus productos de cada pedido, el nombre y teléfono de quien compró y si lo retira o lo envías.

Cada pedido tiene botones para el siguiente paso:

| Estado actual | Puedes pasarlo a |
|---|---|
| Nuevo | Preparando o Cancelado |
| Preparando | Listo o Cancelado |
| Listo para entregar | Entregado o Cancelado |
| Entregado o Cancelado | Ya no cambia |

Si cancelas, las unidades vuelven a estar disponibles. La página pide confirmación antes.

### Tu página pública

En **Mi emprendimiento → Cambiar foto e historia** cambias la foto de portada, el nombre, la historia, el teléfono y el punto de retiro. El enlace de tu página (`/emprendedor/tu-nombre`) no cambia aunque cambies el nombre, así que puedes compartirlo sin miedo.

## Administrar

La cuenta de administración se crea con `ADMIN_EMAIL` y `ADMIN_PASSWORD` del archivo `.env` al ejecutar `php bin/setup.php`.

### Revisar emprendimientos

En **Revisar emprendimientos** aparecen primero las solicitudes pendientes. Cada una muestra quién la envía, su historia y su punto de retiro.

- **Aprobar:** el emprendimiento aparece en la feria y su dueño ve el panel.
- **Pausar:** sus productos dejan de mostrarse y no se pueden comprar. No se borra nada.
- **Rechazar:** solo para solicitudes pendientes.

El campo «Mensaje para el emprendimiento» es opcional. El dueño lo ve en la página **Vende aquí**.

### Cuentas y productos

- **Usuarios:** buscar por nombre o correo, editar datos, desactivar o borrar una cuenta. Borrar conserva los pedidos, pero elimina los datos personales. No puedes desactivar ni borrar tu propia cuenta.
- **Todos los productos:** cambiar el precio, las unidades o la visibilidad de cualquier producto.

## Preguntas frecuentes

**¿Se cobra algo?** No. Es una demostración: no se pide tarjeta. En la vida real se pagaría a cada emprendimiento al recibir.

**¿Por qué no puedo entrar después de varios intentos?** Tras cinco contraseñas equivocadas, la cuenta espera 15 minutos.

**¿Por qué el formulario dice que venció?** Cada formulario lleva un código de tu sesión. Si la sesión cambió, recarga la página e intenta de nuevo.
