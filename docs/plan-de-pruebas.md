# Plan de pruebas

## Cómo se prueba

Las pruebas usan PHPUnit y una base de PostgreSQL real llamada `marketapp_test`, distinta de la de la tienda.

- `tests/bootstrap.php` borra esa base, la crea de nuevo y aplica los archivos de `database/`.
- Antes de cada prueba, `ShopTestCase` vacía las tablas y vuelve a cargar la feria de muestra. Así ninguna prueba depende de lo que hizo otra.
- Las pruebas no encienden un servidor: crean un `Request` y se lo entregan a `App`, igual que lo haría `public/index.php`. Revisan el estado HTTP, las redirecciones, el HTML y lo que quedó en la base.
- Las fotos se prueban con imágenes que se generan en el momento con GD.
- La compra simultánea lanza seis procesos de PHP a la vez.

```bash
composer install
composer test
```

GitHub Actions las corre en cada envío a `main` y en cada pull request, con PostgreSQL 16 (`.github/workflows/pruebas.yml`).

## Qué se cubre

**54 pruebas en 5 archivos.** Cada fila dice qué se comprueba y por qué importa.

### Seguridad: `SecurityTest.php`

| Prueba | Qué comprueba |
|---|---|
| `testSqlInjectionDoesNotLogIn` | Tres ataques clásicos en el correo y la contraseña no abren la sesión ni borran tablas |
| `testSqlInjectionInSearchFindsNothing` | Un ataque en la búsqueda o en el orden no rompe la consulta |
| `testPasswordIsStoredHashed` | La contraseña no se guarda tal cual |
| `testEveryAdminRouteRejectsGuestsAndCustomers` | Recorre todas las rutas `/admin`: sin sesión van a entrar, y con cuenta normal responden 403 |
| `testEveryPostRouteNeedsTheFormToken` | Recorre todos los formularios: sin el código de sesión responden 403 |
| `testNamesAreEscaped` | Un nombre con `<script>` se muestra como texto |
| `testBlocksAfterFiveWrongPasswords` | El sexto intento espera 15 minutos |
| `testChangingPasswordClosesOtherSessions` | Al cambiar la contraseña, se cierran las demás sesiones |
| `testDoesNotRedirectToOtherSites` | `volver=https://malo.example` no lleva a otro sitio |
| `testOnlyRealImagesAreAccepted` | La foto de perfil rechaza lo que no es imagen, quita el código pegado y solo la ve su dueño |
| `testSecurityHeaders` | Se envían la política de contenido y `nosniff` |

### Cuentas: `UsersTest.php`

| Prueba | Qué comprueba |
|---|---|
| `testRegistersWithoutAddress` | El registro funciona sin dirección y guarda el correo en minúsculas |
| `testCannotChooseItsOwnRole` | Enviar `role=admin` en el registro no da permisos |
| `testExplainsWhatIsWrong` | Los errores se explican y la contraseña no vuelve en el HTML |
| `testEmailCannotBeRepeated` | No hay dos cuentas con el mismo correo |
| `testAdminEditsAPerson` | La administración edita los datos de una cuenta |
| `testDeactivatedPersonIsSignedOut` | Una cuenta desactivada pierde la sesión y no puede entrar |
| `testDeletesOnlyByPost` | Solo se borra por POST, nunca la propia cuenta, y el correo queda libre |
| `testChangingEmailNeedsThePassword` | Cambiar el correo pide la contraseña |

### Compras: `OrdersTest.php`

| Prueba | Qué comprueba |
|---|---|
| `testTotals` | Subtotal, cupón, envío gratis desde $ 150.000 y retiro sin envío |
| `testGuestCartIsKeptAfterLogin` | El carrito sin cuenta se conserva al entrar |
| `testCompletesAnOrder` | Compra con cupón, descuenta unidades, vacía el carrito y el cupón no se repite |
| `testThePriceComesFromTheDatabase` | Un monto falso en el formulario no crea el pedido (409) |
| `testCannotBuyMoreThanTheStock` | No se vende más de lo disponible |
| `testOthersCannotSeeMyOrder` | Un pedido ajeno responde 404 |
| `testTwoPeopleCannotBuyTheLastUnit` | Seis compras simultáneas de la última unidad: solo una pasa |
| `testFavorites` | Favoritos pide sesión, agrega y quita |
| `testSearchIgnoresAccents` | «CAMARA» encuentra «Cámara» |

