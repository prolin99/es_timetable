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
$class_id = intval($_GET['class_id'] ?? 0);
$do = trim((string) ($_GET['do'] ?? ''));
$sect_raw = trim((string) ($_GET['sect'] ?? ''));
$teacher_raw = trim((string) ($_GET['teacher'] ?? ''));
$week_d = intval($_GET['week'] ?? 0);

if (!$year || !$semester || !$class_id || $do === '' || $sect_raw === '') {
    es_timetable_json_output(['error' => '缺少必要參數'], 400);
}

$sect_parts = preg_split('/[_]/', $sect_raw);
$tea_parts = preg_split('/[_]/', $teacher_raw);
$day = intval($sect_parts[1] ?? 0);
$sect = intval($sect_parts[2] ?? 0);
$tea_id = intval($tea_parts[1] ?? 0);

if (!$day || !$sect) {
    es_timetable_json_output(['error' => '節次參數格式錯誤'], 400);
}

if ($do === 'del') {
    $sql = 'DELETE FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$year}' AND semester = '{$semester}'"
        . " AND day = '{$day}' AND sector = '{$sect}' AND class_id = '{$class_id}' AND week_d = '{$week_d}'";
    if (!$xoopsDB->queryF($sql)) {
        es_timetable_json_output(['error' => '刪除課表失敗'], 500);
    }
    es_timetable_json_output(['ok' => true, 'do' => 'del']);
}

if ($do === 'add') {
    $subj_parts = preg_split('/[_]/', trim((string) ($_GET['subject'] ?? '')));
    $subj_id = intval($subj_parts[1] ?? 0);
    $room = $xoopsDB->escape(trim((string) ($_GET['room'] ?? '')));
    $muti_class = intval($_GET['muti_class'] ?? 0);

    if (!$subj_id || !$tea_id) {
        es_timetable_json_output(['error' => '缺少教師或科目代號'], 400);
    }

    // 教師這節要去除
    if ($muti_class !== 1) {
        $sql = 'DELETE FROM ' . $xoopsDB->prefix('es_timetable')
            . " WHERE school_year = '{$year}' AND semester = '{$semester}'"
            . " AND day = '{$day}' AND sector = '{$sect}' AND teacher = '{$tea_id}' AND (week_d = '{$week_d}' OR week_d = 0)";
        if (!$xoopsDB->queryF($sql)) {
            es_timetable_json_output(['error' => '清除教師原節次失敗'], 500);
        }
    }

    // 班級這節要去除
    if ($week_d === 0) {
        $sql = 'DELETE FROM ' . $xoopsDB->prefix('es_timetable')
            . " WHERE school_year = '{$year}' AND semester = '{$semester}'"
            . " AND day = '{$day}' AND sector = '{$sect}' AND class_id = '{$class_id}'";
    } else {
        $sql = 'DELETE FROM ' . $xoopsDB->prefix('es_timetable')
            . " WHERE school_year = '{$year}' AND semester = '{$semester}'"
            . " AND day = '{$day}' AND sector = '{$sect}' AND class_id = '{$class_id}' AND (week_d = '{$week_d}' OR week_d = 0)";
    }
    if (!$xoopsDB->queryF($sql)) {
        es_timetable_json_output(['error' => '清除班級原節次失敗'], 500);
    }

    $sql = 'INSERT INTO ' . $xoopsDB->prefix('es_timetable')
        . ' (`school_year`, `semester`, `class_id`, `teacher`, `day`, `sector`, `ss_id`, `room`, `week_d`) '
        . "VALUES ('{$year}', '{$semester}', '{$class_id}', '{$tea_id}', '{$day}', '{$sect}', '{$subj_id}', '{$room}', '{$week_d}')";
    if (!$xoopsDB->queryF($sql)) {
        es_timetable_json_output(['error' => '新增課表失敗'], 500);
    }
    es_timetable_json_output(['ok' => true, 'do' => 'add']);
}

es_timetable_json_output(['error' => '不支援的操作類型'], 400);
