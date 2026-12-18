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
$do = trim((string) ($_GET['do'] ?? ''));
$id_raw = trim((string) ($_GET['id'] ?? ''));

if (!$year || !$semester || !in_array($do, ['room', 'room_name'], true) || $id_raw === '') {
    es_timetable_json_output(['error' => '缺少或無效的必要參數'], 400);
}

$data = [];
for ($d = 1; $d <= $DEF_SET['days']; ++$d) {
    for ($s = 1; $s <= $DEF_SET['sects']; ++$s) {
        $data[$d][$s] = [
            'ss_id' => 0,
            'room' => '0',
        ];
    }
}

$room_list = get_class_room_list($year, $semester);
$sql = '';

if ($do === 'room') {
    $room_idx = intval($id_raw);
    $room_name = $room_list[$room_idx] ?? '';
    if ($room_name !== '') {
        $room_esc = $xoopsDB->escape($room_name);
        $sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable')
            . " WHERE school_year = '{$year}' AND semester = '{$semester}' AND room = '{$room_esc}' ORDER BY day, sector";
    }
} else {
    $in = is_array($room_list) ? array_search($id_raw, $room_list, true) : false;
    if ($in !== false) {
        $room_esc = $xoopsDB->escape($id_raw);
        $sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable')
            . " WHERE school_year = '{$year}' AND semester = '{$semester}' AND room = '{$room_esc}' ORDER BY day, sector";
    }
}

if ($sql !== '') {
    $result = $xoopsDB->queryF($sql);
    if (!$result) {
        es_timetable_json_output(['error' => '資料庫查詢失敗'], 500);
    }
    while ($row = $xoopsDB->fetchArray($result)) {
        $data[(int) $row['day']][(int) $row['sector']]['room'] = '1';
    }
}

es_timetable_json_output($data);
