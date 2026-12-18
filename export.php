<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-07-20
// $Id:$
// ------------------------------------------------------------------------- //
/*-----------引入檔案區--------------*/
//include_once 'header_admin.php';

include_once 'header.php';

require_once XOOPS_ROOT_PATH . '/modules/tadtools/vendor/autoload.php';

use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

/*-----------function區--------------*/

//取得中文班名
//$class_list_c = es_class_name_list_c('long')  ;
$class_list_c = get_timetable_class_list_c('long');

/*-----------執行動作判斷區----------*/
if (isset($GLOBALS['xoopsLogger']) && is_object($GLOBALS['xoopsLogger'])) {
    $GLOBALS['xoopsLogger']->activated = false;
}

//檢查目前的課表
$data['info'] = get_timetable_info();

$mid = 'class_id';
$n_class_id = intval($_GET['class_id'] ?? 0);
if ($n_class_id <= 0) {
    redirect_header('index.php', 3, '缺少有效的班級代號！');
}

//取得 班級模式，$n_class_id 班
$timetable = get_timetable_data($mid, $data['info']['year'], $data['info']['semester'], $n_class_id);
//var_dump($timetable);
//die();

if (empty($timetable)) {
    redirect_header('index.php', 3, '查無該班級的課表資料！');
}

    //var_dump( $timetable ) ;
    //科目
    $subject = get_subject_list();
    //讀取人名
    $teacher_list = get_table_teacher_data();

    //取得級任姓名
    $class_teacher_list = get_class_teacher_list();

    $PHPWord = new PHPWord();
    //$section = $PHPWord->createSection();

 /*
    $PHPWord->setDefaultFontName('標楷體'); //設定預設字型
    $PHPWord->setDefaultFontSize(14);     //設定預設字型大小
    */

/*
    $sectionStyle = array('orientation' => null,  'marginLeft' => 900); //頁面設定（orientation 的值可以是橫向landscape或直向portrait。設定項目有：orientation、marginTop、marginLeft、marginRight、marginBottom、borderTopSize、borderTopColor、borderLeftSize、borderLeftColor、borderRightSize、borderRightColor、borderBottomSize、borderBottomColor）
    $section = $PHPWord->createSection($sectionStyle); //建立一個頁面
*/
    $section = $PHPWord->createSection(); //建立一個頁面
    $styleFont_h1 = array('name' => 'Tahoma',  'size' => 24, 'bold' => true);
    $styleParagraph_h1 = array('align' => 'center', 'spaceAfter' => 100);
    $styleFont_h2 = array('name' => 'Tahoma',  'size' => 18, 'bold' => true);
    $styleParagraph_h2 = array('align' => 'center', 'spaceAfter' => 100);
    //
    $style_cell = array('align' => 'center', 'spaceBefore' => 0, 'spaceAfter' => 0);
    $styleFont_cell = array('name' => 'Tahoma', 'size' => 14);
    $styleFont_cell_red = array('name' => 'Tahoma', 'size' => 14, 'color' => 'FF0000');
    //有單雙週小字
    $styleFont_d_cell = array('name' => 'Tahoma', 'size' => 10);
    $styleFont_d_cell_red = array('name' => 'Tahoma', 'size' => 10, 'color' => 'FF0000');
    //
    $cellStyle = array('bgColor' => 'EEEEEE','valign' => 'center');
    //cell 字型

    $styleFont_cell_top = array('name' => 'Tahoma',  'size' => 14 , 'bold' => true);
    $style_cell_top = array('align' => 'center');

    $styleFont_cell_left = array('name' => 'Tahoma',  'size' => 10 , 'bold' => true);
    $style_cell_left = array('align' => 'center', 'spaceBefore' => 0, 'spaceAfter' => 0);

    $styleTable = array('borderColor' => '000000', 'borderSize' => 6, 'cellMargin' => 50);
    $styleFirstRow = array('bgColor' => 'EEEEEE'); //首行樣式
    $PHPWord->addTableStyle('myTable', $styleTable, $styleFirstRow); //建立表格樣式
    // 補齊表格最後一列下框線（修正舊版 PhpWord tblBorders 輸出順序導致 Word 略過 bottom 框線問題）
    $lastRowCellStyle = array('borderBottomSize' => 6, 'borderBottomColor' => '000000');
    $lastRowLeftCellStyle = array('bgColor' => 'EEEEEE', 'valign' => 'center', 'borderBottomSize' => 6, 'borderBottomColor' => '000000');

    $page = 0;
