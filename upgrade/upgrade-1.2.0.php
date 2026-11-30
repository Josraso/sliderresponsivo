<?php
/**
 * Slider Responsivo - actualización a 1.2.0
 *
 * - Las imágenes pasan de modules/sliderresponsivo/views/img/ a img/sliderresponsivo/
 *   (así no se pierden al actualizar o reinstalar el módulo).
 * - Recursos del front con actionFrontControllerSetMedia; el back office ya no usa hooks.
 * - Nuevas opciones con su valor por defecto.
 *
 * @author    PrestaShop
 * @copyright 2007-2026
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_2_0($module)
{
    $defaults = [
        'SLIDERRESPONSIVO_WEBP' => 1,
        'SLIDERRESPONSIVO_PAUSE_HOVER' => 1,
        'SLIDERRESPONSIVO_ARROWS' => 1,
        'SLIDERRESPONSIVO_DOTS' => 1,
        'SLIDERRESPONSIVO_CAPTION' => 0,
    ];
    foreach ($defaults as $key => $value) {
        if (Configuration::get($key) === false) {
            Configuration::updateValue($key, $value);
        }
    }

    // mover las imágenes a la carpeta nueva
    SliderResponsivo::prepareImageDir();
    $old = SliderResponsivo::getLegacyImageDir();
    $new = SliderResponsivo::getImageDir();
    if (is_dir($old) && is_writable($new)) {
        foreach ((array) glob($old . '*') as $file) {
            if (!preg_match('/\.(jpe?g|png|gif|webp)$/i', (string) $file)) {
                continue;
            }
            $target = $new . basename($file);
            if (is_file($file) && (file_exists($target) || @copy($file, $target))) {
                @unlink($file);
            }
        }
        // si algo no se pudo mover, el módulo lo sigue leyendo de la carpeta antigua
    }

    $module->registerHook('actionFrontControllerSetMedia');
    $module->registerHook('displayHome');
    foreach (['header', 'displayHeader', 'backOfficeHeader', 'displayBackOfficeHeader'] as $hook) {
        if ($module->isRegisteredInHook($hook)) {
            $module->unregisterHook($hook);
        }
    }

    return true;
}
