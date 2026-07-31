# WC Filtro de Categorías

Plugin de WordPress/WooCommerce que añade un desplegable en la tienda para filtrar los productos por categoría, junto al selector de ordenación de WooCommerce.

## Características

- Se coloca automáticamente junto al selector de ordenación, sin tocar el tema.
- Cuatro posiciones configurables + shortcode `[wc_filtro_categorias]`.
- Eliges exactamente qué categorías se listan y en qué orden: lista con casillas y arrastrar y soltar.
- Modo alternativo "todas las categorías" con exclusiones y ordenación automática (nombre, nº de productos u orden de WooCommerce).
- Listado jerárquico: las subcategorías aparecen indentadas bajo su padre.
- Opción de mostrar el número de productos de cada categoría.
- Opción de ocultar las categorías vacías.
- Modo AJAX opcional: el listado y la paginación se actualizan sin recargar.
- Compatible con la ordenación de WooCommerce (se conserva al filtrar).
- Compatible con HPOS.

## Requisitos

| Requisito | Versión |
| --- | --- |
| WordPress | 5.6 o superior (probado hasta 6.8) |
| WooCommerce | 4.0 o superior (probado hasta 9.9) |
| PHP | 7.2 o superior |

## Instalación

1. Sube la carpeta `wc-filtro-categorias` a `/wp-content/plugins/`, o genera un ZIP de esa carpeta e instálalo desde **Plugins > Añadir nuevo > Subir plugin**.
2. Actívalo desde el menú **Plugins**.
3. Configúralo en **WooCommerce > Filtro de Categorías**.

## Uso

El filtro aparece automáticamente en el catálogo. Para colocarlo en otra página usa el shortcode:

```
[wc_filtro_categorias label="Categoría" all_text="Todas las categorías"]
```

## Ganchos para desarrolladores

- `wcfc_should_display` (bool) — controla si el filtro se pinta en la pantalla actual.
- `wcfc_get_terms_args` (array) — argumentos de `get_terms()` para poblar el combo.
- `wcfc_form_action` (string) — URL de destino del formulario.
- `wcfc_filter_html` (string) — HTML final del combo.
- `wcfc_ajax_query_args` (array) — argumentos de la consulta AJAX de productos.
- Evento JS `wcfc_products_updated` en `document.body` tras cada refresco AJAX.

## Estructura

```
wc-filtro-categorias/
├── wc-filtro-categorias.php     Archivo principal del plugin
├── uninstall.php                Limpieza de opciones al desinstalar
├── readme.txt                   Readme en formato WordPress.org
├── includes/
│   ├── class-wcfc-settings.php  Pantalla de ajustes
│   ├── class-wcfc-frontend.php  Render del filtro en la tienda
│   └── class-wcfc-ajax.php      Filtrado sin recargar
└── assets/
    ├── css/                     Estilos de admin y frontend
    └── js/                      Scripts de admin y frontend
```

## Licencia

GPLv2 o posterior.
