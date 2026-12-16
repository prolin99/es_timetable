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

if (!isset($xoopsUser) || !is_object($xoopsUser)) {
    es_timetable_json_output(['error' => '請先登入後再操作'], 403);
}

$year = intval($_GET['year'] ?? 0);
$semester = intval($_GET['semester'] ?? 0);
$class_id = intval($_GET['class_id'] ?? 0);
$do = trim((string) ($_GET['do'] ?? ''));
$sect_raw = trim((string) ($_GET['sect'] ?? ''));
$teacher_raw = trim((string) ($_GET['teacher'] ?? ''));

if (!$year || !$semester || !$class_id || $do === '' || $sect_raw === '') {
    es_timetable_json_output(['error' => '缺少必要參數'], 400);
}

$sect_parts = preg_split('/[_]/', $sect_raw);
$tea_parts = preg_split('/[_]/', $teacher_raw);
$day = intval($sect_parts[1] ?? 0);
$sect = intval($sect_parts[2] ?? 0);
$tea_id = intval($tea_parts[1] ?? 0);

if (!$day || !$sect || !$tea_id) {
    es_timetable_json_output(['error' => '節次或教師參數格式錯誤'], 400);
}

if ($do === 'del') {
    $sql = 'DELETE FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$year}' AND semester = '{$semester}'"
        . " AND day = '{$day}' AND sector = '{$sect}' AND class_id = '{$class_id}' AND teacher = '{$tea_id}'";
    if (!$xoopsDB->queryF($sql)) {
        es_timetable_json_output(['error' => '刪除課表失敗'], 500);
    }
    es_timetable_json_output(['ok' => true, 'do' => 'del']);
}

if ($do === 'add') {
    $subj_parts = preg_split('/[_]/', trim((string) ($_GET['subject'] ?? '')));
    $subj_id = intval($subj_parts[1] ?? 0);
    $room = $xoopsDB->escape(trim((string) ($_GET['room'] ?? '')));

    if (!$subj_id) {
        es_timetable_json_output(['error' => '缺少科目代號'], 400);
    }

    // 班級這節要去除
    $sql = 'DELETE FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$year}' AND semester = '{$semester}'"
        . " AND day = '{$day}' AND sector = '{$sect}' AND class_id = '{$class_id}' AND teacher = '{$tea_id}'";
    if (!$xoopsDB->queryF($sql)) {
        es_timetable_json_output(['error' => '更新課表失敗'], 500);
    }

    $sql = 'INSERT INTO ' . $xoopsDB->prefix('es_timetable')
        . ' (`school_year`, `semester`, `class_id`, `teacher`, `day`, `sector`, `ss_id`, `room`, `self_chk`) '
        . "VALUES ('{$year}', '{$semester}', '{$class_id}', '{$tea_id}', '{$day}', '{$sect}', '{$subj_id}', '{$room}', '1')";
    if (!$xoopsDB->queryF($sql)) {
        es_timetable_json_output(['error' => '新增課表失敗'], 500);
    }
    es_timetable_json_output(['ok' => true, 'do' => 'add']);
}

es_timetable_json_output(['error' => '不支援的操作類型'], 400);
