<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-07-20
// $Id:$
// ------------------------------------------------------------------------- //
//引入TadTools的函式庫
use XoopsModules\Tadtools\Utility;

if (!file_exists(XOOPS_ROOT_PATH . '/modules/e_stud_import/es_comm_function.php')) {
    redirect_header('http://campus-xoops.tn.edu.tw/modules/tad_modules/index.php?module_sn=33', 3, '需要單位名稱模組(e_stud_import)1.9以上');
}
include_once XOOPS_ROOT_PATH . '/modules/e_stud_import/es_comm_function.php';

/********************* 自訂函數 *********************/

function es_timetable_json_output($data, $statusCode = 200)
{
    if (isset($GLOBALS['xoopsLogger']) && is_object($GLOBALS['xoopsLogger'])) {
        $GLOBALS['xoopsLogger']->activated = false;
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    if (!headers_sent()) {
        http_response_code((int) $statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Pragma: no-cache');
        header('X-Content-Type-Options: nosniff');
    }

    $options = JSON_FORCE_OBJECT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
        $options |= JSON_INVALID_UTF8_SUBSTITUTE;
    }

    $json = json_encode($data, $options);
    if ($json === false) {
        if (!headers_sent()) {
            http_response_code(500);
        }
        $json = json_encode(
            ['error' => 'JSON encoding failed'],
            JSON_FORCE_OBJECT | JSON_UNESCAPED_UNICODE
        );
    }

    echo $json;
    exit;
}

/**
 * 取得本模組 AJAX 專用 CSRF Token（綁定 Session，可於單頁多次排課操作重用）
 */
function es_timetable_get_csrf_token()
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        @session_start();
    }
    if (empty($_SESSION['es_timetable_csrf_token']) || !is_string($_SESSION['es_timetable_csrf_token'])) {
        try {
            $_SESSION['es_timetable_csrf_token'] = bin2hex(random_bytes(32));
        } catch (\Throwable $e) {
            $_SESSION['es_timetable_csrf_token'] = hash('sha256', uniqid((string) mt_rand(), true));
        }
    }
    return $_SESSION['es_timetable_csrf_token'];
}

/**
 * 驗證 AJAX CSRF Token（支援 X-CSRF-Token 標頭或 POST csrf_token 欄位）
 */
function es_timetable_verify_csrf_token()
{
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        @session_start();
    }
    $expected = $_SESSION['es_timetable_csrf_token'] ?? '';
    if (!is_string($expected) || $expected === '') {
        return false;
    }

    $provided = '';
    if (!empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $provided = trim((string) $_SERVER['HTTP_X_CSRF_TOKEN']);
    } elseif (isset($_POST['csrf_token'])) {
        $provided = trim((string) $_POST['csrf_token']);
    }

    if ($provided === '') {
        return false;
    }

    return hash_equals($expected, $provided);
}

/**
 * 強制驗證寫入型 AJAX 請求必須為 POST 且通過 CSRF 驗證
 */
function es_timetable_require_post_csrf()
{
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if ($method !== 'POST') {
        es_timetable_json_output(['error' => '僅允許使用 POST 方法進行修改操作'], 405);
    }
    if (!es_timetable_verify_csrf_token()) {
        es_timetable_json_output(['error' => '安全驗證失敗或連線逾時，請重新整理頁面後再試'], 403);
    }
}

/**
 * 檢查目前登入者是否為教職員（或管理員）
 */
function es_timetable_is_teacher_user()
{
    global $xoopsUser, $xoopsModule, $DEF_SET;
    if (!isset($xoopsUser) || !is_object($xoopsUser)) {
        return false;
    }
    if (isset($xoopsModule) && is_object($xoopsModule) && $xoopsUser->isAdmin($xoopsModule->getVar('mid'))) {
        return true;
    }
    $teacherGroup = intval($DEF_SET['teacher_group'] ?? 0);
    if ($teacherGroup > 0 && in_array($teacherGroup, $xoopsUser->groups())) {
        return true;
    }
    return false;
}

/**
 * 安全跳脫 HTML 輸出
 */
function es_timetable_h($str)
{
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}

// 初始化設定
$DEF_SET = [];
$DEF_SET['days'] = intval($xoopsModuleConfig['es_tt_days'] ?? 5);
$DEF_SET['days_sm'] = $DEF_SET['days'] + 1;
$DEF_SET['sects'] = intval($xoopsModuleConfig['es_tt_sects'] ?? 7);
$DEF_SET['sects_sm'] = $DEF_SET['sects'] + 1;
$DEF_SET['m_sects'] = intval($xoopsModuleConfig['es_tt_m_sects'] ?? 4);
$DEF_SET['sects_first_show'] = !empty($xoopsModuleConfig['es_tt_m_sects_first_show']);
$DEF_SET['sects_first'] = (string) ($xoopsModuleConfig['es_tt_m_sects_first'] ?? '早自習');
$DEF_SET['input'] = !empty($xoopsModuleConfig['es_tt_class_input']);
$DEF_SET['es_tt_local'] = (string) ($xoopsModuleConfig['es_tt_local'] ?? '閩南語');
$DEF_SET['grade'] = array_values(array_filter(array_map('trim', preg_split('/[,]/', (string) ($xoopsModuleConfig['es_tt_grade'] ?? '1,2,3,4,5,6'))), function ($v) {
    return $v !== '';
}));
$DEF_SET['teacher_group'] = intval($xoopsModuleConfig['es_tt_teacher_group'] ?? 4);

