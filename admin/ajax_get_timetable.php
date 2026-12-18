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

if (!$year || !$semester || !$id || !in_array($do, ['class', 'teacher', 'room'], true)) {
    es_timetable_json_output(['error' => '缺少或無效的必要參數'], 400);
}

$class_list_c = get_timetable_class_list_c('short');
$subject = get_subject_list();
$teacher_list = get_table_teacher_data();

$data = [];
for ($d = 1; $d <= $DEF_SET['days']; ++$d) {
    for ($s = 1; $s <= $DEF_SET['sects']; ++$s) {
        for ($w = 0; $w <= 2; ++$w) {
            $data[$d][$s][$w] = [
                'ss_id' => 0,
                'week_d' => 0,
                'other' => '',
                'class_id' => 0,
            ];
        }
    }
}

if ($do === 'teacher') {
    $sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$year}' AND semester = '{$semester}' AND teacher = '{$id}' ORDER BY day, sector";
} elseif ($do === 'room') {
    $room_list = get_class_room_list($year, $semester);
    $room = $xoopsDB->escape((string) ($room_list[$id] ?? ''));
    if ($room === '') {
        es_timetable_json_output($data);
    }
    $sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$year}' AND semester = '{$semester}' AND room = '{$room}' ORDER BY day, sector, week_d";
} else {
    $sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$year}' AND semester = '{$semester}' AND class_id = '{$id}' ORDER BY day, sector, week_d";
}

$result = $xoopsDB->queryF($sql);
if (!$result) {
    es_timetable_json_output(['error' => '資料庫查詢失敗'], 500);
}

while ($row = $xoopsDB->fetchArray($result)) {
    $row['subject_name'] = $subject[$row['ss_id']] ?? '';
    $row['teacher_name'] = $teacher_list[$row['teacher']]['name'] ?? '';
    $row['room'] = $row['room'] ?? '';
    $row['other'] = '';
    $w = (int) ($row['week_d'] ?? 0);
    $day = (int) $row['day'];
    $sector = (int) $row['sector'];

    // 如果同教師教兩班
    if (!empty($data[$day][$sector][$w]['class_id'])) {
        $o_row = $data[$day][$sector][$w];
        $o_class = $class_list_c[$o_row['class_id']] ?? $o_row['class_id'];
        $o_subj = $subject[$o_row['ss_id']] ?? '';
        $o_other = $o_row['other'] ?? '';
        $row['other'] = trim($o_class . $o_subj . ' ' . $o_other);
    }
    $data[$day][$sector][$w] = $row;
}

es_timetable_json_output($data);
