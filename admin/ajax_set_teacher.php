<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-07-01
// $Id:$
// ------------------------------------------------------------------------- //

/*-----------引入檔案區--------------*/
require_once __DIR__ . '/ajax_header.php';

$id = intval($_GET['id'] ?? 0);
$do = trim((string) ($_GET['do'] ?? ''));
$setdata = (string) ($_GET['setdata'] ?? '');

if (!$id) {
    es_timetable_json_output(['error' => '缺少教師代號'], 400);
}

if ($do === 'edit_kind') {
    $new = intval($setdata);
    $sql = 'UPDATE ' . $xoopsDB->prefix('es_timetable_teacher')
        . " SET kind = '{$new}' WHERE teacher_id = '{$id}'";
} elseif ($do === 'hide') {
    $sql = 'UPDATE ' . $xoopsDB->prefix('es_timetable_teacher')
        . " SET hide = (NOT hide) WHERE teacher_id = '{$id}'";
} elseif ($do === 'user_id') {
    $uid = intval($setdata);
    $sql = 'UPDATE ' . $xoopsDB->prefix('es_timetable_teacher')
        . " SET user_id = '0' WHERE teacher_id = '{$id}' AND user_id = '{$uid}'";
} else {
    $new = $xoopsDB->escape(trim($setdata));
    $sql = 'UPDATE ' . $xoopsDB->prefix('es_timetable_teacher')
        . " SET name = '{$new}' WHERE teacher_id = '{$id}'";
}

if (!$xoopsDB->queryF($sql)) {
    es_timetable_json_output(['error' => '更新教師資料失敗'], 500);
}

es_timetable_json_output(['ok' => true, 'do' => $do, 'id' => $id]);
