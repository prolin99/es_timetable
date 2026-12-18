<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-07-01
// $Id:$
// ------------------------------------------------------------------------- //

/*-----------引入檔案區--------------*/
require_once __DIR__ . '/ajax_header.php';

es_timetable_require_post_csrf();

$id = intval($_POST['id'] ?? 0);
$do = trim((string) ($_POST['do'] ?? ''));
$setdata = (string) ($_POST['setdata'] ?? '');

if (!$id || !in_array($do, ['edit', 'plus'], true)) {
    es_timetable_json_output(['error' => '缺少課程代號或無效的操作類型'], 400);
}

if ($do === 'plus') {
    $kind = intval($setdata);
    $sql = 'UPDATE ' . $xoopsDB->prefix('es_timetable')
        . " SET c_kind = '{$kind}' WHERE course_id = '{$id}'";
} else {
    $new = $xoopsDB->escape(trim($setdata));
    $sql = 'UPDATE ' . $xoopsDB->prefix('es_timetable')
        . " SET room = '{$new}' WHERE course_id = '{$id}'";
}

if (!$xoopsDB->queryF($sql)) {
    es_timetable_json_output(['error' => '更新教室或鐘點失敗'], 500);
}

es_timetable_json_output(['ok' => true, 'do' => $do, 'id' => $id]);
