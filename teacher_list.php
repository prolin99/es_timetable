<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-09-01
// $Id:$
// ------------------------------------------------------------------------- //
use XoopsModules\Tadtools\Utility;
/*-----------引入檔案區--------------*/
include_once 'header.php';
//樣版
$xoopsOption['template_main'] = 'es_timetable_show.tpl';

include_once XOOPS_ROOT_PATH.'/header.php';

$CanSearchTeacher = false;
if (isset($xoopsUser) && is_object($xoopsUser)) {
    //是教職員登入，可尋找教師
    if (in_array($DEF_SET['teacher_group'], $xoopsUser->groups())) {
        $CanSearchTeacher = true;
    }
}

/*-----------function區--------------*/
//取得參數


/*-----------執行動作判斷區----------*/

//取得中文班名
//$data['class_list_c'] = es_class_name_list_c('long')  ;
$data['class_list_c'] = get_timetable_class_list_c('long');
//------------------------------------------------------------------------------------------------------------------------------------------------------------------
//檢查目前的課表
$data['info'] = get_timetable_info();

$n_year = $data['info']['year'];
$n_semester = $data['info']['semester'];

$data['n_y'] = $n_year;
$data['n_s'] = $n_semester;

//教師名冊
$data['teacher_list'] = get_table_teacher_list('hide','byname');

//教室名稱陣列
$data['room_list'] = get_class_room_list($n_year, $n_semester);

$data['room_sel'] = isset($_GET['room_id']) ? intval($_GET['room_id']) : 0;

//教室代碼是否正確
if (empty($data['room_list'][$data['room_sel']])) {
    $data['room_sel'] = 0;
}

$data['teacher_sel'] = 0;
if ($CanSearchTeacher) {
    if (!empty($_GET['teacher_id']) && intval($_GET['teacher_id']) > 0) {
        $data['teacher_sel'] = intval($_GET['teacher_id']);
    } else {
        $data['teacher_sel'] = key($data['teacher_list'] ?? []) ?: 0;
    }
}

$tab = [];
if ($data['room_sel'] > 0) {
    $room_name = $data['room_list'][$data['room_sel']];
    $tab = get_ones_timetable('room', $n_year, $n_semester, $room_name);
} else {
    if ($CanSearchTeacher) {
        $tab = get_ones_timetable('teacher', $n_year, $n_semester, $data['teacher_sel']);
    }
}
//var_dump($tab) ;

$data['error'] = check_timetable_double($data['info']['year'], $data['info']['semester']);
$data['isteacher'] = $CanSearchTeacher;
/*-----------秀出結果區--------------*/
$xoTheme->addStylesheet(XOOPS_URL . '/modules/' . $xoopsModule->getVar('dirname') . '/css/module.css');
$xoopsTpl->assign('toolbar', Utility::toolbar_bootstrap($interface_menu, false, $interface_icon));
$xoopsTpl->assign('data', $data);
$xoopsTpl->assign('DEF_SET', $DEF_SET);
$xoopsTpl->assign('tab', $tab);

include_once XOOPS_ROOT_PATH.'/footer.php';
