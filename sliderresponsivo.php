<?php
/**
 * Slider Responsivo
 *
 * Slider con imagen distinta para escritorio y móvil (y, opcionalmente, por idioma).
 *
 * @author    josra
 * @copyright 2025-2026 josra
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/SliderresponsivoUpdater.php';
require_once dirname(__FILE__) . '/models/SliderResponsivoModelo.php';

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

class SliderResponsivo extends Module implements WidgetInterface
{
    /** Carpeta de las imágenes, fuera del módulo para que no se pierdan al actualizar/reinstalar */
    const IMG_FOLDER = 'sliderresponsivo';

    const MAX_UPLOAD = 8388608; // 8 MB

    /** @var array configuración => valor por defecto */
    protected static $defaults = [
        'SLIDERRESPONSIVO_WIDTH_DESKTOP' => 1920,
        'SLIDERRESPONSIVO_HEIGHT_DESKTOP' => 600,
        'SLIDERRESPONSIVO_WIDTH_MOBILE' => 768,
        'SLIDERRESPONSIVO_HEIGHT_MOBILE' => 500,
        'SLIDERRESPONSIVO_QUALITY' => 85,
        'SLIDERRESPONSIVO_WEBP' => 1,
        'SLIDERRESPONSIVO_EFFECT' => 'slide',
        'SLIDERRESPONSIVO_AUTOPLAY' => 1,
        'SLIDERRESPONSIVO_AUTOPLAY_SPEED' => 5000,
        'SLIDERRESPONSIVO_PAUSE_HOVER' => 1,
        'SLIDERRESPONSIVO_ARROWS' => 1,
        'SLIDERRESPONSIVO_DOTS' => 1,
        'SLIDERRESPONSIVO_CAPTION' => 0,
        'SLIDERRESPONSIVO_FULL_WIDTH' => 0,
    ];

    /** @var array diapositivas ya calculadas por idioma (cabecera + widget en la misma página) */
    protected static $slidesCache = [];

    public function __construct()
    {
        $this->name = 'sliderresponsivo';
        $this->tab = 'front_office_features';
        $this->version = '1.4.0';
        $this->author = 'josra';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('Slider Responsivo');
        $this->description = $this->l('Módulo de slider con imágenes específicas para escritorio y móvil');
        $this->confirmUninstall = $this->l('¿Está seguro que desea desinstalar este módulo? Se borrarán las imágenes del slider.');
        $this->ps_versions_compliancy = ['min' => '1.7.0.0', 'max' => '9.99.99'];
    }

    /* ------------------------------------------------------------------ */
    /*  Instalación                                                        */
    /* ------------------------------------------------------------------ */

    public function install()
    {
        if (!(bool) include dirname(__FILE__) . '/sql/instalar.php') {
            return false;
        }

        foreach (self::$defaults as $key => $value) {
            if (Configuration::get($key) === false) {
                Configuration::updateValue($key, $value);
            }
        }

        self::prepareImageDir();

        return parent::install()
            && $this->registerHook('displayHome')
            && $this->registerHook('actionFrontControllerSetMedia')
            && $this->getUpdater()->registerHooks();
    }

    public function uninstall()
    {
        // aviso al servidor de actualizaciones (nunca impide desinstalar)
        $this->getUpdater()->notifyUninstall();

        if (!(bool) include dirname(__FILE__) . '/sql/desinstalar.php') {
            return false;
        }

        foreach (array_keys(self::$defaults) as $key) {
            Configuration::deleteByName($key);
        }
        Configuration::deleteByName('SLIDERRESPONSIVO_UPD_TS');
        Configuration::deleteByName('SLIDERRESPONSIVO_UPD_INFO');
        Configuration::deleteByName('SLIDERRESPONSIVO_UPD_SU');
        Configuration::deleteByName('SLIDERRESPONSIVO_UPD_LT');

        return parent::uninstall();
    }

    /* ------------------------------------------------------------------ */
    /*  Actualizaciones                                                    */
    /* ------------------------------------------------------------------ */

    public function getUpdater()
    {
        return new SliderresponsivoUpdater($this);
    }

    /** Aviso periódico al servidor de actualizaciones (solo en el back-office) */
    public function hookActionAdminControllerSetMedia($params)
    {
        $this->getUpdater()->maybePing();
    }

    /** PS 8.1+: la versión nueva aparece en Gestor de módulos > Actualizaciones */
    public function hookActionListModules($params)
    {
        return $this->getUpdater()->getNativeModuleList();
    }

    /**
     * Repara las tablas si vienen de otra versión del módulo. La 1.3.x de julio guardaba las imágenes
     * solo por idioma y quitó las columnas de la tabla principal: sin ellas fallan el listado y el guardado.
     * Se ejecuta en el upgrade y al abrir la configuración (por si se actualizó subiendo archivos por FTP).
     *
     * @return bool
     */
    public static function ensureSchema()
    {
        $db = Db::getInstance();
        $main = _DB_PREFIX_ . 'sliderresponsivo_imagen';
        $lang = _DB_PREFIX_ . 'sliderresponsivo_imagen_lang';
        if (!$db->executeS('SHOW TABLES LIKE \'' . pSQL($main) . '\'')) {
            return (bool) include dirname(__FILE__) . '/sql/instalar.php';
        }

        $ok = true;
        foreach ([$main => 'url', $lang => 'alt'] as $table => $after) {
            $columns = [];
            foreach ((array) $db->executeS('SHOW COLUMNS FROM `' . $table . '`') as $c) {
                $columns[] = $c['Field'];
            }
            if (!in_array('desktop_image', $columns, true)) {
                $ok = $db->execute('ALTER TABLE `' . $table . '` ADD `desktop_image` varchar(255) NOT NULL DEFAULT \'\' AFTER `' . ($table === $main ? 'id_image' : $after) . '`') && $ok;
            }
            if (!in_array('mobile_image', $columns, true)) {
                $ok = $db->execute('ALTER TABLE `' . $table . '` ADD `mobile_image` varchar(255) NOT NULL DEFAULT \'\' AFTER `desktop_image`') && $ok;
            }
        }
        if (!$ok) {
            return false;
        }

        // Diapositivas sin imagen principal (venían de la 1.3.x): se toma la del idioma por defecto o, si no tiene, la de otro idioma
        $idDefault = (int) Configuration::get('PS_LANG_DEFAULT');
        $empty = $db->executeS('SELECT `id_image` FROM `' . $main . '` WHERE `desktop_image` = \'\' OR `desktop_image` IS NULL');
        foreach ((array) $empty as $row) {
            $id = (int) $row['id_image'];
            $src = $db->getRow('SELECT `desktop_image`, `mobile_image` FROM `' . $lang . '`
                WHERE `id_image` = ' . $id . ' AND `desktop_image` <> \'\' AND `desktop_image` IS NOT NULL
                ORDER BY (`id_lang` = ' . $idDefault . ') DESC, `id_lang` ASC');
            if ($src) {
                $db->update('sliderresponsivo_imagen', [
                    'desktop_image' => pSQL($src['desktop_image']),
                    'mobile_image' => pSQL($src['mobile_image'] ? $src['mobile_image'] : $src['desktop_image']),
                ], '`id_image` = ' . $id);
            }
        }

        return true;
    }

    /** Carpeta física de las imágenes */
    public static function getImageDir()
    {
        return _PS_IMG_DIR_ . self::IMG_FOLDER . '/';
    }

    /** URL de las imágenes */
    public static function getImageUri()
    {
        return _PS_IMG_ . self::IMG_FOLDER . '/';
    }

    /** Carpeta antigua (hasta la 1.1.x las imágenes iban dentro del módulo) */
    public static function getLegacyImageDir()
    {
        return _PS_MODULE_DIR_ . 'sliderresponsivo/views/img/';
    }

    /** Crea la carpeta de imágenes y le impide ejecutar scripts */
    public static function prepareImageDir()
    {
        $dir = self::getImageDir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (!is_dir($dir)) {
            return false;
        }
        if (!file_exists($dir . 'index.php')) {
            @file_put_contents($dir . 'index.php', "<?php\nheader('Location: ../../');\nexit;\n");
        }
        if (!file_exists($dir . '.htaccess')) {
            @file_put_contents(
                $dir . '.htaccess',
                "<FilesMatch \"\\.(php[0-9]?|phtml|phar|pl|py|cgi|asp|aspx|sh|exe|js|html?)$\">\n"
                . "    <IfModule mod_authz_core.c>\n        Require all denied\n    </IfModule>\n"
                . "    <IfModule !mod_authz_core.c>\n        Order allow,deny\n        Deny from all\n    </IfModule>\n"
                . "</FilesMatch>\n"
                . "<IfModule mod_php.c>\n    php_flag engine off\n</IfModule>\n"
                . "<IfModule mod_php7.c>\n    php_flag engine off\n</IfModule>\n"
            );
        }

        return is_writable($dir);
    }

    /* ------------------------------------------------------------------ */
    /*  Front office                                                       */
    /* ------------------------------------------------------------------ */

    protected static function conf($key)
    {
        $value = Configuration::get($key);
        if ($value === false || $value === '' || $value === null) {
            return self::$defaults[$key];
        }

        return $value;
    }

    public function hookActionFrontControllerSetMedia()
    {
        if (!$this->getSlides()) {
            return;
        }

        $this->context->controller->registerStylesheet(
            'module-sliderresponsivo',
            'modules/' . $this->name . '/views/css/front.css',
            ['media' => 'all', 'priority' => 150]
        );
        $this->context->controller->registerJavascript(
            'module-sliderresponsivo',
            'modules/' . $this->name . '/views/js/front.js',
            ['position' => 'bottom', 'priority' => 150]
        );
    }

    /**
     * Diapositivas activas del idioma actual, listas para pintar.
     *
     * @return array
     */
    public function getSlides()
    {
        $idLang = (int) $this->context->language->id;
        if (isset(self::$slidesCache[$idLang])) {
            return self::$slidesCache[$idLang];
        }

        $model = new SliderResponsivo_SliderResponsivoModelo();
        $rows = $model->getActiveImages($idLang);
        $slides = [];
        foreach ($rows as $row) {
            $desktop = $this->getImageInfo($row['desktop_image']);
            if (!$desktop) {
                continue; // el archivo no existe: mejor no pintar un hueco
            }
            $mobile = $this->getImageInfo($row['mobile_image']);
            if (!$mobile) {
                $mobile = $desktop;
            }
            $url = trim((string) $row['url']);
            $title = (string) $row['title'];
            $alt = trim((string) $row['alt']) !== '' ? (string) $row['alt'] : $title;

            $slides[] = [
                'id' => (int) $row['id_image'],
                'title' => $title,
                'description' => trim(strip_tags((string) $row['description'])),
                'description_html' => nl2br(htmlspecialchars(trim(strip_tags((string) $row['description'])), ENT_QUOTES, 'UTF-8')),
                'alt' => $alt,
                'url' => $url,
                'external' => $url !== '' && $this->isExternalUrl($url),
                'desktop' => $desktop,
                'mobile' => $mobile,
            ];
        }

        return self::$slidesCache[$idLang] = $slides;
    }

    /**
     * URL, URL webp (si existe) y medidas reales de una imagen guardada.
     *
     * @return array|false
     */
    protected function getImageInfo($file)
    {
        $file = basename((string) $file);
        if ($file === '') {
            return false;
        }
        if (file_exists(self::getImageDir() . $file)) {
            $dir = self::getImageDir();
            $uri = self::getImageUri();
        } elseif (file_exists(self::getLegacyImageDir() . $file)) {
            // imágenes de la 1.1.x que no se pudieron mover
            $dir = self::getLegacyImageDir();
            $uri = $this->_path . 'views/img/';
        } else {
            return false;
        }

        $size = @getimagesize($dir . $file);
        $webp = '';
        $base = pathinfo($file, PATHINFO_FILENAME) . '.webp';
        if (Tools::strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'webp' && file_exists($dir . $base)) {
            $webp = $uri . $base;
        }

        return [
            'src' => $uri . $file . '?v=' . (int) @filemtime($dir . $file),
            'webp' => $webp ? $webp . '?v=' . (int) @filemtime($dir . $base) : '',
            'width' => $size ? (int) $size[0] : 0,
            'height' => $size ? (int) $size[1] : 0,
        ];
    }

    protected function isExternalUrl($url)
    {
        if (!preg_match('#^(https?:)?//#i', $url)) {
            return false;
        }
        $host = Tools::strtolower((string) parse_url($url, PHP_URL_HOST));
        $own = [
            Tools::strtolower(Tools::getShopDomain(false)),
            Tools::strtolower(Tools::getShopDomainSsl(false)),
        ];
        $strip = function ($h) {
            return preg_replace('#^www\.#', '', $h);
        };

        return $host !== '' && !in_array($strip($host), array_map($strip, $own), true);
    }

    public function getWidgetVariables($hookName, array $configuration)
    {
        $slides = $this->getSlides();
        $effect = (string) self::conf('SLIDERRESPONSIVO_EFFECT');

        return [
            'sr_slides' => $slides,
            'sr_config' => [
                'effect' => in_array($effect, ['slide', 'fade', 'zoom'], true) ? $effect : 'slide',
                'autoplay' => (int) self::conf('SLIDERRESPONSIVO_AUTOPLAY') && count($slides) > 1 ? 1 : 0,
                'speed' => max(1000, (int) self::conf('SLIDERRESPONSIVO_AUTOPLAY_SPEED')),
                'pause' => (int) self::conf('SLIDERRESPONSIVO_PAUSE_HOVER'),
                'arrows' => (int) self::conf('SLIDERRESPONSIVO_ARROWS'),
                'dots' => (int) self::conf('SLIDERRESPONSIVO_DOTS'),
                'caption' => (int) self::conf('SLIDERRESPONSIVO_CAPTION'),
                'breakpoint' => max(1, (int) self::conf('SLIDERRESPONSIVO_WIDTH_MOBILE')),
                'full_width' => (int) self::conf('SLIDERRESPONSIVO_FULL_WIDTH'),
            ],
            'sr_hook' => (string) $hookName,
        ];
    }

    public function renderWidget($hookName, array $configuration)
    {
        $vars = $this->getWidgetVariables($hookName, $configuration);
        if (empty($vars['sr_slides'])) {
            return '';
        }
        $this->smarty->assign($vars);

        return $this->fetch('module:' . $this->name . '/views/templates/hook/slider.tpl');
    }

    /* ------------------------------------------------------------------ */
    /*  Back office                                                        */
    /* ------------------------------------------------------------------ */

    /** URL de configuración del módulo (vale en 1.7, 8 y 9) */
    protected function getModuleUrl(array $extra = [])
    {
        $url = $this->getConfigureBaseUrl() . '&token=' . Tools::getAdminTokenLite('AdminModules')
            . '&srtoken=' . $this->getModuleToken();
        if ($extra) {
            $url .= '&' . http_build_query($extra);
        }

        return $url;
    }

    /**
     * Enlace a "Configurar" sin token. En PS 9 la página es de Symfony: hay que pedir el enlace con el
     * parámetro configure para que PrestaShop genere esa ruta (si se añade después, lleva a la lista de módulos).
     */
    protected function getConfigureBaseUrl()
    {
        $params = ['configure' => $this->name, 'tab_module' => $this->tab, 'module_name' => $this->name];
        $url = $this->context->link->getAdminLink('AdminModules', false, [], $params);
        if (strpos($url, 'configure') === false) {
            // versiones antiguas sin el 4º parámetro
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($params);
        }

        return $url;
    }

    /**
     * Token propio del módulo. No se compara el "token" de PrestaShop porque en PS 9 es un token CSRF
     * de Symfony que cambia de valor en cada petición (por eso salía "Token de seguridad inválido").
     */
    protected function getModuleToken()
    {
        $idEmployee = isset($this->context->employee->id) ? (int) $this->context->employee->id : 0;

        return Tools::substr(hash_hmac('sha256', $this->name . '|' . $idEmployee, _COOKIE_KEY_), 0, 32);
    }

    protected function isValidToken()
    {
        $token = (string) Tools::getValue('srtoken');

        return $token !== '' && hash_equals($this->getModuleToken(), $token);
    }

    protected function jsonResponse(array $data)
    {
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode($data));
    }

    public function getContent()
    {
        self::prepareImageDir();
        self::ensureSchema();

        // respuestas AJAX
        if (Tools::getValue('srAction')) {
            $this->processAjax((string) Tools::getValue('srAction'));
        }

        $updater = $this->getUpdater();
        $output = $updater->processRequest();
        $messages = [
            1 => $this->l('Imagen eliminada'),
            3 => $this->l('Imagen añadida'),
            4 => $this->l('Imagen actualizada'),
            6 => $this->l('Configuración guardada'),
        ];
        $conf = (int) Tools::getValue('srconf');
        if (isset($messages[$conf])) {
            $output .= $this->displayConfirmation($messages[$conf]);
        }
        $errors = $this->postProcess();
        foreach ($errors as $error) {
            $output .= $this->displayError($error);
        }

        if (!is_writable(self::getImageDir())) {
            $output .= $this->displayWarning(sprintf(
                $this->l('La carpeta %s no tiene permisos de escritura: no se podrán subir imágenes.'),
                'img/' . self::IMG_FOLDER . '/'
            ));
        }
        if (!function_exists('imagecreatetruecolor')) {
            $output .= $this->displayWarning($this->l('El servidor no tiene la extensión GD de PHP: las imágenes se guardarán sin redimensionar.'));
        }

        $this->addAdminMedia();

        $forms = $this->renderImageList() . $this->renderConfigForm();
        $info = $updater->getInfo();
        $panel = $updater->renderPanel();

        return !empty($info['update_available'])
            ? $output . $panel . $forms
            : $output . $forms . $panel;
    }

    protected function addAdminMedia()
    {
        $controller = $this->context->controller;
        $controller->addJqueryUI('ui.sortable');
        $controller->addCSS($this->_path . 'views/css/back.css');
        $controller->addJS($this->_path . 'views/js/back.js');

        Media::addJsDef([
            'sliderResponsivoAdmin' => [
                'url' => $this->getModuleUrl(),
                'i18n' => [
                    'editTitle' => $this->l('Editar imagen'),
                    'addTitle' => $this->l('Añadir nueva imagen'),
                    'loadError' => $this->l('Error al cargar la imagen'),
                    'statusUpdated' => $this->l('Estado actualizado'),
                    'statusError' => $this->l('Error al actualizar el estado'),
                    'positionsUpdated' => $this->l('Orden guardado'),
                    'positionsError' => $this->l('Error al guardar el orden'),
                    'confirmDelete' => $this->l('¿Eliminar esta imagen? Esta acción no se puede deshacer.'),
                    'enabled' => $this->l('Activa'),
                    'disabled' => $this->l('Desactivada'),
                    'tooBig' => sprintf($this->l('La imagen pesa más de %s'), $this->formatBytes($this->getUploadLimit())),
                ],
                'maxSize' => $this->getUploadLimit(),
            ],
        ]);
    }

    /** Límite real de subida: el menor entre el del módulo y el de PHP */
    protected function getUploadLimit()
    {
        $limit = self::MAX_UPLOAD;
        foreach (['upload_max_filesize', 'post_max_size'] as $ini) {
            $bytes = $this->iniBytes(ini_get($ini));
            if ($bytes > 0 && $bytes < $limit) {
                $limit = $bytes;
            }
        }

        return $limit;
    }

    protected function iniBytes($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return 0;
        }
        $unit = Tools::strtolower(substr($value, -1));
        $num = (float) $value;
        switch ($unit) {
            case 'g':
                $num *= 1024;
                // no break
            case 'm':
                $num *= 1024;
                // no break
            case 'k':
                $num *= 1024;
        }

        return (int) $num;
    }

    protected function formatBytes($bytes)
    {
        return round($bytes / 1048576, 1) . ' MB';
    }

    /* ---------------- AJAX ---------------- */

    protected function processAjax($action)
    {
        if (!$this->isValidToken()) {
            $this->jsonResponse(['success' => false, 'message' => $this->l('Token de seguridad inválido. Recargue la página.')]);
        }
        $db = Db::getInstance();

        switch ($action) {
            case 'getImage':
                $id = (int) Tools::getValue('id_image');
                $row = $db->getRow('SELECT * FROM `' . _DB_PREFIX_ . 'sliderresponsivo_imagen` WHERE `id_image` = ' . $id);
                if (!$row) {
                    $this->jsonResponse(['success' => false, 'message' => $this->l('La imagen no existe')]);
                }
                $langs = [];
                foreach ((array) $db->executeS('SELECT * FROM `' . _DB_PREFIX_ . 'sliderresponsivo_imagen_lang` WHERE `id_image` = ' . $id) as $l) {
                    $langs[(int) $l['id_lang']] = [
                        'title' => (string) $l['title'],
                        'description' => (string) $l['description'],
                        'alt' => (string) $l['alt'],
                        'desktop_url' => $this->adminImageUrl($l['desktop_image']),
                        'mobile_url' => $this->adminImageUrl($l['mobile_image']),
                    ];
                }
                $this->jsonResponse(['success' => true, 'image' => [
                    'id_image' => (int) $row['id_image'],
                    'url' => (string) $row['url'],
                    'active' => (int) $row['active'],
                    'desktop_url' => $this->adminImageUrl($row['desktop_image']),
                    'mobile_url' => $this->adminImageUrl($row['mobile_image']),
                    'languages' => $langs,
                ]]);
                // no break
            case 'toggleStatus':
                $id = (int) Tools::getValue('id_image');
                $active = $db->getValue('SELECT `active` FROM `' . _DB_PREFIX_ . 'sliderresponsivo_imagen` WHERE `id_image` = ' . $id);
                if ($active === false) {
                    $this->jsonResponse(['success' => false, 'message' => $this->l('La imagen no existe')]);
                }
                $new = $active ? 0 : 1;
                $ok = $db->update('sliderresponsivo_imagen', ['active' => $new, 'date_upd' => date('Y-m-d H:i:s')], '`id_image` = ' . $id);
                $this->clearCache();
                $this->jsonResponse(['success' => (bool) $ok, 'status' => $new]);
                // no break
            case 'positions':
                $ids = Tools::getValue('order');
                if (!is_array($ids)) {
                    $this->jsonResponse(['success' => false]);
                }
                $ok = true;
                $pos = 1;
                foreach ($ids as $id) {
                    $ok = $db->update('sliderresponsivo_imagen', ['position' => $pos++], '`id_image` = ' . (int) $id) && $ok;
                }
                $this->clearCache();
                $this->jsonResponse(['success' => (bool) $ok]);
        }
        $this->jsonResponse(['success' => false]);
    }

    /** URL de una imagen para el back office (cadena vacía si no existe) */
    protected function adminImageUrl($file)
    {
        $info = $this->getImageInfo($file);

        return $info ? $info['src'] : '';
    }

    /* ---------------- Acciones ---------------- */

    /**
     * @return array errores
     */
    protected function postProcess()
    {
        $hasAction = Tools::isSubmit('submitSliderResponsivoConfig') || Tools::isSubmit('submitImage') || Tools::isSubmit('deleteImage');
        if (!$hasAction) {
            return [];
        }
        if (!$this->isValidToken()) {
            return [$this->l('Token de seguridad inválido. Recargue la página e inténtelo de nuevo.')];
        }

        if (Tools::isSubmit('submitSliderResponsivoConfig')) {
            return $this->processConfig();
        }
        if (Tools::isSubmit('deleteImage')) {
            return $this->processDelete((int) Tools::getValue('id_image'));
        }

        return $this->processImage();
    }

    protected function processConfig()
    {
        $errors = [];
        $values = [];
        $ints = [
            'SLIDERRESPONSIVO_WIDTH_DESKTOP' => [100, 6000, $this->l('El ancho de escritorio debe estar entre 100 y 6000 px')],
            'SLIDERRESPONSIVO_HEIGHT_DESKTOP' => [50, 6000, $this->l('La altura de escritorio debe estar entre 50 y 6000 px')],
            'SLIDERRESPONSIVO_WIDTH_MOBILE' => [100, 3000, $this->l('El ancho de móvil debe estar entre 100 y 3000 px')],
            'SLIDERRESPONSIVO_HEIGHT_MOBILE' => [50, 6000, $this->l('La altura de móvil debe estar entre 50 y 6000 px')],
            'SLIDERRESPONSIVO_QUALITY' => [1, 100, $this->l('La calidad debe estar entre 1 y 100')],
            'SLIDERRESPONSIVO_AUTOPLAY_SPEED' => [1000, 60000, $this->l('La velocidad debe estar entre 1000 y 60000 ms')],
        ];
        foreach ($ints as $key => $rule) {
            $v = Tools::getValue($key);
            if (!Validate::isUnsignedInt($v) || (int) $v < $rule[0] || (int) $v > $rule[1]) {
                $errors[] = $rule[2];
            }
            $values[$key] = (int) $v;
        }
        $effect = (string) Tools::getValue('SLIDERRESPONSIVO_EFFECT');
        if (!in_array($effect, ['slide', 'fade', 'zoom'], true)) {
            $errors[] = $this->l('Efecto no válido');
        }
        $values['SLIDERRESPONSIVO_EFFECT'] = $effect;
        foreach (['WEBP', 'AUTOPLAY', 'PAUSE_HOVER', 'ARROWS', 'DOTS', 'CAPTION', 'FULL_WIDTH'] as $k) {
            $values['SLIDERRESPONSIVO_' . $k] = (int) (bool) Tools::getValue('SLIDERRESPONSIVO_' . $k);
        }
        if ($errors) {
            return $errors;
        }
        foreach ($values as $k => $v) {
            Configuration::updateValue($k, $v);
        }
        $this->clearCache();
        Tools::redirectAdmin($this->getModuleUrl(['srconf' => 6]));

        return [];
    }

    protected function processDelete($id)
    {
        $db = Db::getInstance();
        $row = $db->getRow('SELECT `desktop_image`, `mobile_image` FROM `' . _DB_PREFIX_ . 'sliderresponsivo_imagen` WHERE `id_image` = ' . (int) $id);
        if (!$row) {
            return [$this->l('La imagen no existe')];
        }
        $files = [$row['desktop_image'], $row['mobile_image']];
        foreach ((array) $db->executeS('SELECT `desktop_image`, `mobile_image` FROM `' . _DB_PREFIX_ . 'sliderresponsivo_imagen_lang` WHERE `id_image` = ' . (int) $id) as $l) {
            $files[] = $l['desktop_image'];
            $files[] = $l['mobile_image'];
        }
        $ok = $db->delete('sliderresponsivo_imagen_lang', '`id_image` = ' . (int) $id)
            && $db->delete('sliderresponsivo_imagen', '`id_image` = ' . (int) $id);
        if (!$ok) {
            return [$this->l('Error al eliminar la imagen de la base de datos')];
        }
        foreach ($files as $f) {
            $this->deleteImageFile($f);
        }
        $this->reorderPositions();
        $this->clearCache();
        Tools::redirectAdmin($this->getModuleUrl(['srconf' => 1]));

        return [];
    }

    protected function processImage()
    {
        $db = Db::getInstance();
        $id = (int) Tools::getValue('id_image');
        $url = trim((string) Tools::getValue('url'));
        $active = (int) (bool) Tools::getValue('active');
        $languages = Language::getLanguages(false);
        $defaultLang = (int) Configuration::get('PS_LANG_DEFAULT');
        $errors = [];

        $current = null;
        if ($id > 0) {
            $current = $db->getRow('SELECT * FROM `' . _DB_PREFIX_ . 'sliderresponsivo_imagen` WHERE `id_image` = ' . $id);
            if (!$current) {
                return [$this->l('La imagen que se intenta editar no existe')];
            }
        }

        if ($url !== '' && !$this->isAllowedUrl($url)) {
            $errors[] = $this->l('La URL de destino no es válida. Usa una dirección completa (https://...) o una ruta que empiece por /');
        }

        // textos: solo el idioma por defecto es obligatorio; los demás lo copian si están vacíos
        $texts = [];
        $defaultTitle = trim((string) Tools::getValue('title_' . $defaultLang));
        if ($defaultTitle === '') {
            $errors[] = $this->l('El título es obligatorio en el idioma por defecto');
        }
        foreach ($languages as $lang) {
            $idLang = (int) $lang['id_lang'];
            $title = trim((string) Tools::getValue('title_' . $idLang));
            $texts[$idLang] = [
                'title' => Tools::substr($title !== '' ? $title : $defaultTitle, 0, 255),
                'description' => (string) Tools::getValue('description_' . $idLang),
                'alt' => Tools::substr(trim((string) Tools::getValue('alt_' . $idLang)), 0, 255),
            ];
        }

        // archivos subidos
        $uploads = ['desktop_image' => null, 'mobile_image' => null];
        foreach (array_keys($uploads) as $key) {
            $check = $this->checkUpload($key);
            if (is_string($check)) {
                $errors[] = $check;
            } else {
                $uploads[$key] = $check;
            }
        }
        if (!$current && !$uploads['desktop_image']) {
            $errors[] = $this->l('La imagen de escritorio es obligatoria');
        }
        $langUploads = [];
        foreach ($languages as $lang) {
            $idLang = (int) $lang['id_lang'];
            foreach (['desktop', 'mobile'] as $type) {
                $check = $this->checkUpload($type . '_image_' . $idLang);
                if (is_string($check)) {
                    $errors[] = Tools::strtoupper($lang['iso_code']) . ': ' . $check;
                } else {
                    $langUploads[$idLang][$type] = $check;
                }
            }
        }
        if ($errors) {
            return $errors;
        }

        $now = date('Y-m-d H:i:s');
        $created = [];
        $toDelete = [];

        // imágenes principales
        $desktop = $current ? $current['desktop_image'] : '';
        $mobile = $current ? $current['mobile_image'] : '';
        if ($uploads['desktop_image']) {
            $name = $this->saveUpload($uploads['desktop_image'], 'desktop');
            if (!$name) {
                return [$this->l('No se pudo guardar la imagen de escritorio')];
            }
            $created[] = $name;
            if ($desktop !== '') {
                $toDelete[] = $desktop; // solo se borra si ya no lo usa nadie (p. ej. el móvil)
            }
            $desktop = $name;
        }
        if ($uploads['mobile_image']) {
            $name = $this->saveUpload($uploads['mobile_image'], 'mobile');
            if (!$name) {
                $this->rollbackFiles($created);

                return [$this->l('No se pudo guardar la imagen de móvil')];
            }
            $created[] = $name;
            if ($mobile !== '') {
                $toDelete[] = $mobile;
            }
            $mobile = $name;
        } elseif ($mobile === '') {
            // sin imagen de móvil: se usa la de escritorio
            $mobile = $desktop;
        }

        $data = [
            'desktop_image' => pSQL($desktop),
            'mobile_image' => pSQL($mobile),
            'url' => pSQL($url),
            'active' => $active,
            'date_upd' => pSQL($now),
        ];
        if ($current) {
            $ok = $db->update('sliderresponsivo_imagen', $data, '`id_image` = ' . $id);
        } else {
            $data['position'] = (int) $db->getValue('SELECT IFNULL(MAX(`position`), 0) + 1 FROM `' . _DB_PREFIX_ . 'sliderresponsivo_imagen`');
            $data['date_add'] = pSQL($now);
            $ok = $db->insert('sliderresponsivo_imagen', $data);
            $id = $ok ? (int) $db->Insert_ID() : 0;
        }
        if (!$ok || !$id) {
            $this->rollbackFiles($created);

            return [$this->l('Error al guardar la imagen en la base de datos')];
        }

        // textos e imágenes por idioma
        $currentLang = [];
        foreach ((array) $db->executeS('SELECT * FROM `' . _DB_PREFIX_ . 'sliderresponsivo_imagen_lang` WHERE `id_image` = ' . $id) as $row) {
            $currentLang[(int) $row['id_lang']] = $row;
        }
        foreach ($languages as $lang) {
            $idLang = (int) $lang['id_lang'];
            $images = [
                'desktop' => isset($currentLang[$idLang]) ? (string) $currentLang[$idLang]['desktop_image'] : '',
                'mobile' => isset($currentLang[$idLang]) ? (string) $currentLang[$idLang]['mobile_image'] : '',
            ];
            foreach (['desktop', 'mobile'] as $type) {
                if (Tools::getValue('remove_' . $type . '_image_' . $idLang) && $images[$type] !== '') {
                    $toDelete[] = $images[$type];
                    $images[$type] = '';
                }
                if (!empty($langUploads[$idLang][$type])) {
                    $name = $this->saveUpload($langUploads[$idLang][$type], $type . '_l' . $idLang);
                    if ($name) {
                        $created[] = $name;
                        if ($images[$type] !== '') {
                            $toDelete[] = $images[$type];
                        }
                        $images[$type] = $name;
                    }
                }
            }
            // REPLACE: también crea la fila si el idioma se añadió después de crear la imagen
            $db->insert('sliderresponsivo_imagen_lang', [
                'id_image' => $id,
                'id_lang' => $idLang,
                'title' => pSQL($texts[$idLang]['title']),
                'description' => pSQL($texts[$idLang]['description'], true),
                'alt' => pSQL($texts[$idLang]['alt']),
                'desktop_image' => pSQL($images['desktop']),
                'mobile_image' => pSQL($images['mobile']),
            ], false, true, Db::REPLACE);
        }

        foreach (array_unique($toDelete) as $file) {
            if (!$this->isFileInUse($file)) {
                $this->deleteImageFile($file);
            }
        }
        $this->clearCache();
        Tools::redirectAdmin($this->getModuleUrl(['srconf' => $current ? 4 : 3]));

        return [];
    }

    protected function isAllowedUrl($url)
    {
        if (preg_match('#^\s*(javascript|data|vbscript):#i', $url)) {
            return false;
        }
        if ($url[0] === '/' || $url[0] === '#' || $url[0] === '?') {
            return true;
        }

        return (bool) preg_match('#^https?://[^\s/$.?\#].[^\s]*$#i', $url);
    }

    /**
     * Comprueba un archivo subido.
     *
     * @return array|string|null datos del archivo, mensaje de error o null si no se ha subido nada
     */
    protected function checkUpload($key)
    {
        if (empty($_FILES[$key]) || !isset($_FILES[$key]['error']) || $_FILES[$key]['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        $file = $_FILES[$key];
        if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
            || (int) $file['size'] > $this->getUploadLimit()) {
            return sprintf($this->l('La imagen "%1$s" pesa más de lo permitido (%2$s)'), $file['name'], $this->formatBytes($this->getUploadLimit()));
        }
        if ($file['error'] !== UPLOAD_ERR_OK || empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return sprintf($this->l('Error al subir la imagen "%s"'), $file['name']);
        }
        $info = @getimagesize($file['tmp_name']);
        $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
        if (defined('IMAGETYPE_WEBP')) {
            $allowed[IMAGETYPE_WEBP] = 'webp';
        }
        if (!$info || !isset($allowed[$info[2]])) {
            return sprintf($this->l('"%s" no es una imagen válida (jpg, png, gif o webp)'), $file['name']);
        }

        return ['tmp' => $file['tmp_name'], 'type' => (int) $info[2], 'ext' => $allowed[$info[2]], 'w' => (int) $info[0], 'h' => (int) $info[1]];
    }

    /**
     * Guarda una imagen subida redimensionada (y su copia webp).
     *
     * @return string|false nombre del archivo
     */
    protected function saveUpload(array $upload, $prefix)
    {
        if (!self::prepareImageDir()) {
            return false;
        }
        $mobile = strpos($prefix, 'mobile') === 0;
        $maxW = (int) self::conf($mobile ? 'SLIDERRESPONSIVO_WIDTH_MOBILE' : 'SLIDERRESPONSIVO_WIDTH_DESKTOP');
        $maxH = (int) self::conf($mobile ? 'SLIDERRESPONSIVO_HEIGHT_MOBILE' : 'SLIDERRESPONSIVO_HEIGHT_DESKTOP');
        $quality = (int) self::conf('SLIDERRESPONSIVO_QUALITY');

        $base = $prefix . '_' . date('YmdHis') . '_' . Tools::passwdGen(6, 'NO_NUMERIC');
        $base = Tools::strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $base));
        $name = $base . '.' . $upload['ext'];
        $dest = self::getImageDir() . $name;

        $img = $this->loadImage($upload['tmp'], $upload['type']);
        if (!$img) {
            // sin GD (o formato que GD no abre): se guarda tal cual
            return move_uploaded_file($upload['tmp'], $dest) ? $name : false;
        }

        // reducir para que quepa en el tamaño configurado, sin agrandar nunca
        $w = $upload['w'];
        $h = $upload['h'];
        $ratio = min($maxW / $w, $maxH / $h, 1);
        $nw = max(1, (int) round($w * $ratio));
        $nh = max(1, (int) round($h * $ratio));
        $animatedGif = $upload['type'] === IMAGETYPE_GIF && $this->isAnimatedGif($upload['tmp']);

        if ($ratio >= 1 || $animatedGif) {
            // ya cabe (o es un gif animado, que GD estropearía): se guarda el original
            $ok = move_uploaded_file($upload['tmp'], $dest);
            $dst = $img;
        } else {
            $dst = imagecreatetruecolor($nw, $nh);
            $this->prepareCanvas($dst, $upload['type'], $nw, $nh);
            imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            $ok = $this->writeImage($dst, $dest, $upload['type'], $quality);
        }

        if ($ok && (int) self::conf('SLIDERRESPONSIVO_WEBP') && $upload['type'] !== (defined('IMAGETYPE_WEBP') ? IMAGETYPE_WEBP : -1)
            && !$animatedGif && function_exists('imagewebp')) {
            if (!imageistruecolor($dst)) {
                imagepalettetotruecolor($dst);
            }
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            @imagewebp($dst, self::getImageDir() . $base . '.webp', max(1, min(100, $quality)));
        }

        $this->freeImage($img);
        if ($dst !== $img) {
            $this->freeImage($dst);
        }

        return $ok ? $name : false;
    }

    protected function loadImage($path, $type)
    {
        if (!function_exists('imagecreatetruecolor')) {
            return false;
        }
        $img = false;
        if ($type === IMAGETYPE_JPEG && function_exists('imagecreatefromjpeg')) {
            $img = @imagecreatefromjpeg($path);
            if ($img) {
                $img = $this->fixOrientation($img, $path);
            }
        } elseif ($type === IMAGETYPE_PNG && function_exists('imagecreatefrompng')) {
            $img = @imagecreatefrompng($path);
        } elseif ($type === IMAGETYPE_GIF && function_exists('imagecreatefromgif')) {
            $img = @imagecreatefromgif($path);
        } elseif (defined('IMAGETYPE_WEBP') && $type === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')) {
            $img = @imagecreatefromwebp($path);
        }

        return $img ?: false;
    }

    /** Fotos de móvil: respetar la orientación EXIF */
    protected function fixOrientation($img, $path)
    {
        if (!function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($path);
        $o = isset($exif['Orientation']) ? (int) $exif['Orientation'] : 1;
        $angles = [3 => 180, 6 => -90, 8 => 90];
        if (isset($angles[$o])) {
            $rotated = imagerotate($img, $angles[$o], 0);
            if ($rotated) {
                $this->freeImage($img);

                return $rotated;
            }
        }

        return $img;
    }

    protected function prepareCanvas($dst, $type, $w, $h)
    {
        if ($type === IMAGETYPE_JPEG) {
            imagefilledrectangle($dst, 0, 0, $w, $h, imagecolorallocate($dst, 255, 255, 255));

            return;
        }
        // png, gif y webp: conservar transparencia
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefilledrectangle($dst, 0, 0, $w, $h, imagecolorallocatealpha($dst, 255, 255, 255, 127));
    }

    protected function writeImage($img, $dest, $type, $quality)
    {
        $quality = max(1, min(100, (int) $quality));
        switch ($type) {
            case IMAGETYPE_JPEG:
                imageinterlace($img, true);

                return imagejpeg($img, $dest, $quality);
            case IMAGETYPE_PNG:
                return imagepng($img, $dest, 9 - (int) round($quality / 100 * 9));
            case IMAGETYPE_GIF:
                return imagegif($img, $dest);
        }
        if (defined('IMAGETYPE_WEBP') && $type === IMAGETYPE_WEBP && function_exists('imagewebp')) {
            return imagewebp($img, $dest, $quality);
        }

        return false;
    }

    protected function isAnimatedGif($path)
    {
        $content = @file_get_contents($path, false, null, 0, 1024 * 1024);

        return $content !== false && preg_match_all('#\x00\x21\xF9\x04.{4}\x00[\x2C\x21]#s', $content) > 1;
    }

    protected function freeImage($img)
    {
        // imagedestroy no hace nada desde PHP 8 y está obsoleta en PHP 8.5
        if (PHP_VERSION_ID < 80000 && is_resource($img)) {
            imagedestroy($img);
        }
    }

    protected function rollbackFiles(array $files)
    {
        foreach ($files as $f) {
            $this->deleteImageFile($f);
        }
    }

    /** ¿Algún registro usa todavía este archivo? */
    protected function isFileInUse($file)
    {
        $f = pSQL(basename((string) $file));
        if ($f === '') {
            return false;
        }

        return (bool) Db::getInstance()->getValue(
            'SELECT 1 FROM `' . _DB_PREFIX_ . 'sliderresponsivo_imagen` WHERE `desktop_image` = \'' . $f . '\' OR `mobile_image` = \'' . $f . '\'
             UNION SELECT 1 FROM `' . _DB_PREFIX_ . 'sliderresponsivo_imagen_lang` WHERE `desktop_image` = \'' . $f . '\' OR `mobile_image` = \'' . $f . '\''
        );
    }

    /** Borra un archivo de imagen y su copia webp (en la carpeta nueva o en la antigua) */
    protected function deleteImageFile($file)
    {
        $file = basename((string) $file);
        if ($file === '' || $file === 'index.php' || $file[0] === '.') {
            return;
        }
        $webp = pathinfo($file, PATHINFO_FILENAME) . '.webp';
        foreach ([self::getImageDir(), self::getLegacyImageDir()] as $dir) {
            if (is_file($dir . $file)) {
                @unlink($dir . $file);
            }
            if ($webp !== $file && is_file($dir . $webp)) {
                @unlink($dir . $webp);
            }
        }
    }

    protected function reorderPositions()
    {
        $pos = 1;
        foreach ((array) Db::getInstance()->executeS('SELECT `id_image` FROM `' . _DB_PREFIX_ . 'sliderresponsivo_imagen` ORDER BY `position` ASC, `id_image` ASC') as $row) {
            Db::getInstance()->update('sliderresponsivo_imagen', ['position' => $pos++], '`id_image` = ' . (int) $row['id_image']);
        }
    }

    protected function clearCache()
    {
        self::$slidesCache = [];
    }

    /* ---------------- Pantallas ---------------- */

    protected function renderImageList()
    {
        $model = new SliderResponsivo_SliderResponsivoModelo();
        $images = $model->getAllImages((int) $this->context->language->id);
        foreach ($images as &$image) {
            $image['desktop_url'] = $this->adminImageUrl($image['desktop_image']);
            $image['mobile_url'] = $this->adminImageUrl($image['mobile_image']);
            $image['same_image'] = $image['desktop_image'] === $image['mobile_image'];
            $image['lang_images'] = (int) $image['lang_images'];
        }
        unset($image);

        $languages = Language::getLanguages(false);
        foreach ($languages as &$lang) {
            $lang['flag'] = _PS_IMG_ . 'l/' . (int) $lang['id_lang'] . '.jpg';
        }
        unset($lang);

        $this->context->smarty->assign([
            'sr_images' => $images,
            'sr_languages' => $languages,
            'sr_default_lang' => (int) Configuration::get('PS_LANG_DEFAULT'),
            'sr_url' => $this->getModuleUrl(),
            'sr_token' => $this->getModuleToken(),
            'sr_size_desktop' => (int) self::conf('SLIDERRESPONSIVO_WIDTH_DESKTOP') . ' × ' . (int) self::conf('SLIDERRESPONSIVO_HEIGHT_DESKTOP') . ' px',
            'sr_size_mobile' => (int) self::conf('SLIDERRESPONSIVO_WIDTH_MOBILE') . ' × ' . (int) self::conf('SLIDERRESPONSIVO_HEIGHT_MOBILE') . ' px',
            'sr_max_size' => $this->formatBytes($this->getUploadLimit()),
            'sr_version' => $this->version,
            'sr_text_fields' => [
                ['name' => 'title', 'type' => 'input', 'label' => $this->l('Título'),
                    'help' => $this->l('Obligatorio en el idioma por defecto; en los demás, si lo dejas vacío, se usa ese.')],
                ['name' => 'alt', 'type' => 'input', 'label' => $this->l('Texto alternativo'),
                    'help' => $this->l('Lo que leen Google y los lectores de pantalla. Si lo dejas vacío se usa el título.')],
                ['name' => 'description', 'type' => 'textarea', 'label' => $this->l('Descripción'),
                    'help' => $this->l('Solo se ve sobre la imagen si activas «Mostrar título y descripción» en la configuración.')],
            ],
        ]);

        return $this->display(__FILE__, 'views/templates/admin/image_list.tpl');
    }

    protected function renderConfigForm()
    {
        $switch = function ($name, $label, $desc = '') {
            return [
                'type' => 'switch',
                'label' => $label,
                'name' => $name,
                'is_bool' => true,
                'desc' => $desc,
                'values' => [
                    ['id' => $name . '_on', 'value' => 1, 'label' => $this->l('Sí')],
                    ['id' => $name . '_off', 'value' => 0, 'label' => $this->l('No')],
                ],
            ];
        };
        $number = function ($name, $label, $suffix, $desc = '') {
            return [
                'type' => 'text',
                'label' => $label,
                'name' => $name,
                'suffix' => $suffix,
                'class' => 'fixed-width-sm',
                'desc' => $desc,
                'required' => true,
            ];
        };

        $forms = [
            ['form' => [
                'legend' => ['title' => $this->l('Comportamiento del slider'), 'icon' => 'icon-cogs'],
                'input' => [
                    [
                        'type' => 'select',
                        'label' => $this->l('Efecto de transición'),
                        'name' => 'SLIDERRESPONSIVO_EFFECT',
                        'options' => [
                            'query' => [
                                ['id' => 'slide', 'name' => $this->l('Deslizamiento')],
                                ['id' => 'fade', 'name' => $this->l('Desvanecer')],
                                ['id' => 'zoom', 'name' => $this->l('Zoom')],
                            ],
                            'id' => 'id',
                            'name' => 'name',
                        ],
                    ],
                    $switch('SLIDERRESPONSIVO_AUTOPLAY', $this->l('Pasar solo')),
                    $number('SLIDERRESPONSIVO_AUTOPLAY_SPEED', $this->l('Tiempo por imagen'), 'ms', $this->l('1000 ms = 1 segundo')),
                    $switch('SLIDERRESPONSIVO_PAUSE_HOVER', $this->l('Pausar al pasar el ratón')),
                    $switch('SLIDERRESPONSIVO_ARROWS', $this->l('Mostrar flechas')),
                    $switch('SLIDERRESPONSIVO_DOTS', $this->l('Mostrar puntos')),
                    $switch('SLIDERRESPONSIVO_CAPTION', $this->l('Mostrar título y descripción sobre la imagen'), $this->l('Si está desactivado, el título y la descripción solo se usan para SEO y accesibilidad.')),
                    $switch('SLIDERRESPONSIVO_FULL_WIDTH', $this->l('Ancho completo de pantalla'), $this->l('El slider ocupa todo el ancho de la ventana aunque el tema lo meta en una columna centrada.')),
                ],
                'submit' => ['title' => $this->l('Guardar'), 'name' => 'submitSliderResponsivoConfig'],
            ]],
            ['form' => [
                'legend' => ['title' => $this->l('Tamaño de las imágenes'), 'icon' => 'icon-picture'],
                'description' => $this->l('Las imágenes más grandes se reducen al subirlas para que quepan en estas medidas, sin deformarlas ni recortarlas. Las más pequeñas se guardan tal cual. Los cambios solo afectan a las imágenes que subas a partir de ahora.'),
                'input' => [
                    $number('SLIDERRESPONSIVO_WIDTH_DESKTOP', $this->l('Ancho máximo escritorio'), 'px'),
                    $number('SLIDERRESPONSIVO_HEIGHT_DESKTOP', $this->l('Alto máximo escritorio'), 'px'),
                    $number('SLIDERRESPONSIVO_WIDTH_MOBILE', $this->l('Ancho máximo móvil'), 'px', $this->l('También es el punto de corte: con pantallas de este ancho o menos se muestra la imagen de móvil.')),
                    $number('SLIDERRESPONSIVO_HEIGHT_MOBILE', $this->l('Alto máximo móvil'), 'px'),
                    $number('SLIDERRESPONSIVO_QUALITY', $this->l('Calidad'), '%', $this->l('Compresión para JPG y WebP (85 es un buen equilibrio)')),
                    $switch('SLIDERRESPONSIVO_WEBP', $this->l('Crear también versión WebP'), $this->l('Se sirve a los navegadores que la admiten: pesa bastante menos y la portada carga antes.')),
                ],
                'submit' => ['title' => $this->l('Guardar'), 'name' => 'submitSliderResponsivoConfig'],
            ]],
        ];

        $helper = new HelperForm();
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->table = 'sliderresponsivo_config';
        $helper->identifier = 'id_configuration';
        $helper->show_toolbar = false;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->submit_action = 'submitSliderResponsivoConfig';
        $helper->currentIndex = $this->getConfigureBaseUrl() . '&srtoken=' . $this->getModuleToken();
        $helper->token = Tools::getAdminTokenLite('AdminModules');

        $values = [];
        foreach (array_keys(self::$defaults) as $key) {
            $values[$key] = Tools::getValue($key, self::conf($key));
        }
        $helper->tpl_vars = [
            'fields_value' => $values,
            'id_language' => (int) $this->context->language->id,
        ];

        return $helper->generateForm($forms);
    }
}
