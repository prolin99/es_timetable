<{$toolbar|default:''}>

<div class="container-fluid es-timetable-wrap">
    <h2 class="h4 mb-3">
        <{$data.n_y|default:''|escape:'html'}> 學年度第 <{$data.n_s|default:''|escape:'html'}> 學期班級課表
    </h2>

    <div class="card bg-light mb-3">
        <div class="card-body py-2">
            <div class="row g-3 align-items-center">
                <div class="col-auto">
                    <label for="class_id" class="col-form-label fw-bold">班級：</label>
                </div>
                <div class="col-12 col-sm-5 col-md-4">
                    <{html_options name="class_id" id="class_id" class="form-select" options=$data.class_list_c selected=$data.select_class_id|default:'' onchange="class_change();"}>
                </div>
                <div class="col-auto">
                    <span class="fw-bold">級任：</span>
                    <span id="class_teacher_name" aria-live="polite"></span>
                </div>
            </div>
        </div>
    </div>

    <div id="tt_status" class="visually-hidden" role="status" aria-live="polite"></div>
    <div id="tt_error" class="alert alert-danger d-none" role="alert"></div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover es-timetable-table">
            <caption class="visually-hidden">
                <{$data.n_y|default:''|escape:'html'}> 學年度第 <{$data.n_s|default:''|escape:'html'}> 學期班級功課表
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
                        <th scope="row">
                            <{$DEF_SET.sects_cht_list[$smarty.section.si.index]|default:''|escape:'html'}>
                            <{if $DEF_SET.time_list[$smarty.section.si.index]|default:''}>
                                <span class="es-tt-time"><{$DEF_SET.time_list[$smarty.section.si.index]|escape:'html'}></span>
                            <{/if}>
                        </th>
                        <{section name=di start=1 loop=$DEF_SET.days_sm step=1}>
                            <td style="width: 16%;">
                                <div class="es-tt-cell<{if $DEF_SET.es_tt_week_D|default:false}> es-tt-cell-weekd<{/if}>"
                                     data-ref="sect_<{$smarty.section.di.index}>_<{$smarty.section.si.index}>"
                                     id="sect_<{$smarty.section.di.index}>_<{$smarty.section.si.index}>">
                                </div>
                            </td>
                        <{/section}>
                    </tr>
                <{/section}>
            </tbody>
        </table>
    </div>
</div>

<script>
// 指定教師
var now_teacher_array = [];
var now_teacher_ref = '';
// 目前班級排課科目統計
var subject_name = [];
var subject_count = [];
// 目前教師已排的節數
var teacher_has_sect = 0;

var now_class_teacher = '';
var class_teacher_array = {};
<{foreach key=t_key item=teacher from=$data.class_teacher|default:[]}>
    <{if $t_key}>
        class_teacher_array[<{$t_key|intval}>] = '<{$teacher|escape:"javascript"}>';
    <{/if}>
<{/foreach}>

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

function class_name(class_id) {
    var class_name_array = {};
    <{foreach key=cid item=cname from=$data.class_list_c|default:[]}>
        class_name_array[<{$cid|intval}>] = '<{$cname|escape:"javascript"}>';
    <{/foreach}>
    return class_name_array[class_id] || '';
}

$(function () {
    class_change();
});

// 顯示出已排課表內容
function teacher_sect_show(do_mode, teacher_tab) {
    <{if $DEF_SET.sects_first_show|default:false}>
        var fSect = '<{$DEF_SET.sects_first|default:""|escape:"javascript"}>';
    <{else}>
        var fSect = '';
    <{/if}>

    var isUser = <{if $isUser|default:false}>true<{else}>false<{/if}>;

    for (var d = 1; d <= <{$DEF_SET.days|intval}>; d++) {
        for (var s = 1; s <= <{$DEF_SET.sects|intval}>; s++) {
            var sectt = 'sect_' + d + '_' + s;
            var cell_html = '';

            for (var w = 0; w <= 2; w++) {
                var item = teacher_tab && teacher_tab[d] && teacher_tab[d][s] ? teacher_tab[d][s][w] : null;
                var ss_id = item ? parseInt(item.ss_id, 10) : 0;

                <{if $DEF_SET.sects_first_show|default:false}>
                if (s === 1 && ss_id <= 0 && w === 0 && fSect !== '') {
                    cell_html += '<div class="mb-1"><span class="es-tt-subject-homeroom">' + esEscapeHtml(fSect) + '</span></div>';
                }
                <{/if}>

                if (ss_id > 0) {
                    var week_badge = '';
                    if (w === 1) {
                        week_badge = '<span class="badge es-tt-badge-odd me-1">單週</span>';
                    } else if (w === 2) {
                        week_badge = '<span class="badge es-tt-badge-even me-1">雙週</span>';
                    }

                    var subjName = esEscapeHtml(item.subject_name);
                    var teacherName = esEscapeHtml(item.teacher_name);
                    var teacherId = encodeURIComponent(item.teacher || '');
                    var roomName = esEscapeHtml(item.room);
                    var roomId = encodeURIComponent(item.room_id || '');
                    var isHomeroom = (now_class_teacher === item.teacher_name);
                    var subjClass = isHomeroom ? 'es-tt-subject-homeroom' : 'es-tt-subject-specialist';

                    cell_html += '<div class="mb-1">';
                    cell_html += week_badge + '<span class="' + subjClass + '">' + subjName + '</span><br>';

                    if (teacherName !== '') {
                        if (isUser && teacherId !== '') {
                            cell_html += '<a href="teacher_list.php?teacher_id=' + teacherId + '">' + teacherName + '</a>';
                        } else {
                            cell_html += '<span>' + teacherName + '</span>';
                        }
                    }

                    if (roomName !== '') {
                        cell_html += '<br><a href="teacher_list.php?room_id=' + roomId + '">' + roomName + '</a>';
                    }

                    cell_html += '</div>';
                }
            }

            $('#' + sectt).html(cell_html);
        }
    }

    var selectedText = $('#class_id option:selected').text();
    $('#tt_status').text('已載入 ' + selectedText + ' 課表');
}

// 換班級
function class_change() {
    var class_id = $('#class_id').val();
    if (class_teacher_array[class_id] !== undefined) {
        now_class_teacher = class_teacher_array[class_id];
    } else {
        now_class_teacher = '';
    }
    $('#class_teacher_name').text(now_class_teacher);
    ajax_get_table('class', class_id);
}

// 讀取課表內容(教師 / 班級)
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
        error: function (xhr, ajaxOptions, thrownError) {
            $('#tt_error').removeClass('d-none').text('課表載入失敗（狀態碼：' + xhr.status + '），請稍後再試。');
        }
    });
};
</script>
