<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-07-20
// $Id:$
// ------------------------------------------------------------------------- //

/*-----------引入檔案區--------------*/

// 樣版
$xoopsOption['template_main'] = 'es_timet_ad_set_teacher_tpl.html';
include_once 'header.php';
include_once '../function.php';

/*-----------function區--------------*/
if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
    if (!isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
        redirect_header('set_teacher.php', 3, '安全驗證失敗或表單已過期，請重新操作！');
    }

    // 加入新任教師，以逗號做分隔
    if (!empty($_POST['new_teacher'])) {
        $kmo = preg_split('/[,，]/u', (string) $_POST['new_teacher']);
        foreach ($kmo as $v) {
            $kmo_o = trim((string) $v);
            if ($kmo_o === '') {
                continue;
            }
            $kmo_esc = $xoopsDB->escape($kmo_o);
            $sql = 'INSERT INTO ' . $xoopsDB->prefix('es_timetable_teacher')
                . " (`name`) VALUES ('{$kmo_esc}')";
            if (!$xoopsDB->queryF($sql)) {
                redirect_header('set_teacher.php', 3, '新增教師失敗');
            }
        }
        redirect_header('set_teacher.php', 1, '已新增教師');
    }

    // 清除不在的教師名冊
    if (($_POST['del_hide_key'] ?? '') === 'del_all') {
        $sql = 'DELETE FROM ' . $xoopsDB->prefix('es_timetable_teacher') . ' WHERE hide = 1';
        if (!$xoopsDB->queryF($sql)) {
            redirect_header('set_teacher.php', 3, '清除隱藏教師失敗');
        }
        redirect_header('set_teacher.php', 1, '已清除隱藏教師');
    }
}

sync_teacher($DEF_SET['teacher_group']);
// 姓名重複檢查
$data['error'] = ckeck_teacher_name_double();

/*-----------執行動作判斷區----------*/
$data['teacher'] = get_table_teacher_data();

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('data', $data);
$xoopsTpl->assign('DEF_SET', $DEF_SET);
$xoopsTpl->assign('xoops_token', $GLOBALS['xoopsSecurity']->getTokenHTML());
$xoopsTpl->assign('csrf_token', es_timetable_get_csrf_token());

include_once 'footer.php';
