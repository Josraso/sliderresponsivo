<?php
/**
 * Slider Responsivo - consultas
 *
 * @author    PrestaShop
 * @copyright 2007-2026
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

class SliderResponsivo_SliderResponsivoModelo
{
    /**
     * Textos del idioma pedido y, si faltan (idioma añadido después), los del idioma por defecto.
     * La imagen del idioma, si existe, sustituye a la predeterminada.
     */
    protected function query($idLang, $onlyActive)
    {
        $idLang = (int) $idLang;
        $idDefault = (int) Configuration::get('PS_LANG_DEFAULT');
        $p = _DB_PREFIX_;

        $sql = 'SELECT i.`id_image`, i.`url`, i.`position`, i.`active`, i.`date_add`, i.`date_upd`,
                i.`desktop_image` AS default_desktop_image, i.`mobile_image` AS default_mobile_image,
                COALESCE(NULLIF(il.`title`, \'\'), ild.`title`, \'\') AS title,
                COALESCE(il.`description`, ild.`description`, \'\') AS description,
                COALESCE(NULLIF(il.`alt`, \'\'), ild.`alt`, \'\') AS alt,
                il.`desktop_image` AS lang_desktop_image, il.`mobile_image` AS lang_mobile_image,
                (SELECT COUNT(*) FROM `' . $p . 'sliderresponsivo_imagen_lang` x
                    WHERE x.`id_image` = i.`id_image` AND (x.`desktop_image` <> \'\' OR x.`mobile_image` <> \'\')) AS lang_images
            FROM `' . $p . 'sliderresponsivo_imagen` i
            LEFT JOIN `' . $p . 'sliderresponsivo_imagen_lang` il ON (il.`id_image` = i.`id_image` AND il.`id_lang` = ' . $idLang . ')
            LEFT JOIN `' . $p . 'sliderresponsivo_imagen_lang` ild ON (ild.`id_image` = i.`id_image` AND ild.`id_lang` = ' . $idDefault . ')
            ' . ($onlyActive ? 'WHERE i.`active` = 1' : '') . '
            ORDER BY i.`position` ASC, i.`id_image` ASC';

        $rows = Db::getInstance()->executeS($sql);
        if (!$rows) {
            return [];
        }
        foreach ($rows as &$row) {
            $row['desktop_image'] = !empty($row['lang_desktop_image']) ? $row['lang_desktop_image'] : $row['default_desktop_image'];
            $row['mobile_image'] = !empty($row['lang_mobile_image']) ? $row['lang_mobile_image'] : $row['default_mobile_image'];
            if (empty($row['mobile_image'])) {
                $row['mobile_image'] = $row['desktop_image'];
            }
        }
        unset($row);

        return $rows;
    }

    /** Imágenes activas, ordenadas */
    public function getActiveImages($idLang = null)
    {
        return $this->query($idLang ?: Context::getContext()->language->id, true);
    }

    /** Todas las imágenes (administración) */
    public function getAllImages($idLang = null)
    {
        return $this->query($idLang ?: Context::getContext()->language->id, false);
    }

    public function getTotalImages()
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'sliderresponsivo_imagen`');
    }

    public function getTotalActiveImages()
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'sliderresponsivo_imagen` WHERE `active` = 1');
    }
}
