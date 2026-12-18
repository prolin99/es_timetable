<?php
/**
 * You may not change or alter any portion of this comment or credits
 * of supporting developers from this source code or any supporting source code
 * which is considered copyrighted (c) material of the original comment or credit authors.
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 *
 * @copyright    XOOPS Project (https://xoops.org)
 * @license      http://www.fsf.org/copyleft/gpl.html GNU public license
 * @package
 * @since        2.5.0
 * @author
 * @version      $Id $
 **/
include dirname(__DIR__) . '/preloads/autoloader.php';

require_once dirname(dirname(dirname(__DIR__))) . '/include/cp_header.php';

if (!class_exists('XoopsModules\Tadtools\Utility')) {
    $tadtoolsAutoloader = XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
    if (is_file($tadtoolsAutoloader)) {
        require_once $tadtoolsAutoloader;
    }
}

if (!isset($xoopsUser) || !is_object($xoopsUser) || !$xoopsUser->isAdmin($xoopsModule->getVar('mid'))) {
    redirect_header(XOOPS_URL, 3, _NOPERM);
    exit;
}

xoops_loadLanguage('main', $xoopsModule->getVar('dirname'));

if (!isset($xoopsTpl) || !is_object($xoopsTpl)) {
    require_once XOOPS_ROOT_PATH . '/class/template.php';
    $xoopsTpl = new \XoopsTpl();
}

xoops_cp_header();

// Define Stylesheet and JScript (aligned with tadnews for Bootstrap 5 & XOOPS 2.7)
$mod_dir = $xoopsModule->getVar('dirname');
$mod_css_v = @filemtime(XOOPS_ROOT_PATH . "/modules/{$mod_dir}/css/module.css") ?: 1;
$adm_css_v = @filemtime(XOOPS_ROOT_PATH . "/modules/{$mod_dir}/css/admin.css") ?: 1;
$xoTheme->addStylesheet('modules/tadtools/css/iconize.css');
$bootstrap = $_SESSION['bootstrap'] ?? '';
$xoTheme->addStylesheet(XOOPS_URL . "/modules/tadtools/css/xoops_adm{$bootstrap}.css");
$xoTheme->addStylesheet("modules/{$mod_dir}/css/module.css?v={$mod_css_v}");
$xoTheme->addStylesheet("modules/{$mod_dir}/css/admin.css?v={$adm_css_v}");