foreach ($timetable as $key => $table_data) {
    if ($page > 0) {
        $section->addPageBreak();
    }  //換頁 (第一次不換頁)
     ++$page;
    //標題處
    $section->addText($data['info']['year'].'學年度第'.$data['info']['semester'].'學期課表', $styleFont_h1, $styleParagraph_h1);

    //
    if ($mid == 'teacher') {
        $h2_title = ($teacher_list[$key]['name'] ?? '') . '-教師課表';
    }
    if ($mid == 'class_id') {
        $h2_title = ($class_list_c[$key] ?? $key) . ' 班級課表  (級任：' . ($class_teacher_list[$key] ?? '') . ')';
    }
    if ($mid == 'room') {
        $h2_title = $key . '-教室課表';
    }
    $section->addText($h2_title, $styleFont_h2, $styleParagraph_h2);

    $table = $section->addTable('myTable');//建立表格


    $table->addRow(1000); //新增一列
/*
    //$cellStyle =array('textDirection'=>PHPWord_Style_Cell::TEXT_DIR_BTLR, 'bgColor'=>'C0C0C0'); //儲存格樣式（設定項：valign、textDirection、bgColor、borderTopSize、borderTopColor、borderLeftSize、borderLeftColor、borderRightSize、borderRightColor、borderBottomSize、borderBottomColor）
    $table->addCell(2000, $cellStyle)->addText('節次', $styleFont_cell_top, $style_cell_top); //新增一格

    for ($i = 1; $i <= $DEF_SET['days']; ++$i) {
        $table->addCell(1000, $cellStyle)->addText($DEF_SET['week'][$i], $styleFont_cell_top, $style_cell_top);
    } //新增一格
*/
    //$cellStyle =array('textDirection'=>PHPWord_Style_Cell::TEXT_DIR_BTLR, 'bgColor'=>'C0C0C0'); //儲存格樣式（設定項：valign、textDirection、bgColor、borderTopSize、borderTopColor、borderLeftSize、borderLeftColor、borderRightSize、borderRightColor、borderBottomSize、borderBottomColor）
    $table->addCell(1000, $cellStyle)->addText('節', $styleFont_cell_top, $style_cell_top); //新增一格

    for ($i = 1; $i <= $DEF_SET['days']; ++$i) {
        $table->addCell(1600, $cellStyle)->addText($DEF_SET['week'][$i], $styleFont_cell_top, $style_cell_top);
    } //新增一格

    //課表內容
    for ($s = 1; $s <= $DEF_SET['sects']; ++$s) {
        $isLastRow = ($s === $DEF_SET['sects']) && !(($s == $DEF_SET['m_sects']) && $DEF_SET['noon_show']);
        $curLeftStyle = $isLastRow ? $lastRowLeftCellStyle : $cellStyle;
        $curCellStyle = $isLastRow ? $lastRowCellStyle : null;

        $table->addRow(); //新增一列
        $leftCell = $table->addCell(1000, $curLeftStyle);
        $leftCell->addText((string) ($DEF_SET['sects_cht_list'][$s] ?? ''), $styleFont_cell_left, $style_cell_left);
        $time_raw = trim((string) ($DEF_SET['time_list'][$s] ?? ''));
        if ($time_raw !== '') {
            $time_parts = preg_split('/[~-]/', $time_raw);
            if (is_array($time_parts) && count($time_parts) >= 2) {
                $leftCell->addText(trim($time_parts[0]) . '~', $styleFont_cell_left, $style_cell_left);
                $leftCell->addText(trim($time_parts[1]), $styleFont_cell_left, $style_cell_left);
            } else {
                $leftCell->addText($time_raw, $styleFont_cell_left, $style_cell_left);
            }
        }

        for ($i = 1; $i <= $DEF_SET['days']; ++$i) {
            $cell = $table->addCell(1600, $curCellStyle);
            $has_written = false;

            for ($w = 0; $w <= 2; ++$w) {
                $cell_item = $table_data[$i][$s][$w] ?? null;

                if (!empty($cell_item['class_id'])) {
                    $prefix = '';
                    if ($w == 1) {
                        $prefix = '(單)';
                    } elseif ($w == 2) {
                        $prefix = '(雙)';
                    }

                    $subj_txt = (string) ($subject[$cell_item['ss_id']] ?? '');
                    $tea_txt = (string) ($teacher_list[$cell_item['teacher']]['name'] ?? '');
                    $cls_txt = (string) ($class_list_c[$cell_item['class_id']] ?? $cell_item['class_id']);
                    $room_txt = trim((string) ($cell_item['room'] ?? ''));

                    // 班級課表，科任文字顯示紅色
                    if (($mid == 'class_id') && ($tea_txt !== ($class_teacher_list[$key] ?? ''))) {
                        $font = ($w > 0) ? $styleFont_d_cell_red : $styleFont_cell_red;
                    } else {
                        $font = ($w > 0) ? $styleFont_d_cell : $styleFont_cell;
                    }

                    $lines = [];
                    if ($mid == 'teacher') {
                        $lines = [$prefix . $cls_txt, $subj_txt, $room_txt];
                    } elseif ($mid == 'class_id') {
                        $lines = [$prefix . $subj_txt, $tea_txt, $room_txt];
                    } elseif ($mid == 'room') {
                        $lines = [$prefix . $cls_txt, $subj_txt, $tea_txt];
                    }

                    $lines = array_values(array_filter($lines, function ($line) {
                        return $line !== '';
                    }));

                    foreach ($lines as $line) {
                        $cell->addText($line, $font, $style_cell);
                        $has_written = true;
                    }
                }
            }

            if (!$has_written) {
                $cell->addText('', $styleFont_cell, $style_cell);
            }
        }
        if ( ($s == $DEF_SET['m_sects']) and  $DEF_SET['noon_show']  ) {
            //上午節數
            $noonCellStyle = ($s === $DEF_SET['sects']) ? $lastRowLeftCellStyle : $cellStyle;
            $table->addRow(500); //新增一列
            $table->addCell(1000, $noonCellStyle)->addText('午休', $styleFont_cell_top, $style_cell_top); //新增一格
            for ($i = 1; $i <= $DEF_SET['days']; ++$i) {
                $table->addCell(1600, $noonCellStyle)->addText('', $styleFont_cell_top, $style_cell_top); //新增一格
            }
        }
    }
}

    // 把前面所有不需要的輸出清掉
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    //header('Content-Type: application/vnd.ms-word');
    header('Content-Type:application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header('Content-Disposition: attachment;filename=功課表.docx');
    header('Cache-Control: max-age=0');
    $objWriter = IOFactory::createWriter($PHPWord, 'Word2007');

    $objWriter->save('php://output');
    exit;
