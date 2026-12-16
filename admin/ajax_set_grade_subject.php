<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-07-01
// $Id:$
// ------------------------------------------------------------------------- //

/*-----------引入檔案區--------------*/
require_once __DIR__ . '/ajax_header.php';

$id_raw = trim((string) ($_GET['id'] ?? ''));
$do = trim((string) ($_GET['do'] ?? ''));

if ($id_raw === '' || $do === '') {
    es_timetable_json_output(['error' => '缺少必要參數'], 400);
}

$parts = preg_split('/[_]/', $id_raw);
$grade = intval($parts[1] ?? 0);
$subject = intval($parts[2] ?? 0);

if (!$grade || !$subject) {
    es_timetable_json_output(['error' => '年級或科目參數格式錯誤'], 400);
}

if ($do === 'do_true') {
    $sql = 'INSERT INTO ' . $xoopsDB->prefix('es_timetable_subject_year')
        . " (`grade`, `subject_id`) VALUES ('{$grade}', '{$subject}')";
} else {
    $sql = 'DELETE FROM ' . $xoopsDB->prefix('es_timetable_subject_year')
        . " WHERE grade = '{$grade}' AND subject_id = '{$subject}'";
}

if (!$xoopsDB->queryF($sql)) {
    es_timetable_json_output(['error' => '更新年級科目失敗'], 500);
}

es_timetable_json_output(['ok' => true, 'do' => $do]);
