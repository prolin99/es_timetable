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
    es_timetable_json_output(['error' => '缺少課程代號'], 400);
}

$myts = MyTextSanitizer::getInstance();
$new = $myts->htmlspecialchars($xoopsDB->escape(trim($setdata)));

if ($do === 'plus') {
    $kind = intval($new);
    $sql = 'UPDATE ' . $xoopsDB->prefix('es_timetable')
        . " SET c_kind = '{$kind}' WHERE course_id = '{$id}'";
} else {
    $sql = 'UPDATE ' . $xoopsDB->prefix('es_timetable')
        . " SET room = '{$new}' WHERE course_id = '{$id}'";
}

if (!$xoopsDB->queryF($sql)) {
    es_timetable_json_output(['error' => '更新教室或鐘點失敗'], 500);
}

es_timetable_json_output(['ok' => true, 'do' => $do, 'id' => $id]);
