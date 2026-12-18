<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-07-20
// $Id:$
// ------------------------------------------------------------------------- //
/*-----------引入檔案區--------------*/
$xoopsOption['template_main'] = 'es_timet_import_edu.html';
include_once 'header.php';
include_once '../function.php';

$message = '';
$tab = [];

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
    if (!isset($GLOBALS['xoopsSecurity']) || !$GLOBALS['xoopsSecurity']->check()) {
        redirect_header('main.php', 3, '安全驗證失敗或表單已過期，請重新操作！');
    }

    $import_year = intval($_POST['year'] ?? 0);
    $import_semester = intval($_POST['semester'] ?? 0);

    if ($import_year <= 0 || !in_array($import_semester, [1, 2], true)) {
        redirect_header('main.php', 3, '請輸入有效的學年度與學期（1 或 2）！');
    }

    if (empty($_FILES['edutable']['name']) || ($_FILES['edutable']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        redirect_header('main.php', 3, '請選擇有效的教育部課表 XLSX 檔案！');
    }

    if (!is_uploaded_file($_FILES['edutable']['tmp_name'])) {
        redirect_header('main.php', 3, '上傳檔案驗證失敗！');
    }

    $ext = strtoupper(pathinfo((string) $_FILES['edutable']['name'], PATHINFO_EXTENSION));
    if ($ext !== 'XLSX') {
        redirect_header('main.php', 3, '僅支援 .xlsx 格式的 Excel 檔案！');
    }

    if (!empty($_POST['sect_remove'])) {
        // 清空科目設定與任課教師名冊
        $xoopsDB->queryF('TRUNCATE TABLE ' . $xoopsDB->prefix('es_timetable_subject'));
        $xoopsDB->queryF('TRUNCATE TABLE ' . $xoopsDB->prefix('es_timetable_subject_year'));
        $message .= '清空舊科目名稱<br>';
        $xoopsDB->queryF('TRUNCATE TABLE ' . $xoopsDB->prefix('es_timetable_teacher'));
        $message .= '清空舊任課教師名冊<br>';
    }

    // 暫存於系統暫存目錄（不落地於網站可公開存取的 /uploads/）
    try {
        $rand_name = 'es_tt_import_' . bin2hex(random_bytes(8)) . '.xlsx';
    } catch (\Throwable $e) {
        $rand_name = 'es_tt_import_' . uniqid('', true) . '.xlsx';
    }
    $file_up = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $rand_name;

    if (!move_uploaded_file($_FILES['edutable']['tmp_name'], $file_up)) {
        redirect_header('main.php', 3, '無法處理上傳的暫存檔案！');
    }

    try {
        import_edu_excel($file_up, 2007);
        do_import($import_year, $import_semester);
    } finally {
        if (is_file($file_up)) {
            @unlink($file_up);
        }
    }
}

// Excel 格式匯入
function import_edu_excel($file_up, $ver = 2007)
{
    global $xoopsDB, $message;

    // 清空教育部暫存檔
    $sql = 'TRUNCATE TABLE ' . $xoopsDB->prefix('es_timetable_tmp');
    if (!$xoopsDB->queryF($sql)) {
        redirect_header('main.php', 3, '清空暫存資料表失敗');
    }

    require_once XOOPS_ROOT_PATH . '/modules/tadtools/vendor/phpoffice/phpexcel/Classes/PHPExcel/IOFactory.php';

    $reader = PHPExcel_IOFactory::createReader('Excel2007');
    $PHPExcel = $reader->load($file_up);
    $sheet = $PHPExcel->getSheet(0);
    $maxCell = $PHPExcel->getActiveSheet()->getHighestRowAndColumn();
    $highestRow = intval($maxCell['row'] ?? 0);

    // 一次讀取一列
    for ($row = 2; $row <= $highestRow; $row++) {
        $v = [];
        for ($col = 0; $col < 12; $col++) {
            try {
                $val = $sheet->getCellByColumnAndRow($col, $row)->getCalculatedValue();
            } catch (\Throwable $e) {
                $val = '';
            }
            $v[$col] = $xoopsDB->escape(trim((string) $val));
        }

        if (($v[1] ?? '') !== '') {
            $sql = 'INSERT INTO ' . $xoopsDB->prefix('es_timetable_tmp')
                . " VALUES (0, '{$v[0]}', '{$v[1]}', '{$v[2]}', '{$v[3]}', '{$v[4]}', '{$v[5]}', '{$v[6]}', '{$v[7]}', '{$v[8]}', '{$v[9]}', '{$v[10]}', '{$v[11]}')";
            $xoopsDB->queryF($sql);
        }
    }
}

