<{$toolbar|default:''}>
<link rel="stylesheet" href="<{$xoops_url}>/modules/tadtools/jquery/themes/base/jquery-ui.css">
<script src="<{$xoops_url}>/modules/tadtools/jquery/ui/jquery-ui.js"></script>

<div class="container-fluid es-timetable-wrap">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h4 mb-0">
            <{$data.n_y|default:''|escape:'html'}> 學年度第 <{$data.n_s|default:''|escape:'html'}> 學期
            <{$data.class_list_c[$data.my_class_id]|default:''|escape:'html'}> 功課表
        </h2>
        <a class="btn btn-primary" href="export.php?class_id=<{$data.my_class_id|default:''|escape:'url'}>">
            <i class="fa fa-download" aria-hidden="true"></i> 下載課表
        </a>
    </div>

    <div id="tt_live_msg" class="visually-hidden" role="status" aria-live="polite"></div>
    <div id="tt_error" class="alert alert-danger d-none" role="alert"></div>

    <div class="row g-3">
        <div class="col-12 col-lg-2">
            <div class="card">
                <div class="card-header fw-bold">科目清單</div>
                <div class="card-body p-2">
                    <p class="small text-body-secondary mb-2">點選科目後，再點選右側節次排入。</p>
                    <div id="kmo_div" class="d-flex flex-wrap gap-2" role="group" aria-label="可排課科目清單">
                        <{foreach key=s_key item=subject from=$data.subject_name|default:[]}>
                            <button type="button"
                                    id="subj_<{$s_key|intval}>"
                                    class="btn btn-success btn-sm es-tt-chip subj subj-select-btn"
                                    data-ref="subj_<{$s_key|intval}>_<{$subject|escape:'html'}>"
                                    data_ref="subj_<{$s_key|intval}>_<{$subject|escape:'html'}>"
                                    aria-pressed="false"
                                    title="拖拉或點選 <{$subject|escape:'html'}>">
                                <{$subject|escape:'html'}>
                            </button>
                        <{/foreach}>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-10" id="table_div">
            <div class="alert alert-info py-2 mb-3" role="status" aria-live="polite">
                <strong>已排節數統計：</strong><span id="sub_count">載入中...</span>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered es-timetable-table">
                    <caption class="visually-hidden">
                        <{$data.n_y|default:''|escape:'html'}> 學年度第 <{$data.n_s|default:''|escape:'html'}> 學期級任排課表
                    </caption>
                    <thead class="table-light">
                        <tr>
                            <th scope="col">節次</th>
                            <{section name=di start=1 loop=$DEF_SET.days_sm step=1}>
                                <th scope="col"><{$DEF_SET.week[$smarty.section.di.index]|default:''|escape:'html'}></th>
                            <{/section}>
                        </tr>
                    </thead>
                    <tbody>
                        <{section name=si start=1 loop=$DEF_SET.sects_sm step=1}>
                            <tr>
                                <th scope="row"><{$DEF_SET.sects_cht_list[$smarty.section.si.index]|default:''|escape:'html'}></th>
                                <{section name=di start=1 loop=$DEF_SET.days_sm step=1}>
                                    <td>
                                        <{assign var="cell_showed" value=0}>
                                        <{assign var="cell_tab" value=$data.my_table[$smarty.section.di.index][$smarty.section.si.index]|default:[]}>
                                        <{foreach from=$cell_tab key=w item=cell_data}>
                                            <{if ($cell_data.self_lock|default:false) or (($cell_data.class_id|default:0) and ($cell_data.class_id != $data.my_class_id))}>
                                                <{assign var="cell_showed" value=1}>
                                                <div class="nobox"
                                                     data-ref="sect_<{$smarty.section.di.index}>_<{$smarty.section.si.index}>"
                                                     data_ref="sect_<{$smarty.section.di.index}>_<{$smarty.section.si.index}>"
                                                     id="sect_<{$smarty.section.di.index}>_<{$smarty.section.si.index}>"
                                                     title="課表鎖住，不可排入">
                                                    <span class="badge text-bg-secondary mb-1">已鎖定</span><br>
                                                    <{if $w == 1}><span class="badge es-tt-badge-odd me-1">單週</span><{/if}>
                                                    <{if $w == 2}><span class="badge es-tt-badge-even me-1">雙週</span><{/if}>
                                                    <{$data.class_list_c[$cell_data.class_id]|default:''|escape:'html'}>_<{$cell_data.subject_name|default:''|escape:'html'}>
                                                </div>
                                            <{/if}>
                                        <{/foreach}>
                                        <{if $cell_showed == 0}>
                                            <div class="groupbox"
                                                 tabindex="0"
                                                 role="button"
                                                 aria-label="<{$DEF_SET.week[$smarty.section.di.index]|default:''|escape:'html'}> <{$DEF_SET.sects_cht_list[$smarty.section.si.index]|default:''|escape:'html'}> 排課格"
                                                 data-ref="sect_<{$smarty.section.di.index}>_<{$smarty.section.si.index}>"
                                                 data_ref="sect_<{$smarty.section.di.index}>_<{$smarty.section.si.index}>"
                                                 id="sect_<{$smarty.section.di.index}>_<{$smarty.section.si.index}>">
                                            </div>
                                        <{/if}>
                                    </td>
                                <{/section}>
                            </tr>
                        <{/section}>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="alert alert-info mt-3" role="region" aria-label="排課操作說明">
        <span class="badge text-bg-info mb-2">說明</span>
        <ul class="mb-0">
            <li>先點選左方科目再點選節次，即可新增課程；科任課(教學組排課)無法更動。</li>
            <li>已排好的科目可拖拉到其他節次，或點選科目旁的刪除按鈕移除。</li>
            <li>級任無法排單雙週課表，只有管理員才可以排單雙週課表。</li>
        </ul>
    </div>
