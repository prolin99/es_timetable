<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-07-20
// $Id:$
// ------------------------------------------------------------------------- //

/*-----------引入檔案區--------------*/

// 樣版
$xoopsOption['template_main'] = 'es_timet_ad_set_sub_tpl.html';
include_once 'header.php';
include_once '../function.php';

/*-----------function區--------------*/
if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
    if (!isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
        redirect_header('set_subject.php', 3, '安全驗證失敗或表單已過期，請重新操作！');
    }

    // 刪除科目（改為 POST + CSRF 保護）
    if (($_POST['do'] ?? '') === 'del' && !empty($_POST['id'])) {
        $id = intval($_POST['id']);
        if ($id > 0) {
            $sql = 'DELETE FROM ' . $xoopsDB->prefix('es_timetable_subject') . " WHERE subject_id = '{$id}'";
            if (!$xoopsDB->queryF($sql)) {
                redirect_header('set_subject.php', 3, '刪除科目失敗');
            }
            $sql = 'DELETE FROM ' . $xoopsDB->prefix('es_timetable_subject_year') . " WHERE subject_id = '{$id}'";
            $xoopsDB->queryF($sql);
        }
        redirect_header('set_subject.php', 1, '已刪除科目');
    }

    // 加入新科目，以逗號做分隔
    if (!empty($_POST['new_kmo'])) {
        $kmo = preg_split('/[,，]/u', (string) $_POST['new_kmo']);
        foreach ($kmo as $v) {
            $kmo_o = trim((string) $v);
            if ($kmo_o === '') {
                continue;
            }
            $kmo_esc = $xoopsDB->escape($kmo_o);
            $sql = 'INSERT INTO ' . $xoopsDB->prefix('es_timetable_subject')
                . ' (`subject_name`, `subject_school`, `subject_kind`, `enable`, `subject_scope`) '
                . "VALUES ('{$kmo_esc}', '', 'subject', '1', '')";
            if (!$xoopsDB->queryF($sql)) {
                redirect_header('set_subject.php', 3, '新增科目失敗');
            }
        }
        redirect_header('set_subject.php', 1, '已新增科目');
    }
}

/*-----------執行動作判斷區----------*/
$data['subject_name'] = get_subject_data_list();
$data['grade_subject'] = get_subject_grade_list();

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('data', $data);
$xoopsTpl->assign('DEF_SET', $DEF_SET);
$xoopsTpl->assign('xoops_token', $GLOBALS['xoopsSecurity']->getTokenHTML());
$xoopsTpl->assign('csrf_token', es_timetable_get_csrf_token());

include_once 'footer.php';
