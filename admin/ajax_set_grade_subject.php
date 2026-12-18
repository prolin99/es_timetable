<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-07-01
// $Id:$
// ------------------------------------------------------------------------- //

/*-----------引入檔案區--------------*/
require_once __DIR__ . '/ajax_header.php';

es_timetable_require_post_csrf();

$id_raw = trim((string) ($_POST['id'] ?? ''));
$do = trim((string) ($_POST['do'] ?? ''));

if ($id_raw === '' || !in_array($do, ['do_true', 'do_false'], true)) {
    es_timetable_json_output(['error' => '缺少或無效的必要參數'], 400);
}

$parts = preg_split('/[_]/', $id_raw);
$grade = intval($parts[1] ?? 0);
$subject = intval($parts[2] ?? 0);

if (!$grade || !$subject) {
    es_timetable_json_output(['error' => '年級或科目參數格式錯誤'], 400);
}

// 先刪除既有紀錄以避免重複資料
$del_sql = 'DELETE FROM ' . $xoopsDB->prefix('es_timetable_subject_year')
    . " WHERE grade = '{$grade}' AND subject_id = '{$subject}'";
if (!$xoopsDB->queryF($del_sql)) {
    es_timetable_json_output(['error' => '更新年級科目失敗'], 500);
}

if ($do === 'do_true') {
    $ins_sql = 'INSERT INTO ' . $xoopsDB->prefix('es_timetable_subject_year')
        . " (`grade`, `subject_id`) VALUES ('{$grade}', '{$subject}')";
    if (!$xoopsDB->queryF($ins_sql)) {
        es_timetable_json_output(['error' => '更新年級科目失敗'], 500);
    }
}

es_timetable_json_output(['ok' => true, 'do' => $do]);