$DEF_SET['es_tt_week_D'] = !empty($xoopsModuleConfig['es_tt_week_D']);

$DEF_SET['es_tt_showYear'] = intval($xoopsModuleConfig['es_tt_sm__OpenYear'] ?? 0);
$DEF_SET['es_tt_showSemester'] = intval($xoopsModuleConfig['es_tt_sm__OpenSemester'] ?? 0);
$DEF_SET['noon_show'] = !empty($xoopsModuleConfig['es_tt_noon_show']);

$DEF_SET['self_chk'] = !empty($xoopsModuleConfig['es_tt_class_self_chk']);

// 匯出 word 文字大小
$DEF_SET['es_tt_fontsize'] = intval($xoopsModuleConfig['es_tt_fontsize'] ?? 12);
if ($DEF_SET['es_tt_fontsize'] <= 0) {
    $DEF_SET['es_tt_fontsize'] = 12;
}

// 中文節次
$DEF_SET['sects_cht'] = preg_split('/[,]/', (string) ($xoopsModuleConfig['es_tt_m_sects_cht'] ?? '第一節,第二節,第三節,第四節,第五節,第六節,第七節'));
$DEF_SET['sects_cht_list'] = [];
$i = 1;
foreach ($DEF_SET['sects_cht'] as $sect_name) {
    $DEF_SET['sects_cht_list'][$i] = trim((string) $sect_name);
    ++$i;
}

// 上課時間
$time_list = preg_split('/[,]/', (string) ($xoopsModuleConfig['es_tt_m_sects_time'] ?? ''));
$DEF_SET['time_list'] = [];
$i = 1;
foreach ($time_list as $sect_name) {
    $DEF_SET['time_list'][$i] = trim((string) $sect_name);
    ++$i;
}

// 特殊班 9901
$DEF_SET['spe_class'] = preg_split('/[,]/', (string) ($xoopsModuleConfig['es_tt_spe_class'] ?? ''));
$DEF_SET['spe_class_list'] = [];
$DEF_SET['spe_class_list_teacher'] = [];
$DEF_SET['spe_teacher_in_class'] = [];
$i = 9901;
foreach ($DEF_SET['spe_class'] as $spe_class_name) {
    // 班名_教師名
    $spec_class_teach = preg_split('/[_]/', trim((string) $spe_class_name));
    if (!empty($spec_class_teach[0])) {
        $DEF_SET['spe_class_list'][$i] = trim((string) $spec_class_teach[0]);
        if (!empty($spec_class_teach[1])) {
            // 教師以名字做判別
            $stea = trim((string) $spec_class_teach[1]);
            $DEF_SET['spe_class_list_teacher'][$i] = $stea;
            $DEF_SET['spe_teacher_in_class'][$stea] = $i;
        }
        ++$i;
    }
}

// 外聘教師類別
$DEF_SET['es_tt_ex_teach_kind'] = preg_split('/[,]/', (string) ($xoopsModuleConfig['es_tt_ex_teach_kind'] ?? ''));
$DEF_SET['es_tt_exteach'] = [];
$DEF_SET['es_tt_exteach_message'] = '';
$i = 2;
foreach ($DEF_SET['es_tt_ex_teach_kind'] as $over_name) {
    $over_name = trim((string) $over_name);
    if ($over_name === '') {
        continue;
    }
    $DEF_SET['es_tt_exteach'][$i] = $over_name;
    // 說明文字
    $DEF_SET['es_tt_exteach_message'] .= $i . '-' . $over_name . ' , ';
    ++$i;
}

// 校內減課經費來源
$DEF_SET['es_tt_over'] = preg_split('/[,]/', (string) ($xoopsModuleConfig['es_tt_over_list'] ?? '超鐘點'));
$DEF_SET['es_tt_over_list'] = [];
$DEF_SET['es_tt_over_list2'] = [];
$i = 1;
foreach ($DEF_SET['es_tt_over'] as $over_name) {
    $over_name = trim((string) $over_name);
    if ($over_name === '') {
        continue;
    }
    $DEF_SET['es_tt_over_list'][$i] = $over_name;
    $DEF_SET['es_tt_over_list2'][$i] = $i . '-' . $over_name;
    ++$i;
}

$DEF_SET['week'] = ['', '週一', '週二', '週三', '週四', '週五', '週六', '週日'];

