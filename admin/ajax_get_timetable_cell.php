<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-07-01
// $Id:$
// ------------------------------------------------------------------------- //

/*-----------引入檔案區--------------*/
require_once __DIR__ . '/ajax_header.php';

$year = intval($_GET['year'] ?? 0);
$semester = intval($_GET['semester'] ?? 0);
$id = intval($_GET['id'] ?? 0);
$do = trim((string) ($_GET['do'] ?? ''));
$sect_raw = trim((string) ($_GET['sect'] ?? ''));

if (!$year || !$semester || !$id || $do === '' || !preg_match('/^sect_(\d+)_(\d+)$/', $sect_raw, $m)) {
    es_timetable_json_output(['error' => '缺少或格式錯誤的參數'], 400);
}

$d = intval($m[1]);
$s = intval($m[2]);

if ($d < 1 || $d > $DEF_SET['days'] || $s < 1 || $s > $DEF_SET['sects']) {
    es_timetable_json_output(['error' => '節次超出課表範圍'], 400);
}

$subject = get_subject_list();
$teacher_list = get_table_teacher_data();

$data = [];
for ($w = 0; $w <= 2; ++$w) {
    $data[$d][$s][$w] = [
        'ss_id' => 0,
        'week_d' => 0,
    ];
}

$sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable')
    . " WHERE school_year = '{$year}' AND semester = '{$semester}' AND class_id = '{$id}'"
    . " AND day = '{$d}' AND sector = '{$s}' ORDER BY day, sector, week_d";

$result = $xoopsDB->query($sql);
if (!$result) {
    es_timetable_json_output(['error' => '資料庫查詢失敗'], 500);
}

while ($row = $xoopsDB->fetchArray($result)) {
    $row['subject_name'] = $subject[$row['ss_id']] ?? '';
    $row['teacher_name'] = $teacher_list[$row['teacher']]['name'] ?? '';
    $row['room'] = $row['room'] ?? '';
    $w = (int) ($row['week_d'] ?? 0);
    $data[(int) $row['day']][(int) $row['sector']][$w] = $row;
}

es_timetable_json_output($data);