### Feria pública: `SellersTest.php`

| Prueba | Qué comprueba |
|---|---|
| `testThePublicSeesOnlyApprovedSellers` | Una solicitud pendiente no aparece; la página de un emprendimiento muestra solo sus productos y su WhatsApp |
| `testFiltersByNeighborhood` | El filtro por barrio funciona y un barrio inexistente responde 404 |
| `testTheProductPageSaysWhoMakesIt` | La ficha enlaza al emprendimiento y muestra más productos suyos |
| `testSearchFindsSellersAndNeighborhoods` | Se busca por emprendimiento y por barrio |
| `testGuestsMustSignInToApply` | Sin sesión no se puede pedir entrar |
| `testApplyingCreatesAPendingRequest` | La solicitud queda pendiente, no abre el panel ni la página pública, y no hay dos por cuenta |
| `testTheRulesMustBeAccepted` | Sin aceptar las reglas o con datos inválidos, se explica qué falta |
| `testAdminApprovesAndThePanelOpens` | Al aprobar, se abren el panel y la página pública, y queda el mensaje |
| `testAdminCannotSendBackToPending` | No se acepta un estado inventado ni volver a pendiente |
| `testPausingHidesTheProducts` | Pausar esconde productos, ficha, página y carrito, y cierra el panel |
| `testSlugsAreReadableAndUnique` | Enlaces sin tildes ni símbolos, sin repetirse |
| `testHomeShowsTheImpactOnTheNeighborhood` | La portada cuenta emprendimientos, barrios, productos y lo vendido |

### Panel del emprendimiento: `PanelTest.php`

| Prueba | Qué comprueba |
|---|---|
| `testEveryPanelRouteNeedsAnApprovedSeller` | Recorre todas las rutas `/panel`: sin sesión, con cuenta normal o con solicitud pendiente, ninguna se abre |
| `testPublishesAProductWithAPhoto` | Publica con foto; la foto sale en WebP de 720 × 800 con caché larga y el producto aparece en la feria |
| `testOnlyRealImagesArePublished` | Un script con nombre de imagen se rechaza; el código pegado a una imagen real desaparece |
| `testExplainsWhatIsMissing` | Foto, precio, categoría y precio anterior inválidos se explican |
| `testCannotTouchAnotherSellersProduct` | El producto de otro responde 404 al abrirlo y al guardarlo |
| `testTheSellerComesFromTheSessionNotTheForm` | Enviar `seller_id` de otro no sirve |
| `testEditingReplacesTheOldPhoto` | La foto anterior se borra y un producto oculto no se muestra |
| `testStorePhotoAndStory` | Se cambian la portada (1200 × 600) y la historia, sin cambiar el enlace |
| `testAnOrderIsSplitBySeller` | Un pedido de dos emprendimientos se divide y cada uno ve solo lo suyo |
| `testTheStatusFollowsTheSteps` | No se saltan pasos, lo entregado no cambia y quien compra ve el avance |
| `testCancellingReturnsTheUnits` | Cancelar devuelve las unidades solo de esa parte |
| `testCannotMoveAnotherSellersOrder` | No se puede mover un pedido ajeno |
| `testPickupIsFreeAndNeedsNoAddress` | El retiro no cobra envío, no pide dirección y muestra dónde retirar |
| `testHomeDeliveryNeedsAnAddress` | El domicilio pide dirección |

## Pruebas manuales antes de publicar

Lo que las pruebas automáticas no ven. Se revisa en un navegador real:

1. **Diseño:** portada, catálogo, ficha, emprendimiento, carrito, pago y panel, en una pantalla de computador (1440 px) y en un teléfono (390 px), en modo claro y oscuro.
2. **Vista previa de la foto:** al elegir una imagen en «Publicar producto» se ve antes de enviarla.
3. **Retiro:** al elegir «Lo retiro yo», el campo de dirección desaparece.
4. **Sin JavaScript:** el carrito, los favoritos y los formularios siguen funcionando, solo que recargan la página.
5. **Consola:** sin errores ni peticiones fallidas.
6. **Teclado:** se puede recorrer todo con Tab, y el foco se ve.

## Qué no se prueba

- Correos y pagos en línea: la feria no los tiene.
- El rendimiento con miles de productos.