$DEF_SET['es_tt_Holiday_KW'] = array_values(array_filter(array_map('trim', preg_split('/[,]/', (string) ($xoopsModuleConfig['es_tt_holiday_kw'] ?? '放假,補假'))), function ($v) {
    return $v !== '';
}));

// 是否獨立模式
$DEF_SET['es_tt_single_mode'] = !empty($xoopsModuleConfig['es_tt_single_mode']);
// 獨立模式班級
$sm_class_num = preg_split('/[,]/', (string) ($xoopsModuleConfig['es_tt_sm_class_num'] ?? ''));
$DEF_SET['sm_class_id'] = [];
// 獨立模式班級列表
foreach ($DEF_SET['grade'] as $gi => $gg) {
    $cnt = intval($sm_class_num[$gi] ?? 0);
    for ($i = 1; $i <= $cnt; ++$i) {
        $c_id = sprintf('%03d', intval($gg) * 100 + $i);
        $DEF_SET['sm_class_id'][$c_id] = $c_id;
    }
}

// 由 tad_cal 中取得放假日
function get_tad_cal_holiday($kword, $beg_date = '', $end_date = '')
{
    global $xoopsDB;

    $data = [];
    if (empty($kword) || !is_array($kword)) {
        return $data;
    }

    // 無行事曆則略去
    $sql = 'SELECT count(`start`) FROM ' . $xoopsDB->prefix('tad_cal_event');
    $result = $xoopsDB->query($sql);
    if (empty($result)) {
        return $data;
    }

    // 假日關鍵字
    $conds = [];
    foreach ($kword as $w) {
        $w = trim((string) $w);
        if ($w === '') {
            continue;
        }
        $w_esc = $xoopsDB->escape($w);
        $conds[] = "`title` LIKE '%{$w_esc}%'";
    }
    if (empty($conds)) {
        return $data;
    }
    $query_sql = implode(' OR ', $conds);

    // 學期
    $n_month = (int) date('n');
    if ($n_month < 2) {
        $b_date = ((int) date('Y') - 1) . '-08-01';
        $e_date = date('Y') . '-01-31';
    } elseif ($n_month > 7) {
        $b_date = date('Y') . '-08-01';
        $e_date = ((int) date('Y') + 1) . '-01-31';
    } else {
        $b_date = date('Y') . '-02-01';
        $e_date = date('Y') . '-07-31';
    }

    if ($beg_date === '') {
        $beg_date = $b_date;
    }
    if ($end_date === '') {
        $end_date = $e_date;
    }

    $beg_esc = $xoopsDB->escape((string) $beg_date);
    $end_esc = $xoopsDB->escape((string) $end_date);

    $sql = 'SELECT `start`, `title` FROM ' . $xoopsDB->prefix('tad_cal_event')
        . " WHERE `start` >= '{$beg_esc}' AND `start` <= '{$end_esc}' AND ({$query_sql}) ORDER BY `start`";

    $result = $xoopsDB->query($sql);
    if (!$result) {
        return $data;
    }
    while ($row = $xoopsDB->fetchArray($result)) {
        $h_d = substr((string) ($row['start'] ?? ''), 0, 10);
        if ($h_d !== '') {
            $data[$h_d] = (string) ($row['title'] ?? '');
        }
    }

    return $data;
}

// 課表中要用到特殊班
function get_timetable_class_list_c($mode = 'short')
{
    global $DEF_SET;
    // 獨立模式
    if (!empty($DEF_SET['es_tt_single_mode'])) {
        $class_list = $DEF_SET['sm_class_id'] ?? [];
    } else {
        $class_list = es_class_name_list_c($mode);
        if (!is_array($class_list)) {
            $class_list = [];
        }
    }
    // 特殊班
    foreach (($DEF_SET['spe_class_list'] ?? []) as $class_id => $class_name) {
        $class_list[$class_id] = $class_name;
    }

    return $class_list;
}

function get_timetable_info($adm = false)
{
    // 取得課表內容--最近的年度、期別
    global $xoopsDB, $DEF_SET;

    $data = [
        'year' => 0,
        'semester' => 0,
        'class' => 0,
    ];

    $sql = 'SELECT school_year, semester FROM ' . $xoopsDB->prefix('es_timetable')
        . ' ORDER BY school_year DESC, semester DESC LIMIT 1';
    $result = $xoopsDB->query($sql);
    $row = $result ? $xoopsDB->fetchArray($result) : false;

    // 如果在偏好中設定，只取得指定學期
    if ($adm || intval($DEF_SET['es_tt_showSemester'] ?? 0) === 0) {
        $data['year'] = is_array($row) ? intval($row['school_year'] ?? 0) : 0;
        $data['semester'] = is_array($row) ? intval($row['semester'] ?? 0) : 0;
    } else {
        $data['year'] = intval($DEF_SET['es_tt_showYear'] ?? 0);
        $data['semester'] = intval($DEF_SET['es_tt_showSemester'] ?? 0);
    }

    if ($data['year'] > 0 && $data['semester'] > 0) {
        $sql = 'SELECT COUNT(DISTINCT class_id) AS cc FROM ' . $xoopsDB->prefix('es_timetable')
            . " WHERE school_year = '{$data['year']}' AND semester = '{$data['semester']}'";
        $result = $xoopsDB->query($sql);
        $row2 = $result ? $xoopsDB->fetchArray($result) : false;
        $data['class'] = is_array($row2) ? intval($row2['cc'] ?? 0) : 0;
    }

    return $data;
}

