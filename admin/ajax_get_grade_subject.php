<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-07-01
// $Id:$
// ------------------------------------------------------------------------- //

/*-----------引入檔案區--------------*/
require_once __DIR__ . '/ajax_header.php';

$id_raw = trim((string) ($_GET['id'] ?? ''));

if ($id_raw === '') {
    es_timetable_json_output(['error' => '缺少必要參數'], 400);
}

$subject = get_subject_list();
$y = $xoopsDB->escape(substr($id_raw, 0, -2));

$sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable_subject_year')
    . " WHERE grade = '{$y}' ORDER BY subject_id";

$result = $xoopsDB->queryF($sql);
if (!$result) {
    es_timetable_json_output(['error' => '資料庫查詢失敗'], 500);
}

$data = [];
$i = 0;
while ($row = $xoopsDB->fetchArray($result)) {
    ++$i;
    $data[$i] = [
        'id' => $row['subject_id'],
        'name' => $subject[$row['subject_id']] ?? '',
    ];
}
$data[0] = ['id' => $i];

es_timetable_json_output($data);