</div>

<script>
var zindex = 1000;
var selectedSubjectData = '';
var esCsrfToken = '<{$csrf_token|default:""|escape:"javascript"}>';

var now_teacher_array = [];
now_teacher_array[1] = <{$data.my_teacher_id|intval}>;
now_teacher_array[2] = '<{$data.my_name|default:""|escape:"javascript"}>';

var now_teacher_ref = 'tea_<{$data.my_teacher_id|intval}>_<{$data.my_name|default:""|escape:"javascript"}>';
var subject_name = [];
var subject_count = {};

var subject_list_array = {};
<{foreach key=s_key item=subject from=$data.subject_name|default:[]}>
    subject_list_array[<{$s_key|intval}>] = '<{$subject|escape:"javascript"}>';
<{/foreach}>

function esEscapeHtml(str) {
    return String(str == null ? '' : str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function announceLive(msg) {
    $('#tt_live_msg').text(msg);
}

function initDraggableSubjects() {
    $('.subj').draggable({
        revert: 'valid',
        start: function () {
            $(this).css('z-index', zindex++);
        }
    });
}

$(function () {
    initDraggableSubjects();

    $('.groupbox').droppable({
        drop: function (event, ui) {
            var sect = $(this).attr('data_ref');
            if (sect) {
                var user_data = ui.draggable.attr('data_ref');
                var old_sect = ui.draggable.attr('old_sect');
                sect_show(sect, user_data, now_teacher_array, old_sect);
            }
        }
    });

    // 鍵盤與點擊無障礙排課模式：選取科目
    $(document).on('click', '.subj-select-btn', function () {
        var dataRef = $(this).attr('data_ref');
        if (selectedSubjectData === dataRef) {
            selectedSubjectData = '';
            $(this).removeClass('is-selected').attr('aria-pressed', 'false');
            $('.groupbox').removeClass('es-tt-drop-ready');
            announceLive('已取消選取科目');
        } else {
            selectedSubjectData = dataRef;
            $('.subj-select-btn').removeClass('is-selected').attr('aria-pressed', 'false');
            $(this).addClass('is-selected').attr('aria-pressed', 'true');
            $('.groupbox').each(function () {
                if ($(this).attr('data_ref')) {
                    $(this).addClass('es-tt-drop-ready');
                }
            });
            announceLive('已選取科目：' + $(this).text().trim() + '，請選擇目標節次');
        }
    });

    // 鍵盤與點擊排入節次
    $(document).on('click keydown', '.groupbox', function (e) {
        if ($(e.target).closest('.btn-remove-subj').length) {
            return;
        }
        if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') {
            return;
        }
        if (selectedSubjectData) {
            var sect = $(this).attr('data_ref');
            if (sect) {
                e.preventDefault();
                sect_show(sect, selectedSubjectData, now_teacher_array, undefined);
            }
        }
    });

    class_change();
});

// 顯示出已排課表內容
function teacher_sect_show(do_mode, teacher_tab) {
    for (var d = 1; d <= <{$DEF_SET.days|intval}>; d++) {
        for (var s = 1; s <= <{$DEF_SET.sects|intval}>; s++) {
            var sectt = 'sect_' + d + '_' + s;
            $('#' + sectt).html('');

            var sect_str = '';
            var sect_str2 = '';

            for (var w = 0; w <= 2; w++) {
                var item = teacher_tab && teacher_tab[d] && teacher_tab[d][s] ? teacher_tab[d][s][w] : null;
                if (item && parseInt(item.ss_id, 10) > 0) {
                    var subjName = esEscapeHtml(item.subject_name);
                    var teacherName = esEscapeHtml(item.teacher_name);
                    var roomName = esEscapeHtml(item.room);
                    var ssId = parseInt(item.ss_id, 10);

                    if (parseInt(item.teacher, 10) === <{$data.my_teacher_id|intval}>) {
                        if (w === 0) {
                            if (item.self_lock) {
                                sect_str += '<div class="mb-1"><span class="badge text-bg-success">' + subjName + '</span></div>';
                            } else {
                                sect_str += '<div class="mb-1"><span id="subj_' + ssId + '_' + sectt + '" data_ref="subj_' + ssId + '_' + subjName + '" class="badge text-bg-success es-tt-chip subj" old_sect="' + sectt + '">' +
                                    subjName +
                                    '<button type="button" class="es-tt-remove-btn btn-remove-subj" data_ref="' + sectt + '" data_ref_sub="' + ssId + '" aria-label="刪除 ' + subjName + '" title="刪除">' +
                                    '<i class="fa fa-times" aria-hidden="true"></i></button></span></div>';
                            }
                        } else if (w === 1) {
                            sect_str += '<div class="mb-1"><span class="badge es-tt-badge-odd" title="單雙週級任不可自行修改">單週-' + subjName + '</span></div>';
                        } else if (w === 2) {
                            sect_str += '<div class="mb-1"><span class="badge es-tt-badge-even" title="單雙週級任不可自行修改">雙週-' + subjName + '</span></div>';
                        }
                        $('#' + sectt).html(sect_str);
                        if (w > 0) {
                            $('#' + sectt).attr('data_ref', '').removeAttr('tabindex').removeAttr('role');
                        }
                    } else {
                        var weekPrefix = (w === 1) ? '單週-' : ((w === 2) ? '雙週-' : '');
                        var badgeCls = (w === 0) ? 'text-bg-secondary' : ((w === 1) ? 'es-tt-badge-odd' : 'es-tt-badge-even');
                        sect_str2 += '<div class="mb-1">' +
                            '<span class="badge ' + badgeCls + '" title="科任不可自行修改">' + weekPrefix + subjName + '</span><br>' +
                            '<span class="badge text-bg-info text-dark mt-1">' + teacherName + '</span>' +
                            (roomName ? '<br><span class="badge text-bg-secondary mt-1">' + roomName + '</span>' : '') +
                            '</div>';
                        $('#' + sectt).html(sect_str2);
                        $('#' + sectt).attr('data_ref', '').removeAttr('tabindex').removeAttr('role');
                    }

                    subject_count[ssId] = (subject_count[ssId] || 0) + (w > 0 ? 0.5 : 1);
                }
            }
        }
    }

    initDraggableSubjects();
    show_subject_count();
}

function class_change() {
    subject_count = {};
    var class_id = <{$data.my_class_id|intval}>;
    ajax_get_table('class', class_id);
}

function show_subject_count() {
    var parts = [];
    Object.keys(subject_count).forEach(function (key) {
        if (subject_count[key] > 0 && subject_list_array[key]) {
            parts.push(subject_list_array[key] + '：' + subject_count[key] + ' 節');
        }
    });
    $('#sub_count').text(parts.length ? parts.join('、') : '尚無已排課程');
}

var ajax_get_table = function (do_mode, tid) {
    $('#tt_error').addClass('d-none').text('');
    $.ajax({
        url: 'ajax_get_timetable.php',
        type: 'GET',
        dataType: 'json',
        data: {
            year: <{$data.n_y|intval}>,
            semester: <{$data.n_s|intval}>,
            id: tid,
            do: do_mode
        },
        success: function (data) {
            var json_obj;
            try {
                json_obj = (typeof data === 'string') ? JSON.parse(data.trim()) : data;
            } catch (e) {
                $('#tt_error').removeClass('d-none').text('課表資料格式錯誤，無法解析。');
                return;
            }
            if (!json_obj || json_obj.error) {
                $('#tt_error').removeClass('d-none').text((json_obj && json_obj.error) ? json_obj.error : '課表載入失敗。');
                return;
            }
            teacher_sect_show(do_mode, json_obj);
        },
        error: function (xhr) {
            $('#tt_error').removeClass('d-none').text('課表載入失敗（狀態碼：' + xhr.status + '）');
        }
    });
};

// 排課，放入科目
function sect_show(sect, subject_data, now_teacher, old_sect) {
    var splits = subject_data.split('_');
    if (splits[0] === 'subj') {
        var room = $('#room').val() || '';
        var ssId = parseInt(splits[1], 10);
        var subjName = esEscapeHtml(splits[2]);

        if (old_sect === undefined) {
            subject_count[ssId] = (subject_count[ssId] || 0) + 1;
            show_subject_count();
        }

        $('#' + sect).html(
            '<div class="mb-1"><span id="subj_' + ssId + '_' + sect + '" data_ref="' + esEscapeHtml(subject_data) +
            '" class="badge text-bg-success es-tt-chip subj" old_sect="' + sect + '">' + subjName +
            '<button type="button" class="es-tt-remove-btn btn-remove-subj" data_ref="' + sect + '" data_ref_sub="' + ssId +
            '" aria-label="刪除 ' + subjName + '" title="刪除"><i class="fa fa-times" aria-hidden="true"></i></button></span></div>'
        );

        initDraggableSubjects();
        if (old_sect !== undefined) {
            $('#' + old_sect).html('');
            ajax_time_table('del', old_sect, '', now_teacher_ref, '').done(function (res) {
                if (res && !res.error) {
                    ajax_time_table('add', sect, subject_data, now_teacher_ref, room);
                }
            });
        } else {
            ajax_time_table('add', sect, subject_data, now_teacher_ref, room);
        }
        announceLive('已排入科目：' + splits[2]);
    }
}

// 消除科目
$(document).on('click', '.btn-remove-subj', function (e) {
    e.stopPropagation();
    var mark_id = $(this).attr('data_ref');
    var ss_id = parseInt($(this).attr('data_ref_sub'), 10);
    $('#' + mark_id).html('');
    subject_count[ss_id] = Math.max(0, (subject_count[ss_id] || 0) - 1);
    show_subject_count();
    ajax_time_table('del', mark_id, '', now_teacher_ref, '');
    announceLive('已刪除該節科目');
});

var ajax_time_table = function (do_mode, sect_num, subject_data, user, room_place) {
    var class_id = <{$data.my_class_id|intval}>;
    $('#tt_error').addClass('d-none').text('');
    return $.ajax({
        url: 'ajax_set_timetable.php',
        type: 'POST',
        dataType: 'json',
        headers: {
            'X-CSRF-Token': esCsrfToken
        },
        data: {
            year: <{$data.n_y|intval}>,
            semester: <{$data.n_s|intval}>,
            class_id: class_id,
            sect: sect_num,
            subject: subject_data,
            teacher: user,
            room: room_place,
            do: do_mode,
            csrf_token: esCsrfToken
        },
        success: function (res) {
            if (!res || res.error) {
                $('#tt_error').removeClass('d-none').text((res && res.error) ? res.error : '課表儲存失敗');
                class_change();
            }
        },
        error: function (xhr) {
            var msg = '課表儲存失敗（狀態碼：' + xhr.status + '）';
            if (xhr.responseJSON && xhr.responseJSON.error) {
                msg = xhr.responseJSON.error;
            }
            $('#tt_error').removeClass('d-none').text(msg);
            class_change();
        }
    });
};
</script>