// 取出課表內容
function get_timetable_data($mode, $y, $s, $class_sel = 'all', $over_id = '')
{
    global $xoopsDB;

    $data = [];
    if (!in_array($mode, ['teacher', 'class_id', 'room'], true)) {
        return $data;
    }

    $y = intval($y);
    $s = intval($s);
    $over_int = intval($over_id);
    $where_plus = '';
    if ($over_int > 0) {
        // 超鐘點部份，只在 teacher 模式
        $where_plus = " AND c_kind = '{$over_int}' ";
    }

    if ($mode === 'teacher') {
        $sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable')
            . " WHERE school_year = '{$y}' AND semester = '{$s}' {$where_plus} ORDER BY teacher, day, sector, week_d";
    } elseif ($mode === 'class_id') {
        if ($class_sel === 'all' || $class_sel === '' || $class_sel === null) {
            $sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable')
                . " WHERE school_year = '{$y}' AND semester = '{$s}' ORDER BY class_id, day, sector, week_d";
        } else {
            $class_esc = $xoopsDB->escape((string) $class_sel);
            $sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable')
                . " WHERE school_year = '{$y}' AND semester = '{$s}' AND class_id = '{$class_esc}' ORDER BY class_id, day, sector, week_d";
        }
    } else {
        $sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable')
            . " WHERE school_year = '{$y}' AND semester = '{$s}' AND room <> '' ORDER BY room, day, sector, week_d";
    }

    $result = $xoopsDB->query($sql);
    if (!$result) {
        return $data;
    }

    $old_key = '';
    $tab = [];
    while ($row = $xoopsDB->fetchArray($result)) {
        $key = $row[$mode]; // 取得該師目前代號或該班代號

        if ($old_key === '') {
            $old_key = $key;
        }
        if ($old_key != $key) {
            $data[$old_key] = $tab;
            $old_key = $key;
            $tab = [];
        }

        $d = intval($row['day']);
        $sect = intval($row['sector']);
        $w = intval($row['week_d'] ?? 0);

        $cell = [
            'class_id' => $row['class_id'],
            'teacher' => $row['teacher'],
            'ss_id' => $row['ss_id'],
            'room' => $row['room'] ?? '',
            'other' => '',
        ];

        // 如果同教師教兩班
        if (!empty($tab[$d][$sect][$w])) {
            $cell['other'] = $tab[$d][$sect][$w]['class_id'];
        }
        $tab[$d][$sect][$w] = $cell;
    }

    if ($old_key !== '') {
        $data[$old_key] = $tab;
    }

    return $data;
}

// 取出課表 room
function get_class_room_list($y, $s)
{
    global $xoopsDB;

    $y = intval($y);
    $s = intval($s);
    $data = [0 => '選擇查看教室'];

    $sql = 'SELECT room FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$y}' AND semester = '{$s}' AND room <> '' GROUP BY room ORDER BY room";

    $result = $xoopsDB->query($sql);
    if (!$result) {
        return $data;
    }
    while ($row = $xoopsDB->fetchArray($result)) {
        $data[] = $row['room'];
    }

    return $data;
}

function get_subject_list()
{
    // 取得科目名稱
    global $xoopsDB;
    $data = [];
    $sql = 'SELECT subject_id, subject_name FROM ' . $xoopsDB->prefix('es_timetable_subject') . ' ORDER BY subject_id';
    $result = $xoopsDB->query($sql);
    if (!$result) {
        return $data;
    }
    while ($row = $xoopsDB->fetchArray($result)) {
        $data[$row['subject_id']] = $row['subject_name'];
    }

    return $data;
}

function get_subject_data_list()
{
    // 取得科目資料庫中多欄位
    global $xoopsDB;
    $data = [];
    $sql = 'SELECT subject_id, subject_name, subject_scope, e_subject, s_subject FROM '
        . $xoopsDB->prefix('es_timetable_subject') . ' ORDER BY subject_id';
    $result = $xoopsDB->query($sql);
    if (!$result) {
        return $data;
    }
    while ($row = $xoopsDB->fetchArray($result)) {
        $data[$row['subject_id']] = [
            'subject' => $row['subject_name'] ?? '',
            'scope' => $row['subject_scope'] ?? '',
            'e_subject' => $row['e_subject'] ?? '',
            's_subject' => $row['s_subject'] ?? '',
        ];
    }

    return $data;
}

