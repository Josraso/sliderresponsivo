<?php
/**
 * Slider Responsivo - desinstalación
 *
 * @author    PrestaShop
 * @copyright 2007-2026
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

// imágenes (carpeta actual y la de las versiones 1.1.x)
foreach ([SliderResponsivo::getImageDir(), SliderResponsivo::getLegacyImageDir()] as $dir) {
    if (!is_dir($dir)) {
        continue;
    }
    foreach (array_merge((array) glob($dir . '*'), (array) glob($dir . '.htaccess')) as $file) {
        if (is_file($file) && basename($file) !== 'index.php') {
            @unlink($file);
        }
    }
    if (is_dir($dir . 'cache')) {
        foreach ((array) array_merge((array) glob($dir . 'cache/*'), (array) glob($dir . 'cache/.htaccess')) as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        @rmdir($dir . 'cache');
    }
}
if (is_file(SliderResponsivo::getImageDir() . 'index.php')) {
    @unlink(SliderResponsivo::getImageDir() . 'index.php');
}
@rmdir(SliderResponsivo::getImageDir());

foreach (['sliderresponsivo_imagen_lang', 'sliderresponsivo_imagen'] as $table) {
    if (!Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . $table . '`')) {
        return false;
    }
}

return true;
