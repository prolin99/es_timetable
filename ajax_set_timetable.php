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

es_timetable_require_post_csrf();

if (!$isAdmin && empty($DEF_SET['input'])) {
    es_timetable_json_output(['error' => '目前未開放級任編修課表'], 403);
}

$year = intval($_POST['year'] ?? 0);
$semester = intval($_POST['semester'] ?? 0);
$class_id = intval($_POST['class_id'] ?? 0);
$do = trim((string) ($_POST['do'] ?? ''));
$sect_raw = trim((string) ($_POST['sect'] ?? ''));
$teacher_raw = trim((string) ($_POST['teacher'] ?? ''));

if (!$year || !$semester || !$class_id || $do === '' || !preg_match('/^sect_(\d+)_(\d+)$/', $sect_raw, $m)) {
    es_timetable_json_output(['error' => '缺少或格式錯誤的必要參數'], 400);
}

$day = intval($m[1]);
$sect = intval($m[2]);

if ($day < 1 || $day > $DEF_SET['days'] || $sect < 1 || $sect > $DEF_SET['sects']) {
    es_timetable_json_output(['error' => '節次超出課表範圍'], 400);
}

$tea_parts = preg_split('/[_]/', $teacher_raw);
$tea_id = intval($tea_parts[1] ?? 0);

// 強制驗證級任只能修改自己班級與自己的排課（非管理員不可越權操作他班或他師）
$my_class_id = intval(get_my_class_id());
$my_teacher_id = intval(get_my_id_in_timetable());
if (!$isAdmin) {
    if ($my_class_id <= 0 || $my_teacher_id <= 0) {
        es_timetable_json_output(['error' => '非級任教師，無法設定班級課表'], 403);
    }
    if ($class_id !== $my_class_id || $tea_id !== $my_teacher_id) {
        es_timetable_json_output(['error' => '無權限修改其他班級或教師的課表'], 403);
    }
}

if (!$tea_id) {
    es_timetable_json_output(['error' => '教師參數格式錯誤'], 400);
}

// 檢查該節次是否已被教學組鎖定、為科任課、或為單雙週課程
$chk_sql = 'SELECT teacher, week_d, self_chk FROM ' . $xoopsDB->prefix('es_timetable')
    . " WHERE school_year = '{$year}' AND semester = '{$semester}'"
    . " AND class_id = '{$class_id}' AND day = '{$day}' AND sector = '{$sect}'";
$chk_res = $xoopsDB->query($chk_sql);
if (!$chk_res) {
    es_timetable_json_output(['error' => '檢查課表狀態失敗'], 500);
}
while ($existing = $xoopsDB->fetchArray($chk_res)) {
    if (!$isAdmin) {
        if (intval($existing['teacher']) !== $tea_id) {
            es_timetable_json_output(['error' => '該節為科任課，級任不可更動'], 403);
        }
        if (intval($existing['week_d'] ?? 0) > 0) {
            es_timetable_json_output(['error' => '單雙週課表僅限管理員修改'], 403);
        }
        if (!empty($DEF_SET['self_chk']) && intval($existing['self_chk'] ?? 0) === 0) {
            es_timetable_json_output(['error' => '該節已由教學組鎖定保護，不可更動'], 403);
        }
    }
}

if ($do === 'del') {
    $sql = 'DELETE FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$year}' AND semester = '{$semester}'"
        . " AND day = '{$day}' AND sector = '{$sect}' AND class_id = '{$class_id}' AND teacher = '{$tea_id}' AND week_d = 0";
    if (!$xoopsDB->queryF($sql)) {
        es_timetable_json_output(['error' => '刪除課表失敗'], 500);
    }
    es_timetable_json_output(['ok' => true, 'do' => 'del']);
}

if ($do === 'add') {
    // 檢查該級任在同節次是否已在其他班任課
    if (!$isAdmin) {
        $other_sql = 'SELECT class_id FROM ' . $xoopsDB->prefix('es_timetable')
            . " WHERE school_year = '{$year}' AND semester = '{$semester}'"
            . " AND teacher = '{$tea_id}' AND day = '{$day}' AND sector = '{$sect}' AND class_id <> '{$class_id}' LIMIT 1";
        $other_res = $xoopsDB->query($other_sql);
        if ($other_res && $xoopsDB->fetchArray($other_res)) {
            es_timetable_json_output(['error' => '該節已於其他班級任課，無法排入'], 409);
        }
    }

    $subj_parts = preg_split('/[_]/', trim((string) ($_POST['subject'] ?? '')));
    $subj_id = intval($subj_parts[1] ?? 0);
    $room = $xoopsDB->escape(trim((string) ($_POST['room'] ?? '')));

    if (!$subj_id) {
        es_timetable_json_output(['error' => '缺少科目代號'], 400);
    }

    // 班級這節要去除
    $sql = 'DELETE FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$year}' AND semester = '{$semester}'"
        . " AND day = '{$day}' AND sector = '{$sect}' AND class_id = '{$class_id}' AND teacher = '{$tea_id}' AND week_d = 0";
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
