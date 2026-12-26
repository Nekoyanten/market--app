# Casos de uso

## Actores

| Actor | Quién es | Permiso en `routes.php` |
|---|---|---|
| Visitante | Alguien sin sesión | `all`, `guest` |
| Vecino | Una cuenta que compra | `user` |
| Emprendimiento | Una cuenta con un emprendimiento aprobado | `seller` |
| Administración | Una cuenta con rol `admin` | `admin` |

Una misma cuenta puede ser vecino y emprendimiento a la vez.

```mermaid
flowchart LR
  V([Visitante]) --> CU01[CU-01 Explorar la feria]
  V --> CU02[CU-02 Armar el carrito]
  V --> CU03[CU-03 Crear cuenta y entrar]
  N([Vecino]) --> CU04[CU-04 Confirmar un pedido]
  N --> CU05[CU-05 Seguir un pedido]
  N --> CU06[CU-06 Pedir entrar a la feria]
  E([Emprendimiento]) --> CU07[CU-07 Publicar un producto]
  E --> CU08[CU-08 Editar un producto]
  E --> CU09[CU-09 Atender un pedido]
  E --> CU10[CU-10 Editar su página]
  A([Administración]) --> CU11[CU-11 Revisar emprendimientos]
  A --> CU12[CU-12 Administrar cuentas]
  A --> CU13[CU-13 Corregir productos]
```

---

## CU-01 Explorar la feria

**Actor:** visitante.
**Flujo:**
1. Abre la portada: ve los números de la feria, las categorías, algunos emprendimientos, las ofertas y lo más reciente.
2. Busca por texto o entra a una categoría.
3. Abre un producto: ve la foto, el precio, las unidades y quién lo hace.
4. Toca el emprendimiento: ve su historia, su punto de retiro y sus productos.

**Reglas:**
- Solo se muestran productos activos de emprendimientos aprobados.
- La búsqueda incluye el nombre del emprendimiento y su barrio, y no distingue tildes.

**Prueba:** `SellersTest::testThePublicSeesOnlyApprovedSellers`, `testSearchFindsSellersAndNeighborhoods`, `testTheProductPageSaysWhoMakesIt`.

## CU-02 Armar el carrito

**Actor:** visitante o vecino.
**Flujo:**
1. Agrega productos desde la ficha, la lista o las sugerencias.
2. Cambia cantidades o quita productos.
3. Aplica un cupón.

**Reglas:**
- Máximo 10 unidades por producto y nunca más de las disponibles.
- Sin sesión, el carrito vive en la sesión. Al entrar, se pasa a la cuenta.
- Un cupón se usa una sola vez por cuenta.

**Prueba:** `OrdersTest::testGuestCartIsKeptAfterLogin`, `testCompletesAnOrder`.

## CU-03 Crear cuenta y entrar

**Actor:** visitante.
**Flujo:**
1. Llena nombre, apellido, correo, teléfono y contraseña.
2. Queda con la sesión abierta y vuelve a la página en la que estaba.

**Alternativos:**
- El correo ya existe: se explica y no se crea otra cuenta.
- Cinco contraseñas equivocadas: la cuenta espera 15 minutos.

**Reglas:** la contraseña tiene entre 10 y 72 letras y se guarda con `password_hash`. Nadie puede elegir su propio rol.

**Prueba:** `UsersTest`, `SecurityTest::testBlocksAfterFiveWrongPasswords`.

## CU-04 Confirmar un pedido

**Actor:** vecino.
**Precondición:** carrito con productos.
**Flujo:**
1. Elige domicilio o retiro.
2. Si es domicilio, escribe la dirección.
3. Confirma su teléfono y el pedido.
4. El sistema reserva las unidades, crea el pedido, lo divide por emprendimiento y vacía el carrito.

**Alternativos:**
- Un precio cambió: se muestra el total nuevo antes de comprar (409).
- Ya no alcanzan las unidades: vuelve al carrito con el aviso.
- Domicilio sin dirección: se pide la dirección.

**Reglas:**
- El precio sale de la base de datos, nunca del formulario.
- El retiro no paga envío. El domicilio cuesta $ 12.000 y es gratis desde $ 150.000.
- Si dos personas compran la última unidad a la vez, solo una lo logra.

**Prueba:** `OrdersTest::testThePriceComesFromTheDatabase`, `testTwoPeopleCannotBuyTheLastUnit`, `PanelTest::testAnOrderIsSplitBySeller`, `testPickupIsFreeAndNeedsNoAddress`, `testHomeDeliveryNeedsAnAddress`.

