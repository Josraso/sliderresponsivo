# Changelog — Slider Responsivo

## 1.4.0 — 2026-11-30
- Actualizaciones desde el servidor de josra: el módulo avisa de las versiones nuevas y se actualiza desde su configuración (y en PrestaShop 8.1+ también desde Gestor de módulos > Actualizaciones).
- Licencia por dominio, que se exige o no desde el panel del servidor.
- Nueva opción «Ancho completo de pantalla» (estaba en la 1.3.x de julio).
- Las tiendas que tenían la 1.3.x (imágenes solo por idioma) se reparan solas al actualizar: se recuperan las columnas de imagen y cada diapositiva toma la imagen de su idioma por defecto. Antes el listado y el guardado daban error de base de datos.
- Se borran archivos que ya no se usan (`deleteImage.php` y restos de la 1.3.x).
- Autor del módulo: josra.

## 1.2.1 — 2026-10-20
- Imágenes fuera del módulo (`img/sliderresponsivo/`), para que no se pierdan al actualizar o reinstalar.
- WebP automático, reducción de tamaño al subir, efectos slide/fade/zoom, flechas, puntos, pausa y título opcionales.
- Enganches `actionFrontControllerSetMedia` y widget en lugar de `header` y `backOfficeHeader`.

## 1.1.0
- Imagen de escritorio y móvil opcional por idioma.

## 1.0.2
- Primera versión publicada.
