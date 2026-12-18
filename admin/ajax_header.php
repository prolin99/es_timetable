<?php
// 輕量級後台 AJAX 初始化（不輸出 xoops_cp_header HTML，避免污染 JSON 回應）
require_once dirname(__DIR__) . '/preloads/autoloader.php';
require_once dirname(dirname(dirname(__DIR__))) . '/mainfile.php';

if (isset($GLOBALS['xoopsLogger']) && is_object($GLOBALS['xoopsLogger'])) {
    $GLOBALS['xoopsLogger']->activated = false;
}

if (!class_exists('XoopsModules\Tadtools\Utility')) {
    $tadtoolsAutoloader = XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
    if (is_file($tadtoolsAutoloader)) {
        require_once $tadtoolsAutoloader;
    }
}

$moduleDirName = basename(dirname(__DIR__));
$moduleHandler = xoops_gethandler('module');
$xoopsModule = $moduleHandler->getByDirname($moduleDirName);

if (!is_object($xoopsModule)) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('X-Content-Type-Options: nosniff');
    }
    echo json_encode(['error' => 'Module not found'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($xoopsUser) || !is_object($xoopsUser) || !$xoopsUser->isAdmin($xoopsModule->getVar('mid'))) {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('X-Content-Type-Options: nosniff');
    }
    echo json_encode(['error' => '無權限存取'], JSON_UNESCAPED_UNICODE);
    exit;
}

$configHandler = xoops_gethandler('config');
$xoopsModuleConfig = $configHandler->getConfigsByCat(0, $xoopsModule->getVar('mid'));

require_once dirname(__DIR__) . '/function.php';
