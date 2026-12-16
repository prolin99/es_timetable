<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-07-01
// $Id:$
// ------------------------------------------------------------------------- //

/*-----------引入檔案區--------------*/

$xoopsOption['template_main'] = 'es_timet_ad_index_tpl.html';
include_once "header.php";
include_once "../function.php";

//設定

if (($_POST['do_key'] ?? '') === '設定') {
    $class_teacher_input = isset($_POST['class_teacher_input']) ? intval($_POST['class_teacher_input']) : 0;
    $open_year = $xoopsDB->escape((string) ($_POST['OpenYear'] ?? ''));
    $open_semester = $xoopsDB->escape((string) ($_POST['OpenSemester'] ?? ''));
    $fontsize = intval($_POST['Fontsize'] ?? 14);

    $sql = " update " . $xoopsDB->prefix("config") . " set conf_value='{$class_teacher_input}' where conf_name='es_tt_class_input' ; ";
    $result = $xoopsDB->queryF($sql) or redirect_header($_SERVER['PHP_SELF'], 3, $xoopsDB->error());

    $sql = " update " . $xoopsDB->prefix("config") . " set conf_value='{$open_year}' where conf_name='es_tt_sm__OpenYear' ; ";
    $result = $xoopsDB->queryF($sql) or redirect_header($_SERVER['PHP_SELF'], 3, $xoopsDB->error());

    $sql = " update " . $xoopsDB->prefix("config") . " set conf_value='{$open_semester}' where conf_name='es_tt_sm__OpenSemester' ; ";
    $result = $xoopsDB->queryF($sql) or redirect_header($_SERVER['PHP_SELF'], 3, $xoopsDB->error());

    $sql = " update " . $xoopsDB->prefix("config") . " set conf_value='{$fontsize}' where conf_name='es_tt_fontsize' ; ";
    $result = $xoopsDB->queryF($sql) or redirect_header($_SERVER['PHP_SELF'], 3, $xoopsDB->error());

    redirect_header($_SERVER['PHP_SELF'], 1, '設定已更新');
}
/*-----------function區--------------*/


//sync_teacher($DEF_SET['teacher_group']);

//檢查目前的課表
$data['info'] = get_timetable_info(true);

//目前班級數
$data['school_class_num'] = get_class_num();

//刪除舊學期
if (($_POST['act_clear_old'] ?? '') === '刪除舊學期') {
    $sql = ' DELETE  FROM  '.$xoopsDB->prefix('es_timetable')." where school_year < '{$data['info']['year']}'   ";
    $result = $xoopsDB->query($sql) or die($sql.'<br>'.$xoopsDB->error());
    $data['info'] = get_timetable_info(true);
}

//清空本學期
if (($_POST['act_clear'] ?? '') === '刪除') {
    $sql = ' DELETE  FROM  '.$xoopsDB->prefix('es_timetable')." where school_year= '{$data['info']['year']}'  and  semester= '{$data['info']['semester']}' ";
    $result = $xoopsDB->query($sql) or die($sql.'<br>'.$xoopsDB->error());
    $data['info'] = get_timetable_info(true);
}

//複製
$post_year = intval($_POST['year'] ?? 0);
$post_semester = intval($_POST['semester'] ?? 0);
if (($post_year > intval($data['info']['year'] ?? 0)) or (($post_year === intval($data['info']['year'] ?? 0)) and ($post_semester > intval($data['info']['semester'] ?? 0)))) {
    $sql = ' select *  FROM  '.$xoopsDB->prefix('es_timetable')." where school_year= '{$data['info']['year']}'  and  semester= '{$data['info']['semester']}'     order by class_id,day,sector ";
    $result = $xoopsDB->query($sql) or die($sql.'<br>'.$xoopsDB->error());
    while ($row = $xoopsDB->fetchArray($result)) {
        $class_id = $row['class_id'];
        $sql2 = ' INSERT INTO   '.$xoopsDB->prefix('es_timetable').
                ' (`school_year`, `semester`, `class_id`, `teacher`,`day` , sector ,ss_id,room )  '.
                "  VALUES  ( '{$post_year}' , '{$post_semester}','{$row['class_id']}' ,'{$row['teacher']}' ,'{$row['day']}','{$row['sector']}' , '{$row['ss_id']}' , '{$row['room']}' )   ";
        $result2 = $xoopsDB->queryF($sql2) or die($sql.'<br>'.$xoopsDB->error());
    }

    //檢查目前的課表
    $data['info'] = get_timetable_info(true);
}

//讀取 tad_cal 行事曆
$data['holiday'] = get_tad_cal_holiday($DEF_SET['es_tt_Holiday_KW']);

$data['beg_date'] = date('Y-m').'-01';
$next_m = strtotime($data['beg_date'].'+ 1 months -1 day');
$data['end_date'] = date('Y-m-d', $next_m);
//check double

//  嚴格模式做檢查
$data['error'] = '';
if (!empty($data['info']['year']) and !empty($data['info']['semester'])) {
    $data['error'] = check_timetable_double($data['info']['year'], $data['info']['semester']);
}

//姓名重
$data['error'] .= ckeck_teacher_name_double();
//echo $data['error'];

/*-----------秀出結果區--------------*/

$xoopsTpl->assign('data', $data);
$xoopsTpl->assign('DEF_SET', $DEF_SET);

include_once 'footer.php';
