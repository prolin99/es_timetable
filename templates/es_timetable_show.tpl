<{$toolbar|default:''}>

<div class="container-fluid es-timetable-wrap">
    <h2 class="h4 mb-3">
        <{$data.n_y|default:''|escape:'html'}> 學年度第 <{$data.n_s|default:''|escape:'html'}> 學期教師與教室課表
    </h2>

    <div class="card bg-light mb-3">
        <div class="card-body py-2">
            <div class="row g-3 align-items-end">
                <{if $data.isteacher|default:false}>
                    <div class="col-12 col-md-6">
                        <form action="teacher_list.php" method="get" class="row g-2 align-items-center">
                            <div class="col-auto">
                                <label for="teacher_id" class="col-form-label fw-bold">查詢教師：</label>
                            </div>
                            <div class="col">
                                <div class="input-group">
                                    <{html_options name="teacher_id" id="teacher_id" options=$data.teacher_list selected=$data.teacher_sel|default:'' onchange="this.form.submit();" class="form-select"}>
                                    <button type="submit" class="btn btn-primary">查詢</button>
                                </div>
                            </div>
                        </form>
                    </div>
                <{/if}>

                <div class="col-12 col-md-6">
                    <form action="teacher_list.php" method="get" class="row g-2 align-items-center">
                        <div class="col-auto">
                            <label for="room_id" class="col-form-label fw-bold">查詢教室：</label>
                        </div>
                        <div class="col">
                            <div class="input-group">
                                <{html_options name="room_id" id="room_id" options=$data.room_list selected=$data.room_sel|default:'' onchange="this.form.submit();" class="form-select"}>
                                <button type="submit" class="btn btn-primary">查詢</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered table-hover es-timetable-table">
            <caption class="visually-hidden">
                <{$data.n_y|default:''|escape:'html'}> 學年度第 <{$data.n_s|default:''|escape:'html'}> 學期教師與教室功課表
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
                                    <{assign var="cell_tab" value=$tab[$smarty.section.di.index][$smarty.section.si.index]|default:[]}>
                                    <{foreach from=$cell_tab key=w item=cell_data}>
                                        <{if $cell_data.class_id|default:''}>
                                            <div class="mb-1">
                                                <{if $w == 1}>
                                                    <span class="badge es-tt-badge-odd me-1">單週</span>
                                                <{elseif $w == 2}>
                                                    <span class="badge es-tt-badge-even me-1">雙週</span>
                                                <{/if}>
                                                <a href="index.php?class_id=<{$cell_data.class_id|escape:'url'}>" class="fw-bold">
                                                    <{$data.class_list_c[$cell_data.class_id]|default:$cell_data.class_id|escape:'html'}>
                                                </a>
                                                <span><{$cell_data.subject_name|default:''|escape:'html'}></span><br>
                                                <{if $cell_data.other|default:''}>
                                                    <span class="small text-body-secondary">(同節：<{$cell_data.other|escape:'html'}>)</span><br>
                                                <{/if}>
                                                <{if $data.room_sel|default:0}>
                                                    <{if $data.isteacher|default:false}>
                                                        <a href="teacher_list.php?teacher_id=<{$cell_data.teacher|escape:'url'}>">
                                                            <{$cell_data.teacher_name|default:''|escape:'html'}>
                                                        </a>
                                                    <{else}>
                                                        <span><{$cell_data.teacher_name|default:''|escape:'html'}></span>
                                                    <{/if}>
                                                    <br>
                                                <{/if}>
                                                <{if $cell_data.room|default:''}>
                                                    <a href="teacher_list.php?room_id=<{$cell_data.room_id|escape:'url'}>">
                                                        <{$cell_data.room|escape:'html'}>
                                                    </a>
                                                <{/if}>
                                            </div>
                                        <{/if}>
                                    <{/foreach}>
                                </div>
                            </td>
                        <{/section}>
                    </tr>
                <{/section}>
            </tbody>
        </table>
    </div>
</div>
