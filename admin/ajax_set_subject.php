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
$setdata = (string) ($_POST['setdata'] ?? '');

if ($id_raw === '') {
    es_timetable_json_output(['error' => '缺少必要參數'], 400);
}

$parts = preg_split('/[_]/', $id_raw);
$name = (string) ($parts[0] ?? '');
$id = intval($parts[1] ?? 0);
$nsubj = $xoopsDB->escape(trim($setdata));

if (!$id) {
    es_timetable_json_output(['error' => '科目代號格式錯誤'], 400);
}

$colMap = [
    'scope' => 'subject_scope',
    'esubject' => 'e_subject',
    'ssubject' => 's_subject',
    'name' => 'subject_name',
];

if (!isset($colMap[$name])) {
    es_timetable_json_output(['error' => '不支援的欄位'], 400);
}

$col = $colMap[$name];
$sql = 'UPDATE ' . $xoopsDB->prefix('es_timetable_subject')
    . " SET `{$col}` = '{$nsubj}' WHERE subject_id = '{$id}'";

if (!$xoopsDB->queryF($sql)) {
    es_timetable_json_output(['error' => '更新科目失敗'], 500);
}

es_timetable_json_output(['ok' => true, 'field' => $name, 'id' => $id]);