function get_subject_grade_list()
{
    // 取得目前的各年級使用科目
    global $xoopsDB;
    $data = [];
    $sql = 'SELECT subject_id, grade FROM ' . $xoopsDB->prefix('es_timetable_subject_year') . ' ORDER BY grade, subject_id';
    $result = $xoopsDB->query($sql);
    if (!$result) {
        return $data;
    }
    while ($row = $xoopsDB->fetchArray($result)) {
        $data[$row['grade']][$row['subject_id']] = $row['subject_id'];
    }

    return $data;
}

function sync_teacher($teacher_group = 4)
{
    // 同步
    $school_teacher = get_teacher_list($teacher_group, 0);
    if (!is_array($school_teacher)) {
        return;
    }
    foreach ($school_teacher as $uid => $user) {
        join_table_teacher($uid, $user['name'] ?? '');
    }
}

function join_table_teacher($uid, $user)
{
    // 加入教師
    global $xoopsDB;
    $uid = intval($uid);
    $user_esc = $xoopsDB->escape(trim((string) $user));
    if ($user_esc === '') {
        return;
    }

    $sql = 'SELECT teacher_id, user_id, name FROM ' . $xoopsDB->prefix('es_timetable_teacher')
        . " WHERE user_id = '{$uid}' OR name = '{$user_esc}' LIMIT 1";

    $result = $xoopsDB->query($sql);
    $row = $result ? $xoopsDB->fetchArray($result) : false;

    if (!is_array($row)) {
        $sql_write = 'INSERT INTO ' . $xoopsDB->prefix('es_timetable_teacher')
            . " (`user_id`, `name`) VALUES ('{$uid}', '{$user_esc}')";
        $xoopsDB->queryF($sql_write);
    } elseif (empty($row['user_id'])) {
        $teacher_id = intval($row['teacher_id']);
        $sql_write = 'UPDATE ' . $xoopsDB->prefix('es_timetable_teacher')
            . " SET user_id = '{$uid}' WHERE teacher_id = '{$teacher_id}'";
        $xoopsDB->queryF($sql_write);
    }
}

function get_table_teacher_data()
{
    // 取得目前教師
    global $xoopsDB;
    $table_teacher = [];

    $sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable_teacher') . ' ORDER BY hide, teacher_id DESC';
    $result = $xoopsDB->query($sql);
    if (!$result) {
        return $table_teacher;
    }
    while ($row = $xoopsDB->fetchArray($result)) {
        $table_teacher[$row['teacher_id']] = $row;
    }

    return $table_teacher;
}

function get_table_teacher_data_order_classid($y, $s)
{
    // 教師名單，級任在前、科任在後
    global $xoopsDB;

    $y = intval($y);
    $s = intval($s);
    $teacher = get_table_teacher_data();
    $table_teacher = [];
    $t_list = [];

    // 大於10節 為級任
    $sql = 'SELECT teacher, class_id, COUNT(*) AS cc FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$y}' AND semester = '{$s}' GROUP BY teacher, class_id HAVING cc > 10 ORDER BY class_id";
    $result = $xoopsDB->query($sql);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $tid = $row['teacher'];
            if (empty($t_list[$tid]) && isset($teacher[$tid])) {
                $table_teacher[$tid] = $teacher[$tid];
                $t_list[$tid] = 1;
            }
        }
    }

    // 其餘為科任
    foreach ($teacher as $key => $tea_data) {
        if (empty($t_list[$key])) {
            $table_teacher[$key] = $tea_data;
            $t_list[$key] = 1;
        }
    }

    return $table_teacher;
}

function get_table_teacher_list($mode = 'hide', $sortByname = '')
{
    // 取得目前教師
    global $xoopsDB;
    $table_teacher = [];

    if ($mode === 'all') {
        // 全部
        $sql = 'SELECT teacher_id, user_id, name FROM ' . $xoopsDB->prefix('es_timetable_teacher') . ' ORDER BY name';
    } else {
        // 不出現隱去者
        if ($sortByname) {
            $sql = 'SELECT a.teacher_id, a.user_id, a.name, a.kind, b.class_id, b.staff FROM '
                . $xoopsDB->prefix('es_timetable_teacher') . ' a '
                . 'LEFT JOIN ' . $xoopsDB->prefix('e_classteacher') . ' b ON a.user_id = b.uid '
                . "WHERE a.hide = '0' ORDER BY a.name";
        } else {
            $sql = 'SELECT a.teacher_id, a.user_id, a.name, a.kind, b.class_id, b.staff FROM '
                . $xoopsDB->prefix('es_timetable_teacher') . ' a '
                . 'LEFT JOIN ' . $xoopsDB->prefix('e_classteacher') . ' b ON a.user_id = b.uid '
                . "WHERE a.hide = '0' ORDER BY a.kind, b.staff, b.class_id, a.name";
        }
    }

    $result = $xoopsDB->query($sql);
    if (!$result) {
        return $table_teacher;
    }
    while ($row = $xoopsDB->fetchArray($result)) {
        $table_teacher[$row['teacher_id']] = $row['name'];
    }

    return $table_teacher;
}

