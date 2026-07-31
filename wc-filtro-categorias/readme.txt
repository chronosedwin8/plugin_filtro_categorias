=== WC Filtro de Categorías ===
Contributors: edwinortiz
Tags: woocommerce, categorias, filtro, tienda, productos
Requires at least: 5.6
Tested up to: 6.8
Requires PHP: 7.2
WC requires at least: 4.0
WC tested up to: 9.9
Stable tag: 1.0.0
License: GPLv2 or later

Añade un desplegable en la tienda para filtrar los productos por categoría, junto al selector de ordenación de WooCommerce.

== Descripción ==

Coloca un combo de categorías en la barra superior del catálogo (donde WooCommerce muestra "Orden por defecto"). Al elegir una categoría, el listado muestra únicamente los productos de esa categoría.

Características:

* Se coloca automáticamente junto al selector de ordenación, sin tocar el tema.
* Cuatro posiciones configurables + shortcode `[wc_filtro_categorias]`.
* Eliges exactamente qué categorías se listan y en qué orden: lista con casillas y arrastrar y soltar.
* Modo alternativo "todas las categorías" con exclusiones y ordenación automática (nombre, nº de productos u orden de WooCommerce).
* Listado jerárquico: las subcategorías aparecen indentadas bajo su padre.
* Opción de mostrar el número de productos de cada categoría.
* Opción de ocultar las categorías vacías.
* Modo AJAX opcional: el listado y la paginación se actualizan sin recargar.
* Compatible con la ordenación de WooCommerce (se conserva al filtrar).
* Compatible con HPOS.

== Instalación ==

1. Sube la carpeta `wc-filtro-categorias` a `/wp-content/plugins/`, o instala el ZIP desde Plugins > Añadir nuevo > Subir plugin.
2. Actívalo desde el menú Plugins.
3. Configúralo en WooCommerce > Filtro de Categorías.

== Preguntas frecuentes ==

= El combo aparece a la derecha del selector de ordenación y lo quiero a la izquierda =

Cambia la opción "Posición" en WooCommerce > Filtro de Categorías. Las dos primeras opciones invierten el orden.

= ¿Puedo decidir qué categorías salen y en qué orden? =

Sí. En WooCommerce > Filtro de Categorías elige "Solo las que yo elija, en el orden que yo defina", marca las categorías y arrástralas con el tirador de la izquierda hasta dejarlas en el orden deseado. Ese es el orden exacto del desplegable.

= ¿Funciona con la paginación? =

Sí. Al filtrar se vuelve a la página 1 y la paginación mantiene la categoría seleccionada.

= ¿Puedo ponerlo en otra página? =

Sí, con el shortcode `[wc_filtro_categorias]`. Admite los atributos `label` y `all_text`.

== Ganchos para desarrolladores ==

* `wcfc_should_display` (bool) — controla si el filtro se pinta en la pantalla actual.
* `wcfc_get_terms_args` (array) — argumentos de `get_terms()` para poblar el combo.
* `wcfc_form_action` (string) — URL de destino del formulario.
* `wcfc_filter_html` (string) — HTML final del combo.
* `wcfc_ajax_query_args` (array) — argumentos de la consulta AJAX de productos.
* Evento JS `wcfc_products_updated` en `document.body` tras cada refresco AJAX.

== Changelog ==

= 1.0.0 =
* Versión inicial.