## CU-05 Seguir un pedido

**Actor:** vecino.
**Flujo:**
1. Abre **Mis pedidos** y elige uno.
2. Ve cada emprendimiento con su estado, sus productos y su contacto.

**Regla:** nadie ve pedidos ajenos (responde 404).

**Prueba:** `OrdersTest::testOthersCannotSeeMyOrder`, `PanelTest::testTheStatusFollowsTheSteps`.

## CU-06 Pedir entrar a la feria

**Actor:** vecino.
**Flujo:**
1. Abre **Vende aquí** y llena el formulario.
2. Acepta las reglas de la feria.
3. La solicitud queda «En revisión» y se le asigna un enlace legible, como `/emprendedor/huerta-de-ana`.

**Alternativos:**
- Sin sesión: se le pide crear una cuenta o entrar.
- Ya tiene un emprendimiento: no se crea otro.
- No acepta las reglas o faltan datos: se explica qué falta.

**Prueba:** `SellersTest::testGuestsMustSignInToApply`, `testApplyingCreatesAPendingRequest`, `testTheRulesMustBeAccepted`, `testSlugsAreReadableAndUnique`.

## CU-07 Publicar un producto

**Actor:** emprendimiento.
**Flujo:**
1. Toca **Publicar producto**.
2. Sube una foto y completa los datos.
3. El producto aparece en la feria y en su página.

**Alternativos:**
- Falta la foto, el precio no es un número o la categoría no existe: se explica cada error.
- El archivo no es una imagen: se rechaza y no se guarda nada.

**Reglas:**
- La foto se vuelve a dibujar a 720 × 800 en WebP.
- El emprendimiento se toma de la sesión, aunque el formulario envíe otro.

**Prueba:** `PanelTest::testPublishesAProductWithAPhoto`, `testOnlyRealImagesArePublished`, `testExplainsWhatIsMissing`, `testTheSellerComesFromTheSessionNotTheForm`.

## CU-08 Editar un producto

**Actor:** emprendimiento.
**Flujo:** cambia datos, foto o visibilidad.
**Reglas:**
- Solo puede abrir y guardar sus propios productos. Los ajenos responden 404.
- Al cambiar la foto, la anterior se borra.

**Prueba:** `PanelTest::testCannotTouchAnotherSellersProduct`, `testEditingReplacesTheOldPhoto`.

## CU-09 Atender un pedido

**Actor:** emprendimiento.
**Flujo:**
1. Abre **Pedidos recibidos**, que se puede filtrar por estado.
2. Avanza el pedido: preparando, listo, entregado.

**Alternativo:** lo cancela; las unidades vuelven al inventario.

**Reglas:**
- Solo ve y mueve su parte de cada pedido.
- No se saltan pasos y lo entregado ya no cambia.

**Prueba:** `PanelTest::testTheStatusFollowsTheSteps`, `testCancellingReturnsTheUnits`, `testCannotMoveAnotherSellersOrder`.

## CU-10 Editar su página

**Actor:** emprendimiento.
**Flujo:** cambia la foto de portada, el nombre, la historia, el teléfono o el punto de retiro.
**Regla:** el enlace público no cambia al cambiar el nombre.
**Prueba:** `PanelTest::testStorePhotoAndStory`.

## CU-11 Revisar emprendimientos

**Actor:** administración.
**Flujo:**
1. Abre **Revisar emprendimientos**: primero aparecen los pendientes.
2. Aprueba, pausa o rechaza, con un mensaje opcional.

**Reglas:**
- Pausar esconde los productos sin borrar nada.
- Un emprendimiento no vuelve a «pendiente».

**Prueba:** `SellersTest::testAdminApprovesAndThePanelOpens`, `testAdminCannotSendBackToPending`, `testPausingHidesTheProducts`.

## CU-12 Administrar cuentas

**Actor:** administración.
**Flujo:** busca, edita, desactiva o borra cuentas.
**Reglas:**
- Borrar conserva los pedidos y elimina los datos personales.
- No se puede desactivar ni borrar la propia cuenta.
- Una cuenta desactivada pierde la sesión de inmediato.

**Prueba:** `UsersTest::testAdminEditsAPerson`, `testDeletesOnlyByPost`, `testDeactivatedPersonIsSignedOut`.

## CU-13 Corregir productos

**Actor:** administración.
**Flujo:** cambia el precio, el precio anterior, las unidades o la visibilidad de cualquier producto.
**Prueba:** `SecurityTest::testEveryAdminRouteRejectsGuestsAndCustomers`.
