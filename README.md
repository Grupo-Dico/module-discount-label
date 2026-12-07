# LeanCommerce_DiscountLabel (module-discount-label)

Presentación de descuentos para Magento 2 Community Edition (cart y checkout). No cambia precios, reglas de carrito, cupones ni totales: solo muestra lo que calcula Magento.
Compatible con Magento 2.4.5 a 2.4.9, PHP >= 7.4 (verificado con PHPCompatibility 7.4-).

## Qué incluye

| Función | Dónde |
|---|---|
| **Etiqueta de ahorro** en el carrito: suma de `cantidad × (price − special_price)`. Se oculta con la opción en No o con ahorro 0. | Discount Label > General |
| **Cart Columns**: textos y colores de las columnas Normal y Descuento del carrito. El módulo solo guarda la configuración (`custom_discount_label/cart_columns/*`); la lee el tema. | Discount Label > Cart Columns |
| **Desglose de promociones** en carrito y resumen del checkout: una fila por regla, cupón por separado y total de descuentos. | Discount Label > Desglose de promociones |
| **Atributos del tercer precio** `al_pagar_precio` y `al_pagar_label` (solo si no existen). | Data patch |

Configuración: Stores > Configuration > LeanCommerce > Discount Label (alcance Default).

## Instalación

```bash
composer config repositories.leancommerce-discount-label vcs git@github.com:Grupo-Dico/module-discount-label.git
composer require leancommerce/module-discount-label
bin/magento module:enable LeanCommerce_DiscountLabel
bin/magento setup:upgrade
bin/magento setup:di:compile
bin/magento setup:static-content:deploy -f es_MX
bin/magento cache:flush
```

### Portales que ya tienen el módulo en `app/code`

Dico Centro trae `app/code/LeanCommerce/DiscountLabel`. Antes de instalar el paquete:

1. Borrar `app/code/LeanCommerce/DiscountLabel` (el paquete usa el mismo nombre de módulo y las mismas rutas de configuración, así que los valores guardados se conservan).
2. Instalar con composer como arriba.

### Portales con `GDMexico_DiscountBreakdown` (rama DW-450 de Moblum)

Este paquete reemplaza ese módulo. Borrar `app/code/GDMexico/DiscountBreakdown`, quitar `GDMexico_DiscountBreakdown` de `app/etc/config.php` e instalar el paquete. Con los dos activos se duplicaría el plugin de totales.

## Desglose de promociones

El plugin `Plugin/CartTotalRepositoryPlugin` agrega al segmento `discount` la extension attribute `discount_breakdown` (JSON con las filas y la configuración de textos y colores). Viaja en la carga inicial del checkout y en cada `totals-information`, por eso el cambio de cupón actualiza el bloque sin parpadeo.

- Las filas salen de `getDiscounts()` de los items o de la dirección.
- Si la suma de las filas difiere del descuento total por más de $0.05, no se envía el desglose y se muestra una sola fila con **Texto de la fila única** (por defecto *Descuento aplicado*).
- Con **Mostrar desglose de promociones** en No se muestra siempre esa fila única.
- Cupón: descripción `<prefijo> <código>`. Si la regla se llama igual que el código, se usa la etiqueta de tienda de la regla o **Texto para cupón sin nombre propio**.
- Los colores vacíos conservan el color del tema. Los valores se validan como `#rgb` / `#rrggbb` al guardar.
- Si el portal tiene `GDMexico_LabelCoupon`, un plugin desactiva su observer para no pisar las etiquetas de cada regla.

Para que una promoción y un cupón se sumen, en Marketing > Cart Price Rules la promoción debe tener *Discard subsequent rules* en No y prioridades que permitan ambas.

## Tercer precio y carga masiva

El módulo crea los atributos si faltan; **no modifica** los que ya existen. La carga usa el import estándar de productos (Agregar/Actualizar):

```csv
sku,store_view_code,al_pagar_label,al_pagar_precio,price,special_price
COL40794K1,,Precio El Mejor Fin,19998.33,11999,10559.12
```

- CSV UTF-8, punto decimal, sin símbolo ni separador de miles.
- Un SKU que no viene en el archivo no cambia.
- Después de importar: reindexar y limpiar caché.
- La visualización de los tres precios en ficha y listado depende del tema de cada portal (plantilla `final_price.phtml`), no de este módulo.

## Compatibilidad PHP 7.4

Sin constructor promotion, union types, `match`, `str_contains`, nullsafe ni argumentos nombrados. Comprobación:

```bash
vendor/bin/phpcs --standard=PHPCompatibility --runtime-set testVersion 7.4- --extensions=php,phtml .
```