function get_my_id_in_timetable($uid = 0)
{
    // 取得 $uid 在課表中 teacher_id
    global $xoopsDB, $xoopsUser;
    $uid = intval($uid);
    if (!$uid) {
        if (!isset($xoopsUser) || !is_object($xoopsUser)) {
            return 0;
        }
        $uid = intval($xoopsUser->uid());
    }
    if ($uid <= 0) {
        return 0;
    }

    $teacher_id = 0;
    $sql = 'SELECT teacher_id FROM ' . $xoopsDB->prefix('es_timetable_teacher')
        . " WHERE user_id = '{$uid}' LIMIT 1";

    $result = $xoopsDB->query($sql);
    if ($result && ($data_row = $xoopsDB->fetchArray($result))) {
        $teacher_id = intval($data_row['teacher_id']);
    }

    return $teacher_id;
}

// 取得教師名冊， 群組代碼， 顯示模式(0:只取資料， 1:轉換EMAIL、職稱)
function get_teacher_list($teach_group_id, $show = 0)
{
    global $xoopsDB;
    $teach_group_id = intval($teach_group_id);
    $teacher = [];

    $sql = 'SELECT u.uid, u.name, u.uname, u.email, u.user_viewemail, u.url, c.staff, g.groupid, c.class_id FROM '
        . $xoopsDB->prefix('groups_users_link') . ' AS g '
        . 'LEFT JOIN ' . $xoopsDB->prefix('users') . ' AS u ON u.uid = g.uid '
        . 'LEFT JOIN ' . $xoopsDB->prefix('e_classteacher') . ' AS c ON u.uid = c.uid '
        . "WHERE g.groupid = '{$teach_group_id}' GROUP BY u.uid ORDER BY c.staff, c.class_id, u.name";

    $result = $xoopsDB->query($sql);
    if (!$result) {
        return $teacher;
    }
    while ($row = $xoopsDB->fetchArray($result)) {
        if (empty($row['name'])) {
            $row['name'] = $row['uname'] ?? '';
        }
        if ($show) {
            // email
            if (!empty($row['email']) && !empty($row['user_viewemail']) && function_exists('email_protect')) {
                $row['email_show'] = email_protect($row['email']);
            }
            // 班級
            $job_arr = preg_split('/[-]/', (string) ($row['staff'] ?? ''));
            $row['staff'] = $job_arr[1] ?? ($job_arr[0] ?? '');
            if (!empty($row['class_id'])) {
                $row['staff'] .= '-' . $row['class_id'] . '班';
            }
        }
        $teacher[$row['uid']] = $row;
    }

    return $teacher;
}

function ckeck_teacher_name_double()
{
    global $xoopsDB;
    $data = '';
    // 檢查教師名是否重複
    $sql = 'SELECT name, COUNT(*) AS cc FROM ' . $xoopsDB->prefix('es_timetable_teacher')
        . ' WHERE hide = 0 GROUP BY name HAVING cc > 1';
    $result = $xoopsDB->query($sql);
    if (!$result) {
        return $data;
    }
    while ($row = $xoopsDB->fetchArray($result)) {
        $data .= '教師姓名有重複：' . es_timetable_h($row['name']) . '，請檢查任課教師名冊！<br>';
    }
    return $data;
}

