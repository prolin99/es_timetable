<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-07-01
// $Id:$
// ------------------------------------------------------------------------- //

/*-----------引入檔案區--------------*/
include_once 'header.php';

if (isset($GLOBALS['xoopsLogger']) && is_object($GLOBALS['xoopsLogger'])) {
    $GLOBALS['xoopsLogger']->activated = false;
}

$year = intval($_GET['year'] ?? 0);
$semester = intval($_GET['semester'] ?? 0);
$id = intval($_GET['id'] ?? 0);
$do = trim((string) ($_GET['do'] ?? ''));

if (!$year || !$semester || !$id || !in_array($do, ['class', 'teacher'], true)) {
    es_timetable_json_output(['error' => '缺少或無效的必要參數'], 400);
}

if ($do === 'teacher' && !es_timetable_is_teacher_user()) {
    es_timetable_json_output(['error' => '無權限查詢教師課表'], 403);
}

$room_list = get_class_room_list($year, $semester);
$subject = get_subject_list();
$teacher_list = get_table_teacher_data();

$data = [];
for ($d = 1; $d <= $DEF_SET['days']; ++$d) {
    for ($s = 1; $s <= $DEF_SET['sects']; ++$s) {
        for ($w = 0; $w <= 2; ++$w) {
            $data[$d][$s][$w] = [
                'ss_id' => 0,
                'week_d' => 0,
            ];
        }
    }
}

if ($do === 'teacher') {
    $sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$year}' AND semester = '{$semester}' AND teacher = '{$id}' ORDER BY day, sector, week_d";
} else {
    $sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$year}' AND semester = '{$semester}' AND class_id = '{$id}' ORDER BY day, sector, week_d";
}

$result = $xoopsDB->query($sql);
if (!$result) {
    es_timetable_json_output(['error' => '資料庫查詢失敗'], 500);
}

while ($row = $xoopsDB->fetchArray($result)) {
    $row['subject_name'] = $subject[$row['ss_id']] ?? '';
    $row['teacher_name'] = $teacher_list[$row['teacher']]['name'] ?? '';
    $row['room'] = $row['room'] ?? '';
    $row['room_id'] = 0;
    if ($row['room'] !== '' && is_array($room_list)) {
        $found_room = array_search($row['room'], $room_list, true);
        if ($found_room !== false) {
            $row['room_id'] = $found_room;
        }
    }
    // 級任的課表教學組已設定的要保護
    if (!empty($DEF_SET['self_chk']) && intval($row['self_chk'] ?? 0) === 0) {
        $row['self_lock'] = 1;
    }

    $day = intval($row['day']);
    $sector = intval($row['sector']);
    $week_d = intval($row['week_d'] ?? 0);
    $data[$day][$sector][$week_d] = $row;
}

es_timetable_json_output($data);
