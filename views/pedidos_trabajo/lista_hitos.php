<style>
.srow {
    background-color: #82E0AA
}
</style>
<table id="tbl-hitos" class="table table-hover t-btn">
    <thead>
        <th><button onclick="nuevoHito()" class="btn btn-sm btn-block btn-flat"><i class="fa fa-plus mr-2"></i>Nuevo Hito</button></th>
    </thead>
    <tbody>
        <?php
            foreach ($hitos as $key => $o) {
                echo "<tr>";
                echo '<td><div class="btn-group">
                        <button onclick="reload(\'#tareas_planificadas\','.$o->hito_id.');" type="button" class="btn code" style="max-width: 100%;"><small style="display:block;text-align:left">'.(!empty($o->nro) ? 'Hito '.$o->nro.' · ' : '').$o->numero.'</small><span style="display:block;text-align:left;word-break:normal;overflow-wrap:anywhere">'.htmlspecialchars(mb_strlen($o->descripcion, 'UTF-8') > 70 ? mb_substr($o->descripcion, 0, 67, 'UTF-8').'...' : (string) $o->descripcion, ENT_QUOTES, 'UTF-8').'</span></button>
                        <button type="button" class="btn dropdown-toggle" data-toggle="dropdown">
                            <span class=""><i class="fa fa-ellipsis-v"></i></span>
                            <span class="sr-only">Toggle Dropdown</span>
                        </button>
                        <ul class="dropdown-menu" role="menu">
                            <li><a onclick="selectHito('.$o->hito_id.',\''.$o->numero.'\');$(\'#mdl-hito\').modal(\'show\')" href="#">Ver Detalle</a></li>
                          
                        </ul>
                        </div></td>';
                echo "</tr>";
            }
        ?>
    </tbody>
</table>

<script>
var s_hito_row = false;
var s_hito =  false;
$('#tbl-hitos tbody').find('tr').click(function(){
    $(s_hito_row).removeClass('srow');
    s_hito_row = this;
    $(this).addClass('srow');
});

function selectHito(id, codigo) {

    s_hito = id;
    $('#tab-hito').click();
    reload('#tareas_planificadas', id);
    reload('#pnl-pema', id);
    reload('#pnl-nuevo-pema', id);
    reload('#pnl-hito', id);
}

function nuevoHito()
{
    s_hito = false;
    reload('#pnl-hito');
    $('#tab-hito').click();
    $('#mdl-hito').modal('show');
    $('#pnl-pema').empty();
}
</script>