function check_timetable_double($y, $s)
{
    // 檢查是否有重複
    global $xoopsDB, $DEF_SET;

    $y = intval($y);
    $s = intval($s);
    $data = '';
    if (!$y || !$s) {
        return $data;
    }

    // 取得中文班名
    $class_list_c = get_timetable_class_list_c('short');
    // 讀取科目
    $subject = get_subject_list();

    // 班級同一節有兩科
    $sql = 'SELECT class_id, day, sector, week_d, COUNT(*) AS cc FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$y}' AND semester = '{$s}' GROUP BY class_id, day, sector, week_d HAVING cc > 1";
    $result = $xoopsDB->query($sql);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $cname = es_timetable_h($class_list_c[$row['class_id']] ?? $row['class_id']);
            $wname = es_timetable_h($DEF_SET['week'][$row['day']] ?? $row['day']);
            $sname = es_timetable_h($DEF_SET['sects_cht_list'][$row['sector']] ?? $row['sector']);
            $data .= "(一班多節){$cname} {$wname}-{$sname} (把該班該節科目先移除)<br>";
        }
    }

    // 教師同一節有兩科
    $teacher_list = get_table_teacher_data();
    $sql = 'SELECT teacher, day, sector, week_d, COUNT(*) AS cc FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$y}' AND semester = '{$s}' GROUP BY teacher, day, sector, week_d HAVING cc > 1";
    $result = $xoopsDB->query($sql);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $tname = es_timetable_h($teacher_list[$row['teacher']]['name'] ?? $row['teacher']);
            $wname = es_timetable_h($DEF_SET['week'][$row['day']] ?? $row['day']);
            $sname = es_timetable_h($DEF_SET['sects_cht_list'][$row['sector']] ?? $row['sector']);
            $data .= "(一師多節){$tname} -- {$wname}{$sname} --- ";

            $tid = intval($row['teacher']);
            $day = intval($row['day']);
            $sect = intval($row['sector']);
            $sql2 = 'SELECT class_id, ss_id FROM ' . $xoopsDB->prefix('es_timetable')
                . " WHERE school_year = '{$y}' AND semester = '{$s}' AND teacher = '{$tid}' AND `day` = '{$day}' AND sector = '{$sect}'";
            $result2 = $xoopsDB->query($sql2);
            if ($result2) {
                while ($row2 = $xoopsDB->fetchArray($result2)) {
                    $cname2 = es_timetable_h($class_list_c[$row2['class_id']] ?? $row2['class_id']);
                    $subj2 = es_timetable_h($subject[$row2['ss_id']] ?? '');
                    $data .= "{$cname2}{$subj2} , ";
                }
            }
            $data .= '(可能為大班級上課)<br>';
        }
    }

    // 教室
    $sql = 'SELECT room, day, sector, COUNT(*) AS cc FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$y}' AND semester = '{$s}' AND room <> '' GROUP BY room, day, sector HAVING cc > 1";
    $result = $xoopsDB->query($sql);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $room_h = es_timetable_h($row['room']);
            $wname = es_timetable_h($DEF_SET['week'][$row['day']] ?? $row['day']);
            $sname = es_timetable_h($DEF_SET['sects_cht_list'][$row['sector']] ?? $row['sector']);
            $data .= "{$room_h} 教室--{$wname}-{$sname} --- ";

            $room_esc = $xoopsDB->escape((string) $row['room']);
            $day = intval($row['day']);
            $sect = intval($row['sector']);
            $sql2 = 'SELECT class_id, teacher FROM ' . $xoopsDB->prefix('es_timetable')
                . " WHERE school_year = '{$y}' AND semester = '{$s}' AND room = '{$room_esc}' AND `day` = '{$day}' AND sector = '{$sect}'";
            $result2 = $xoopsDB->query($sql2);
            if ($result2) {
                while ($row2 = $xoopsDB->fetchArray($result2)) {
                    $cname2 = es_timetable_h($class_list_c[$row2['class_id']] ?? $row2['class_id']);
                    $tid2 = intval($row2['teacher']);
                    $tname2 = es_timetable_h($teacher_list[$row2['teacher']]['name'] ?? '');
                    $data .= "{$cname2} (<a href=\"set_room.php?teacher_id={$tid2}\">{$tname2}</a>) , ";
                }
            }
            $data .= '<br>';
        }
    }

    // 單雙週有無配對
    $sql = 'SELECT class_id, day, sector, SUM(week_d) AS wsum FROM ' . $xoopsDB->prefix('es_timetable')
        . " WHERE school_year = '{$y}' AND semester = '{$s}' GROUP BY class_id, day, sector HAVING (wsum > 0 AND wsum < 3)";
    $result = $xoopsDB->query($sql);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $cid = intval($row['class_id']);
            $cname = es_timetable_h($class_list_c[$row['class_id']] ?? $row['class_id']);
            $wname = es_timetable_h($DEF_SET['week'][$row['day']] ?? $row['day']);
            $sname = es_timetable_h($DEF_SET['sects_cht_list'][$row['sector']] ?? $row['sector']);
            $data .= "<a href=\"ed_timetable.php?class_id={$cid}\">{$cname}</a> 單雙週配對不完整--{$wname}-{$sname}";
            if (intval($row['wsum']) === 1) {
                $data .= ' 缺雙週排課';
            } elseif (intval($row['wsum']) === 2) {
                $data .= ' 缺單週排課';
            }
            $data .= '<br>';
        }
    }

    return $data;
}

