<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin  製作
// 製作日期：2014-03-01
// $Id:$
// ------------------------------------------------------------------------- //

//載入XOOPS主設定檔（必要）
include_once "../../mainfile.php";
//載入自訂的共同函數檔
include_once "function.php";

//判斷是否對該模組有管理權限
$isAdmin = false;
if (isset($xoopsUser) && is_object($xoopsUser) && isset($xoopsModule) && is_object($xoopsModule)) {
    $module_id = $xoopsModule->getVar('mid');
    $isAdmin = $xoopsUser->isAdmin($module_id);
}

$interface_menu['課表查詢'] = 'index.php';
$interface_icon['課表查詢'] = 'fa-table';
$interface_menu['教師、教室查詢'] = 'teacher_list.php';
$interface_icon['教師、教室查詢'] = 'fa-search';
$interface_menu['級任排課'] = 'class_set.php';
$interface_icon['級任排課'] = 'fa-calendar-check-o';

//模組後台
if ($isAdmin) {
    $toAdminLabel = defined('_TAD_TO_ADMIN') ? _TAD_TO_ADMIN : '管理後台';
    $interface_menu[$toAdminLabel] = 'admin/main.php';
    $interface_icon[$toAdminLabel] = 'fa-chevron-right';
}
