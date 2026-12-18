<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-07-20
// $Id:$
// ------------------------------------------------------------------------- //
use XoopsModules\Tadtools\Utility;
/*-----------引入檔案區--------------*/
include_once 'header.php';
$xoopsOption['template_main'] = 'es_timet_class_table.tpl';

include_once XOOPS_ROOT_PATH.'/header.php';

if (!$xoopsUser) {
    redirect_header('index.php', 3, '需要登入，才能使用！');
}

/*-----------function區--------------*/
//取得中文班名
//$data['class_list_c'] = es_class_name_list_c()  ;
$data['class_list_c'] = get_timetable_class_list_c();

//取得所在級任班級
$data['my_class_id'] = get_my_class_id();
if (!$data['my_class_id']) {
    redirect_header('index.php', 3, '非級任，無法設定班級課表！');
}

if (!$DEF_SET['input']) {
    redirect_header('index.php', 3, '尚未開放級任編修課表！請先向負責人員確認。');
}

//在課表人員的代號
$data['my_teacher_id'] = get_my_id_in_timetable();
$data['my_name'] = $xoopsUser->name();

//檢查目前的課表
$data['info'] = get_timetable_info(true);

$data['n_y'] = $data['info']['year'];
$data['n_s'] = $data['info']['semester'];

//目前班級數
//$data['class_list'] = get_class_list() ;

//取得目前科目名
$all_subject_name = get_subject_list();

//該學年的科目
/*
$grade_subject = get_subject_grade_list();

$y = substr($data['my_class_id'], 0, 1);
foreach ($grade_subject[$y] as $id => $sid) {
    $subject_name[$id] = $all_subject_name[$id];
}
$data['subject_name'] = $subject_name;
*/

//取得可設定的科目
$subject_name = [];
$y = $xoopsDB->escape(substr((string) $data['my_class_id'], 0, -2));
$sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable_subject_year') . " WHERE grade = '{$y}' ORDER BY subject_id";

$result = $xoopsDB->query($sql);
if ($result) {
    while ($row = $xoopsDB->fetchArray($result)) {
        $id = $row['subject_id'];
        if (isset($all_subject_name[$id])) {
            $subject_name[$id] = $all_subject_name[$id];
        }
    }
}

$data['subject_name'] = $subject_name;

//教師名冊
$data['teacher_list'] = get_table_teacher_list($DEF_SET['teacher_group']);

//取得級任名冊
$data['class_teacher'] = get_class_teacher_list();

//該級任在別班任課，不可以填寫修改
$data['my_table'] = get_ones_timetable('teacher', $data['n_y'], $data['n_s'], $data['my_teacher_id']);

/*-----------秀出結果區--------------*/
$mod_dir = $xoopsModule->getVar('dirname');
$mod_css_v = @filemtime(XOOPS_ROOT_PATH . "/modules/{$mod_dir}/css/module.css") ?: 1;
$xoTheme->addStylesheet(XOOPS_URL . "/modules/{$mod_dir}/css/module.css?v={$mod_css_v}");
$xoopsTpl->assign('toolbar', Utility::toolbar_bootstrap($interface_menu, false, $interface_icon));
$xoopsTpl->assign('data', $data);
$xoopsTpl->assign('DEF_SET', $DEF_SET);
$xoopsTpl->assign('csrf_token', es_timetable_get_csrf_token());

include_once XOOPS_ROOT_PATH.'/footer.php';