function add_new_teacher($teacher_name)
{
    global $xoopsDB;
    $name_esc = $xoopsDB->escape(trim((string) $teacher_name));
    if ($name_esc === '') {
        return 0;
    }

    $insert_sql = 'INSERT INTO ' . $xoopsDB->prefix('es_timetable_teacher')
        . " (`user_id`, `name`) VALUES ('0', '{$name_esc}')";
    $xoopsDB->queryF($insert_sql);

    $sql = 'SELECT teacher_id FROM ' . $xoopsDB->prefix('es_timetable_teacher')
        . " WHERE name = '{$name_esc}' ORDER BY teacher_id DESC LIMIT 1";
    $result = $xoopsDB->query($sql);
    if ($result && ($row = $xoopsDB->fetchArray($result))) {
        return intval($row['teacher_id']);
    }
    return 0;
}

function do_import($y, $s)
{
    global $xoopsDB, $DEF_SET, $message;

    $y = intval($y);
    $s = intval($s);

    $sql = 'TRUNCATE TABLE ' . $xoopsDB->prefix('es_timetable');
    if (!$xoopsDB->queryF($sql)) {
        redirect_header('main.php', 3, '清空課表資料表失敗');
    }

    $edu = [
        'teacher' => [],
        'subject' => [],
    ];
    $get_max = [
        'subid' => 0,
        'min_y' => 0,
        'max_y' => 0,
    ];

    // 由舊教師名冊中取得教師姓名及代號
    $sql = 'SELECT teacher_id, name FROM ' . $xoopsDB->prefix('es_timetable_teacher');
    $result = $xoopsDB->query($sql);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $edu['teacher'][$row['name']] = intval($row['teacher_id']);
        }
    }

    // 教師
    $message .= '匯入教師名單<br>';
    $sql = 'SELECT teacher FROM ' . $xoopsDB->prefix('es_timetable_tmp') . ' GROUP BY teacher, teacher_id';
    $result = $xoopsDB->query($sql);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $tea_i = trim((string) ($row['teacher'] ?? ''));
            if ($tea_i !== '' && empty($edu['teacher'][$tea_i])) {
                $nid = add_new_teacher($tea_i);
                $edu['teacher'][$tea_i] = $nid;
            }
        }
    }

    // 科目 -- 原來的
    $sql = 'SELECT subject_id, s_subject FROM ' . $xoopsDB->prefix('es_timetable_subject') . ' ORDER BY subject_id';
    $result = $xoopsDB->query($sql);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            if (($row['s_subject'] ?? '') !== '') {
                $edu['subject'][$row['s_subject']] = intval($row['subject_id']);
            }
            $get_max['subid'] = intval($row['subject_id']);
        }
    }

    // 匯入新科目
    $message .= '科目設定完成<br>';
    $sql = 'SELECT subject_mode, subject_class, subject, subject_short FROM ' . $xoopsDB->prefix('es_timetable_tmp')
        . ' GROUP BY subject_mode, subject_class, subject, subject_short ORDER BY subject_class, subject';
    $result_sect = $xoopsDB->query($sql);
    if ($result_sect) {
        while ($row = $xoopsDB->fetchArray($result_sect)) {
            $new_subject = trim((string) ($row['subject'] ?? ''));
            if ($new_subject !== '' && empty($edu['subject'][$new_subject])) {
                $short_esc = $xoopsDB->escape((string) ($row['subject_short'] ?? ''));
                $mode_esc = $xoopsDB->escape((string) ($row['subject_mode'] ?? ''));
                $class_esc = $xoopsDB->escape((string) ($row['subject_class'] ?? ''));
                $subj_esc = $xoopsDB->escape($new_subject);

                $insert_sql = 'INSERT INTO ' . $xoopsDB->prefix('es_timetable_subject')
                    . ' (`subject_name`, `subject_school`, `subject_kind`, `enable`, `subject_scope`, `e_subject`, `s_subject`) '
                    . "VALUES ('{$short_esc}', '', 'subject', '1', '{$mode_esc}', '{$class_esc}', '{$subj_esc}')";
                $xoopsDB->queryF($insert_sql);

                $sql3 = 'SELECT subject_id FROM ' . $xoopsDB->prefix('es_timetable_subject')
                    . " WHERE s_subject = '{$subj_esc}' ORDER BY subject_id DESC LIMIT 1";
                $result3 = $xoopsDB->query($sql3);
                if ($result3 && ($row2 = $xoopsDB->fetchArray($result3))) {
                    $tid = intval($row2['subject_id']);
                    $edu['subject'][$new_subject] = $tid;

                    // 新科目的年級設定（全年級）
                    foreach (($DEF_SET['grade'] ?? []) as $ty) {
                        $ty_int = intval($ty);
                        if ($ty_int > 0) {
                            $insert_y = 'INSERT INTO ' . $xoopsDB->prefix('es_timetable_subject_year')
                                . " (`grade`, `subject_id`) VALUES ('{$ty_int}', '{$tid}')";
                            $xoopsDB->queryF($insert_y);
                        }
                    }
                }
            }
        }
    }

    // 課表對照表
    $cy = [
        '一年級' => 1, '二年級' => 2, '三年級' => 3,
        '四年級' => 4, '五年級' => 5, '六年級' => 6,
        '七年級' => 7, '八年級' => 8, '九年級' => 9,
    ];
    $cw = [
        '週一' => 1, '週二' => 2, '週三' => 3, '週四' => 4,
        '週五' => 5, '週六' => 6, '週日' => 7,
    ];
    $cs = [
        '第一節' => 1, '第二節' => 2, '第三節' => 3, '第四節' => 4, '第五節' => 5,
        '第六節' => 6, '第七節' => 7, '第八節' => 8, '第九節' => 9, '第十節' => 10,
    ];

    $message .= '寫入課表<br>';
    $sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable_tmp');
    $result = $xoopsDB->query($sql);
    $imported_count = 0;
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $grade_num = intval($cy[$row['class_year'] ?? ''] ?? 0);
            $c_id = intval(mb_substr((string) ($row['class_id'] ?? ''), 1, 2, 'UTF-8'));
            if ($grade_num > 0) {
                if ($get_max['min_y'] === 0 || $get_max['min_y'] > $grade_num) {
                    $get_max['min_y'] = $grade_num;
                }
                if ($get_max['max_y'] < $grade_num) {
                    $get_max['max_y'] = $grade_num;
                }
            }

            $c_ord = $grade_num * 100 + $c_id;
            $tea_name = trim((string) ($row['teacher'] ?? ''));
            $tea_id = intval($edu['teacher'][$tea_name] ?? 0);
            $day = intval($cw[$row['weekday'] ?? ''] ?? 0);
            $sect = intval($cs[$row['sect'] ?? ''] ?? 0);
            $ss_subject = trim((string) ($row['subject'] ?? ''));
            $ss_id = intval($edu['subject'][$ss_subject] ?? 0);

            if ($c_ord <= 0 || $day <= 0 || $sect <= 0 || $ss_id <= 0) {
                continue;
            }

            $insert_sql = 'INSERT INTO ' . $xoopsDB->prefix('es_timetable')
                . ' (`school_year`, `semester`, `class_id`, `teacher`, `day`, `sector`, `ss_id`, `room`) '
                . "VALUES ('{$y}', '{$s}', '{$c_ord}', '{$tea_id}', '{$day}', '{$sect}', '{$ss_id}', '')";
            if ($xoopsDB->queryF($insert_sql)) {
                ++$imported_count;
            }
        }
    }

    $message .= "匯入完成（共寫入 {$imported_count} 筆課表資料）<br>";
    $message .= '再進入 <a href="set_teacher.php">任課教師</a> 頁中檢查教師名冊是否完整。';
}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('message', $message);
$xoopsTpl->assign('tab', $tab);

include_once 'footer.php';
