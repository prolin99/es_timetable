<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-07-01
// $Id:$
// ------------------------------------------------------------------------- //

/*-----------引入檔案區--------------*/

$xoopsOption['template_main'] = 'es_timet_ad_index_tpl.html';
include_once 'header.php';
include_once '../function.php';

// 所有 POST 修改動作先驗證 XOOPS CSRF Token
if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
    if (!isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
        redirect_header('main.php', 3, '安全驗證失敗或表單已過期，請重新操作！');
    }
}

// 設定
if (($_POST['do_key'] ?? '') === '設定') {
    $class_teacher_input = isset($_POST['class_teacher_input']) ? intval($_POST['class_teacher_input']) : 0;
    $open_year = intval($_POST['OpenYear'] ?? 0);
    $open_semester = intval($_POST['OpenSemester'] ?? 0);
    $fontsize = intval($_POST['Fontsize'] ?? 14);
    if ($fontsize < 8 || $fontsize > 36) {
        $fontsize = 14;
    }

    $updates = [
        'es_tt_class_input' => (string) $class_teacher_input,
        'es_tt_sm__OpenYear' => $open_year > 0 ? (string) $open_year : '',
        'es_tt_sm__OpenSemester' => ($open_semester === 1 || $open_semester === 2) ? (string) $open_semester : '0',
        'es_tt_fontsize' => (string) $fontsize,
    ];

    foreach ($updates as $conf_name => $conf_val) {
        $name_esc = $xoopsDB->escape($conf_name);
        $val_esc = $xoopsDB->escape($conf_val);
        $sql = 'UPDATE ' . $xoopsDB->prefix('config')
            . " SET conf_value = '{$val_esc}' WHERE conf_name = '{$name_esc}'";
        if (!$xoopsDB->queryF($sql)) {
            redirect_header('main.php', 3, '更新設定失敗，請稍後再試');
        }
    }

    redirect_header('main.php', 1, '設定已更新');
}

/*-----------function區--------------*/

// 檢查目前的課表
$data['info'] = get_timetable_info(true);

// 目前班級數
$data['school_class_num'] = get_class_num();

// 刪除舊學期
if (($_POST['act_clear_old'] ?? '') === '刪除舊學期' && !empty($data['info']['year'])) {
    $cur_year = intval($data['info']['year']);
    $sql = 'DELETE FROM ' . $xoopsDB->prefix('es_timetable') . " WHERE school_year < '{$cur_year}'";
    if (!$xoopsDB->queryF($sql)) {
        redirect_header('main.php', 3, '刪除舊學期課表失敗');
    }
    $data['info'] = get_timetable_info(true);
}

// 清空本學期
if (($_POST['act_clear'] ?? '') === '刪除' && !empty($data['info']['year']) && !empty($data['info']['semester'])) {
    $cur_year = intval($data['info']['year']);
    $cur_sem = intval($data['info']['semester']);
    $sql = 'DELETE FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$cur_year}' AND semester = '{$cur_sem}'";
    if (!$xoopsDB->queryF($sql)) {
        redirect_header('main.php', 3, '清空本學期課表失敗');
    }
    $data['info'] = get_timetable_info(true);
}

// 複製
$post_year = intval($_POST['year'] ?? 0);
$post_semester = intval($_POST['semester'] ?? 0);
$info_year = intval($data['info']['year'] ?? 0);
$info_semester = intval($data['info']['semester'] ?? 0);
if (($_POST['do_key'] ?? '') === '複製'
    && $info_year > 0 && $info_semester > 0
    && ($post_semester === 1 || $post_semester === 2)
    && (($post_year > $info_year) || (($post_year === $info_year) && ($post_semester > $info_semester)))
) {
    $sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$info_year}' AND semester = '{$info_semester}' ORDER BY class_id, day, sector";
    $result = $xoopsDB->query($sql);
    if (!$result) {
        redirect_header('main.php', 3, '讀取來源課表失敗');
    }
    while ($row = $xoopsDB->fetchArray($result)) {
        $cid = intval($row['class_id']);
        $tea = intval($row['teacher']);
        $day = intval($row['day']);
        $sect = intval($row['sector']);
        $ssid = intval($row['ss_id']);
        $room_esc = $xoopsDB->escape((string) ($row['room'] ?? ''));
        $week_d = intval($row['week_d'] ?? 0);
        $sql2 = 'INSERT INTO ' . $xoopsDB->prefix('es_timetable')
            . ' (`school_year`, `semester`, `class_id`, `teacher`, `day`, `sector`, `ss_id`, `room`, `week_d`) '
            . "VALUES ('{$post_year}', '{$post_semester}', '{$cid}', '{$tea}', '{$day}', '{$sect}', '{$ssid}', '{$room_esc}', '{$week_d}')";
        if (!$xoopsDB->queryF($sql2)) {
            redirect_header('main.php', 3, '複製課表失敗');
        }
    }

    // 檢查目前的課表
    $data['info'] = get_timetable_info(true);
}

// 讀取 tad_cal 行事曆
$data['holiday'] = get_tad_cal_holiday($DEF_SET['es_tt_Holiday_KW']);

$data['beg_date'] = date('Y-m') . '-01';
$next_m = strtotime($data['beg_date'] . '+ 1 months -1 day');
$data['end_date'] = date('Y-m-d', $next_m);

// 嚴格模式做檢查
$data['error'] = '';
if (!empty($data['info']['year']) && !empty($data['info']['semester'])) {
    $data['error'] = check_timetable_double($data['info']['year'], $data['info']['semester']);
}

// 姓名重複檢查
$data['error'] .= ckeck_teacher_name_double();

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('data', $data);
$xoopsTpl->assign('DEF_SET', $DEF_SET);
$xoopsTpl->assign('xoops_token', $GLOBALS['xoopsSecurity']->getTokenHTML());

include_once 'footer.php';