// 取得單人、教室、班級課表
function get_ones_timetable($mode, $y, $s, $id)
{
    global $xoopsDB, $DEF_SET;

    $y = intval($y);
    $s = intval($s);
    $class_list_c = get_timetable_class_list_c('short');
    $subject = get_subject_list();
    $room_list = get_class_room_list($y, $s);
    $teacher_list = get_table_teacher_data();

    $data = [];
    for ($d = 1; $d <= $DEF_SET['days']; ++$d) {
        for ($ss = 1; $ss <= $DEF_SET['sects']; ++$ss) {
            $data[$d][$ss]['ss_id'] = 0;
        }
    }

    if ($mode === 'teacher') {
        $id_int = intval($id);
        $sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable')
            . " WHERE school_year = '{$y}' AND semester = '{$s}' AND teacher = '{$id_int}' ORDER BY day, sector, week_d";
    } elseif ($mode === 'room') {
        $id_esc = $xoopsDB->escape((string) $id);
        $sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable')
            . " WHERE school_year = '{$y}' AND semester = '{$s}' AND room = '{$id_esc}' ORDER BY day, sector, week_d";
    } else {
        $id_int = intval($id);
        $sql = 'SELECT * FROM ' . $xoopsDB->prefix('es_timetable')
            . " WHERE school_year = '{$y}' AND semester = '{$s}' AND class_id = '{$id_int}' ORDER BY day, sector, week_d";
    }

    $result = $xoopsDB->query($sql);
    if (!$result) {
        return $data;
    }

    while ($row = $xoopsDB->fetchArray($result)) {
        $row['subject_name'] = $subject[$row['ss_id']] ?? '';
        $row['teacher_name'] = $teacher_list[$row['teacher']]['name'] ?? '';
        $row['room'] = $row['room'] ?? '';
        $found_room = ($row['room'] !== '') ? array_search($row['room'], $room_list, true) : false;
        $row['room_id'] = ($found_room !== false) ? $found_room : 0;

        $row['other'] = '';
        $row['self_lock'] = 0;
        // 級任的課表教學組已設定的要保護
        if (!empty($DEF_SET['self_chk']) && intval($row['self_chk'] ?? 0) === 0) {
            $row['self_lock'] = 1;
        }

        $d = intval($row['day']);
        $sect = intval($row['sector']);
        $w = intval($row['week_d'] ?? 0);

        // 如果同教師教兩班
        if (!empty($data[$d][$sect][$w]) && is_array($data[$d][$sect][$w])) {
            $orow = $data[$d][$sect][$w];
            $ocname = $class_list_c[$orow['class_id']] ?? $orow['class_id'];
            $row['other'] = trim($ocname . ($orow['subject_name'] ?? '') . ' ' . ($orow['other'] ?? ''));
        }
        $data[$d][$sect][$w] = $row;
    }

    return $data;
}

// =================================================================================================
function get_class_list()
{
    // 取得全校班級列表
    global $xoopsDB;
    $data = [];

    $sql = 'SELECT class_id FROM ' . $xoopsDB->prefix('e_student') . ' GROUP BY class_id';
    $result = $xoopsDB->query($sql);
    if (!$result) {
        return $data;
    }
    while ($row = $xoopsDB->fetchArray($result)) {
        $data[$row['class_id']] = $row['class_id'];
    }

    return $data;
}

function get_class_grade_list()
{
    // 取得全校年級列表
    global $xoopsDB;
    $data = [];
    $sql = 'SELECT SUBSTR(`class_id`, 1, 1) AS grade FROM ' . $xoopsDB->prefix('e_student') . ' GROUP BY SUBSTR(`class_id`, 1, 1)';
    $result = $xoopsDB->query($sql);
    if (!$result) {
        return $data;
    }
    while ($row = $xoopsDB->fetchArray($result)) {
        $data[$row['grade']] = $row['grade'];
    }

    return $data;
}

function get_class_num()
{
    // 取得全校班級總數
    global $xoopsDB;
    $data = 0;

    $sql = 'SELECT COUNT(DISTINCT class_id) AS cc FROM ' . $xoopsDB->prefix('e_student');
    $result = $xoopsDB->query($sql);
    if ($result && ($row = $xoopsDB->fetchArray($result))) {
        $data = intval($row['cc'] ?? 0);
    }

    return $data;
}

function get_class_teacher_list()
{
    // 取得全部級任名冊
    global $xoopsDB, $DEF_SET;
    $class_id = [];
    $sql = 'SELECT t.uid, t.class_id, u.name FROM ' . $xoopsDB->prefix('e_classteacher') . ' t, '
        . $xoopsDB->prefix('users') . ' u WHERE t.uid = u.uid';

    $result = $xoopsDB->query($sql);
    if ($result) {
        while ($data_row = $xoopsDB->fetchArray($result)) {
            $class_id[$data_row['class_id']] = $data_row['name'];
        }
    }
    // 如果有特殊班指定
    foreach (($DEF_SET['spe_class_list'] ?? []) as $cid => $cname) {
        $class_id[$cid] = (string) ($DEF_SET['spe_class_list_teacher'][$cid] ?? '');
    }

    return $class_id;
}

function get_my_class_id($uid = 0)
{
    // 取得 $uid 的任教班級
    global $xoopsDB, $xoopsUser, $DEF_SET;
    $uid = intval($uid);
    if (!$uid) {
        if (!isset($xoopsUser) || !is_object($xoopsUser)) {
            return 0;
        }
        $uid = intval($xoopsUser->uid());
    }
    if ($uid <= 0) {
        return 0;
    }

    $uid_name = XoopsUser::getUnameFromId($uid, 1);
    $class_id = 0;

    $sql = 'SELECT class_id FROM ' . $xoopsDB->prefix('e_classteacher') . " WHERE uid = '{$uid}' LIMIT 1";
    $result = $xoopsDB->query($sql);
    if ($result && ($data_row = $xoopsDB->fetchArray($result))) {
        $class_id = $data_row['class_id'];
    }

    // 特殊班中指定教師名
    if (!empty($DEF_SET['spe_teacher_in_class'][$uid_name])) {
        $class_id = $DEF_SET['spe_teacher_in_class'][$uid_name];
    }

    return $class_id;
}
