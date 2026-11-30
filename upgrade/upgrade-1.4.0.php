<?php
/**
 * Slider Responsivo
 *
 * @author    josra
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * 1.4.0: actualizaciones desde el servidor de josra, ancho completo y reparación de las tiendas
 * que tenían la 1.3.x (imágenes solo por idioma).
 */
function upgrade_module_1_4_0($module)
{
    // Tablas: vuelve a poner las columnas de imagen de la tabla principal si faltan (1.3.x) y las rellena
    if (!SliderResponsivo::ensureSchema()) {
        return false;
    }

    // Lo de la 1.2.0 (carpeta de imágenes fuera del módulo, enganches y opciones nuevas): las tiendas
    // que venían de la 1.3.x no lo ejecutaron. Repetirlo no hace daño.
    if (!function_exists('upgrade_module_1_2_0')) {
        include_once dirname(__FILE__) . '/upgrade-1.2.0.php';
    }
    if (!upgrade_module_1_2_0($module)) {
        return false;
    }

    if (Configuration::get('SLIDERRESPONSIVO_FULL_WIDTH') === false) {
        Configuration::updateValue('SLIDERRESPONSIVO_FULL_WIDTH', 0);
    }

    // Archivos que ya no se usan
    foreach (['deleteImage.php', 'models/ImagenResponsivaModelo.php', 'views/templates/admin/config_form.tpl'] as $file) {
        if (is_file(_PS_MODULE_DIR_ . $module->name . '/' . $file)) {
            @unlink(_PS_MODULE_DIR_ . $module->name . '/' . $file);
        }
    }

    return $module->getUpdater()->registerHooks();
}
