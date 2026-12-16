<?php

use Google\Service\Blogger\Post;

 defined('BASEPATH') or exit('No direct script access allowed');
/**
	* Laza Pedido de Trabajo con informacion variable segun proceso BPM
	*
	* @autor Kevin Marchan
	*/
class Pedidotrabajo extends CI_Controller
{

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Pedidotrabajos');
    }

    public function index()
    {
       
        $data['unidad_medida_tiempo'] = $this->Pedidotrabajos->seleccionarUnidadMedidaTiempo()['data'];

        $data['clientes'] = $this->Pedidotrabajos->getClientes(empresa())['data'];

        //$data['pedidos'] = $this->Pedidotrabajos->obtener(empresa())['data'];
   
        $url_info= $_SERVER["REQUEST_URI"];

        $components = parse_url($url_info);

        parse_str($components['query'], $results);
    
        $proccessname = isset($results['proccessname']) ? $results['proccessname'] : '';

        // El menú "Pedidos Trabajo" es uno solo para todas las empresas y apunta a un proceso fijo
        // (hoy YUDI-NEUMATICOS). Si la empresa no tiene ese proceso configurado en pro.procesos, se usa
        // el proceso estándar de pedidos (decisión PM 2026-11-13). Las empresas que sí lo tienen
        // (Yudica, SEIN, ...) siguen igual.
        if ($proccessname == '' || !$this->procesoDeLaEmpresa($proccessname)) {
            log_message('DEBUG', "#TRAZA | #BPM | Pedidotrabajo | index() >> la empresa " . empresa() . " no tiene el proceso '$proccessname': usa " . PRO_STD);
            $proccessname = PRO_STD;
        }

        $this->session->set_userdata('proccessname', $proccessname);

      //  $this->load->view('pedido_trabajo', $data);
      $this->load->view('listar_pedidos_trabajo', $data);
    }


    /**
     * Indica si la empresa de la sesión tiene configurado el proceso (pro.procesos, no eliminado).
     * @param string $proccessname
     * @return boolean
     */
    private function procesoDeLaEmpresa($proccessname)
    {
        $rsp = $this->Pedidotrabajos->procesos($proccessname);
        return isset($rsp->proceso) && !empty($rsp->proceso->nombre);
    }

    //carga la vista de pedido trabajo
    //
    public function view_pedido()
    {
       
        $data['unidad_medida_tiempo'] = $this->Pedidotrabajos->seleccionarUnidadMedidaTiempo()['data'];
        $data['clientes'] = $this->Pedidotrabajos->getClientes(empresa())['data'];
        //$data['tipo_trabajo'] = $this->Pedidotrabajos->obtenerTabla('tipos_pedidos_trabajo')['data'];
        $data['tipo_trabajo'] = $this->Pedidotrabajos->obtenerTablaEmpr_id('tipos_pedidos_trabajo')['data'];
        
        $url_info= $_SERVER["REQUEST_URI"];

        $components = parse_url($url_info);

        parse_str($components['query'], $results);
    
        $this->load->view('pedido_trabajo', $data);
     
    }



/**
	* Trae comentarios segun Case_id
	*@param case_id (metodo GET)
    *@return view componete comentarios
	*/
public function cargar_detalle_comentario(){

$case_id = $_GET['case_id'];    

$data_aux = ['case_id' => $case_id, 'comentarios' => $this->bpm->ObtenerComentarios($case_id)];

$data['comentarios'] = $this->load->view(BPM.'tareas/componentes/comentarios', $data_aux, true);

echo $data['comentarios'];
}


/**
	* Trae trazabilidad de un pedido segun case_id
	*@param case_id ,processId. (metodo GET)
    *@return array componete BPM trazabilidad
	*/
//HARCODECHUKA processId
public function cargar_detalle_linetiempo(){
    $url_info= $_SERVER["REQUEST_URI"];
    $components = parse_url($url_info);
    parse_str($components['query'], $results);
     if (isset($results['proccessname'])) {
        $proccessname =$results['proccessname'];
    } else {
        $proccessname = $this->session->userdata('proccessname');
    }
    if (isset($_GET['case_id'])) {
        $case_id = $_GET['case_id'];        
    }else {
        $case_id = $this->input->get('case_id');
        // $processId = $this->input->get('proccessname');
    }
    if ($proccessname !=''){
        //Id del proceso desde la tabla pro.procesos
        $processId = $this->Pedidotrabajos->procesos($proccessname)->proceso->nombre_bpm;
        //LINEA DE TIEMPO
        $data['timeline'] =$this->bpm->ObtenerLineaTiempo($processId, $case_id);
        echo timeline($data['timeline']);
     }else {
         $processId = $_GET['proccessname'];
         $processId = BPM_PROCESS_ID_PROCESO_PRODUCTIVO;
        //LINEA DE TIEMPO
         $data['timeline'] =$this->bpm->ObtenerLineaTiempo($processId, $case_id);
         echo timeline($data['timeline']);
    }
    //$processId = 6450700179097987411;//BPM_PROCESS_ID_PEDIDOS_NORMALES;
    //$data['timeline'] =$this->bpm->ObtenerLineaTiempo($processId, $case_id);
    //echo timeline($data['timeline']);
}
/**
	* Trae el estado actual de la tarea de un pedido segun case_id
	*@param case_id ,processId. (metodo GET)
    *@return array componete BPM timelineInfoActual
*/
//HARCODECHUKA processId
public function cargar_detalle_info_actual(){
    $proccessname = $this->session->userdata('proccessname');
    $processId = $this->Pedidotrabajos->procesos($proccessname)->proceso->nombre_bpm;
    $case_id = $_GET['case_id'];                  
    //LINEA DE TIEMPO
    $data['timeline'] =$this->bpm->ObtenerLineaTiempo($processId, $case_id);
    echo timelineInfoActual($data['timeline']);
}

/**
	* Trae formularios asociados al pedido de trabajo segun petr_id
	*@param case_id ,petr_id, processId. (metodo GET)
    *@return array forularios
	*/
//HARCODECHUKA processId
public function cargar_detalle_formulario(){
    $url_info= $_SERVER["REQUEST_URI"];
    $petr_id = $_GET['petr_id'];
    $proccessname = $this->session->userdata('proccessname');
    $processId = $this->Pedidotrabajos->procesos($proccessname)->proceso->nombre_bpm;
    $data['formularios'] = $this->Pedidotrabajos->getFormularios($petr_id)['data'];
    $this->load->view(BPM.'pedidos_trabajo/tbl_formularios_pedido', $data);
}

/**
	* Trae formularios asociados al pedido de trabajo segun petr_id
	*@param case_id ,petr_id, processId. (metodo GET)
    *@return array forularios
*/
public function cargar_detalle_formularioJson(){
    log_message('DEBUG', '#TRAZA | #TRAZ-COMP-BPM | Pedidotrabajo | cargar_detalle_formularioJson()');
    $this->load->model(FRM . 'Forms');
    $case_id = $_GET['case_id'];        
    $petr_id = $_GET['petr_id'];
    $data = $this->Pedidotrabajos->getFormularios($petr_id)['data'];
    $prueba = $data[0]->forms->form;
   
    foreach ($prueba as $value) {
        switch ($value->nom_form) {
            case 'Rechazo de Tarea':
                $info_id = $value->info_id;
                $res = $this->Forms->obtener($info_id);
                $motivo['motivo_rechazo'] = $res->items[0]->valor;
                break;
            default:
                break;
        }
    }
    echo json_encode($motivo);
}
/**
	* Instancia un formulario asociado
	*@param info_id (metodo GET)
    *@return array forulario
*/
public function cargar_formulario_asociado(){
    $info_id = $_GET['info_id'];   
    $formulario = getForm($info_id);
    echo $formulario;
}

    /**
		*Guarda Pedido de Trabajo.
		* @param array
		* @return si guarda pedido retorna mensaje de guardado, sino guarda elimina pedido
	**/
    public function guardarPedidoTrabajo()
    {
       $proccessname = $this->session->userdata('proccessname');

       $empr_id = empresa();
       $user_app = userNick();

       //Si el proceso viene vacio usamos proceso estandar
       $proceso = $this->Pedidotrabajos->procesos($proccessname)->proceso;

        if(isset($proceso->nombre_bpm)){
            $esin_id = $proceso->esin_id;
            $lanzar_bpm = $proceso->lanzar_bpm;
        }else{
            $proccessname = PRO_STD;
            $proceso = $this->Pedidotrabajos->procesos($proccessname)->proceso;
            $esin_id = $proceso->esin_id;
            $lanzar_bpm = $proceso->lanzar_bpm;
        }

        $data['_post_pedidotrabajo'] = array(

            'cod_proyecto' => $this->input->post('cod_proyecto'),
            'descripcion' => $this->input->post('descripcion'),
            'estado' => $esin_id,
            'objetivo' => $this->input->post('objetivo'),
            'fec_inicio' => $this->input->post('fec_inicio'),
            'fec_entrega' => $this->input->post('fec_entrega'),
            'usuario_app' => $user_app,
            'umti_id' => $this->input->post('unidad_medida_tiempo'),
            'info_id' => $this->input->post('info_id'),
            'proc_id' =>  $proccessname,
            'empr_id' => $empr_id,
            'clie_id' => $this->input->post('clie_id'),
            'tipt_id' => $this->input->post('tipt_id'), 

        );

        $rsp = $this->Pedidotrabajos->guardarPedidoTrabajo($data);

        $status = ($rsp['status']);

        $dato  = json_decode($rsp['data']);

        $petr_id  = $dato->respuesta->petr_id;


        if ($status == true) {

            $respuesta = json_encode($rsp);

            echo $respuesta;

            if ($lanzar_bpm == "true") {
                $this->BonitaProccess($petr_id);

                return $rsp;

            } else {
                log_message('DEBUG', '#TRAZA | #BPM >> BonitaProccess  >> lanzar_bpm viene false');
            }

        } elseif ($status == false) {

            log_message('ERROR', '#TRAZA | #BPM |Pedido Trabajo | guardarPedidoTrabajo  >> ERROR al guardar pedido de trabajo Status false');

            // La pantalla espera JSON: sin esto el usuario no recibe ningún aviso (p.ej. código repetido)
            echo json_encode(array('status' => false, 'msj' => 'No se guardó el pedido de trabajo', 'data' => null));

            // Si el alta falló no hay pedido que borrar; y si lo hay, su respuesta no se mezcla con la de arriba
            if (!empty($petr_id)) {
                ob_start();
                $this->eliminarPedidoTrabajo($petr_id);
                ob_end_clean();
            }

            return $rsp;

        } else {

            log_message('DEBUG', '#TRAZA | #BPM |Pedido Trabajo | guardarPedidoTrabajo  >> ERROR TREMENDO');

            $this->eliminarPedidoTrabajo($petr_id);

            return $rsp;


        }

    }

     /**
		*Lanza proceso en BPM (en Pedido Trabajos).
		* @param  petr_id
		* @return 
		**/

    public function BonitaProccess($petr_id)
    {
      
        $data = array(
            'p_petrId' => $petr_id);

        $rsp = $this->Pedidotrabajos->guardarBonitaProccess($data);
        $case_id = json_decode($rsp['data']['caseId']);

        if (!$rsp['status']) {

            log_message('ERROR', '#TRAZA | #BPM |Pedido Trabajo |  BonitaProccess  >> ERROR AL GUARDAR POCESO EN BONITA');

            $this->eliminarPedidoTrabajo($petr_id);

            return;

        } else {
            log_message('DEBUG', '#TRAZA | #BPM |Pedido Trabajo | BonitaProccess  >> TODO OK - se lanzo proceso correctamente');
           #echo json_encode($data);
            $this->ActualizarCaseId($case_id, $petr_id);

        }

    }

    /**
		*Actualiza Case_id (en Pedido Trabajos).
		* @param array (case_id , petr_id)
		* @return 
		**/

    public function ActualizarCaseId($case_id, $petr_id)
    {

				$str_case_id = (string) $case_id;

        $data['_put_pedidotrabajo'] = array(

            "case_id" => $str_case_id,
            "petr_id" => $petr_id,

        );

        $rsp = $this->Pedidotrabajos->ActualizarCaseId($data);

        if (!$rsp) {

            log_message('ERROR', '#TRAZA | #BPM |Pedido Trabajo | ActualizarCaseId  >> ERROR AL ACTUALIZAR CASO DE PEDIDO');

           // $this->eliminarPedidoTrabajo($petr_id);

            return $rsp;

        } else {
            log_message('DEBUG', '#TRAZA | #BPM |Pedido Trabajo | ActualizarCaseId  >> TODO OK - se actualizo CaseId del pedido');
            #echo json_encode($data);
            //     $this->BonitaProccess($petr_id);

        }

    }

    	/**
		* Elimina Pedidos Trabajo
		* @param array $petr_id $processId,$case_id (metodo GET)
		* @return 
		*/
//HARCODECHUKA processId

    public function eliminarPedidoTrabajo()
    {
        $processId = BPM_PROCESS_ID_REPARACION_NEUMATICOS;

        if($_GET)
		{
			$case_id = $_GET["case_id"];

            $petr_id = $_GET["petr_id"];
			
		} else{
            $case_id =  $this->input->post('case_id');

            $petr_id =  $this->input->post('petr_id');
        }

        // Un pedido con tareas ya asignadas no se borra: queda como trazabilidad (decisión PM 2026-11-12, bpm #9).
        // Las llamadas internas (deshacer un alta que falló) pasan el petr_id como argumento y no se frenan.
        if (func_num_args() == 0 && $this->Pedidotrabajos->tieneTareasAsignadas($petr_id)) {
            log_message('DEBUG', "#TRAZA | #BPM | Pedido Trabajo | eliminarPedidoTrabajo() >> petr_id $petr_id tiene tareas asignadas, no se elimina");
            echo json_encode(array('status' => false, 'bloqueado' => true, 'msj' => 'El pedido tiene tareas asignadas y no se puede eliminar: queda registrado para trazabilidad.'));
            return;
        }

        $data['_delete_pedidotrabajo'] = array(
            'petr_id' => $petr_id,
            'empr_id' => empresa(),
        );

        $rsp = $this->Pedidotrabajos->eliminarPedidoTrabajo($data);

        if (!$rsp) {

            log_message('ERROR', '#TRAZA | #BPM |Pedido Trabajo |  Eliminar pedido de trabajo >> Error al Eliminar Pedido de Trabajo');

           // $this->eliminarPedidoTrabajo($petr_id);

           // return $rsp;
           echo json_encode($rsp);

        } else {
            log_message('DEBUG', '#TRAZA | #BPM |Pedido Trabajo |  Eliminar pedido de trabajo   >> Se Elimino pedido de Trabajo Correctamente');
            

           //si no falla elimina el caso asociado al pedido de trabajo llamando a la API

           $rsp = $this->bpm->eliminarCaso($processId, $case_id);

           if (!$rsp) {

            log_message('ERROR', '#TRAZA | #BPM |Pedido Trabajo | Eliminar Caso  >> Error al Eliminar Case_id');

            //return $rsp;
            echo json_encode($rsp);

        } else {
            log_message('DEBUG', '#TRAZA | #BPM |Pedido Trabajo | Eliminar Caso >> Se Elimino Caso y Pedido de trabajo Correctamente');

            echo json_encode($rsp);
        
        }

    }
}


		/**
		* Levanta pantalla Planificacion de Pedido de Trabajo
		* @param 
		* @return
		*/
    public function dash()
    {
      $this->load->view('pedidos_trabajo/dash', $data);
    }
		/**
		* Agrega componente Pedidos Trabajo(en Planificacion Trabajos)
		* @param
		* @return 
		*/
    public function pedidosTrabajos($emprId)
    {

        $data['ots'] = $this->Pedidotrabajos->obtener($emprId)['data'];
        $this->load->view('pedidos_trabajo/lista_pedidos', $data);
    }
		/**
		* Agrega componente Hitos(en Planificacion Trabajos) si envia datos.
		* sino es asi,trae el listado de hitos guardados para ese pedido ese trabajo
		* @param
		* @return view listado de hitos de un pedido de trabajo
		*/
    public function hitos($petrId)
    {
        $post = $this->input->post();
        if($post)
        {
            $rsp = $this->Pedidotrabajos->guardarHito($petrId, $post);
            echo json_encode($rsp);
        }else{
						$data['hitos'] = $this->Pedidotrabajos->obtenerHitosXPedido($petrId)['data'];
					// AGREGADO DE MERGE DE CHECHO
						$data['info_id']="0".$this->Pedidotrabajos->obtenerInfoId($petrId)['data'];
						$data['petr_id'] = "0".$petrId;
					// FIN AGREGADO DE MERGE DE CHECHO
            $this->load->view('pedidos_trabajo/lista_hitos', $data);
        }
    }

    /**
     * Metas del pedido y de sus hitos sobre los KPI de la empresa (TAR-METAS).
     * Las carga quien planifica el pedido (decisión PM 2026-11-12). La empresa sale de la sesión;
     * que el pedido y el hito sean de la empresa lo valida kpi.objetivo_guardar().
     * GET Pedidotrabajo/metas/{petr_id} -> vista con la lista y el formulario
     */
    public function metas($petrId = null)
    {
        if (!ctype_digit((string) $petrId)) {
            echo '';
            return;
        }
        $this->load->model('Objetivos_model');
        $data['petr_id'] = $petrId;
        $data['metas'] = $this->Objetivos_model->dePedido($petrId, array($this, '_valorKpiMan'));
        $data['kpis'] = array_values($this->Objetivos_model->kpisDisponibles());
        $hitos = $this->Pedidotrabajos->obtenerHitosXPedido($petrId);
        $data['hitos'] = ($hitos['status'] && is_array($hitos['data'])) ? $hitos['data'] : array();
        $this->load->view('pedidos_trabajo/metas_pedido', $data);
    }

    /**
     * POST Pedidotrabajo/guardarMeta/{petr_id} — kpi, operador, meta, hasta[, hito_id, responsable]
     * Responde JSON {ok, objetivo_id | error}
     */
    public function guardarMeta($petrId = null)
    {
        $this->load->model('Objetivos_model');
        $kpis = $this->Objetivos_model->kpisDisponibles();
        $kpi = (string) $this->input->post('kpi');
        $operador = (string) $this->input->post('operador');
        $meta = str_replace(',', '.', trim((string) $this->input->post('meta')));
        $hasta = (string) $this->input->post('hasta');
        $hito = (string) $this->input->post('hito_id');
        $responsable = trim((string) $this->input->post('responsable'));

        $error = '';
        if (strtoupper($this->input->method()) !== 'POST' || !ctype_digit((string) $petrId)) {
            $error = 'Pedido inválido.';
        } elseif (!isset($kpis[$kpi])) {
            $error = 'Elegí un indicador de la lista.';
        } elseif ($operador !== '>=' && $operador !== '<=') {
            $error = 'Elegí si el indicador tiene que subir o bajar hasta la meta.';
        } elseif (!is_numeric($meta)) {
            $error = 'La meta tiene que ser un número.';
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $hasta) || $hasta < date('Y-m-d')) {
            $error = 'La fecha límite tiene que ser hoy o más adelante.';
        } elseif ($hito !== '' && !ctype_digit($hito)) {
            $error = 'Hito inválido.';
        } elseif (strlen($responsable) > 255) {
            $error = 'El responsable es demasiado largo.';
        }
        if ($error !== '') {
            echo json_encode(array('ok' => false, 'error' => $error));
            return;
        }

        // Línea base: el valor de hoy. Los KPIs de tools la toma la base del motor de KPIs;
        // los de Mantenimiento se leen de AssetPlanner y se mandan.
        $base = null;
        if ($kpis[$kpi]['fuente'] === 'man') {
            $base = $this->_valorKpiMan($kpi);
        }
        log_message('DEBUG', "#TRAZA | #BPM | Pedidotrabajo | guardarMeta() >> petr_id $petrId hito '$hito' $kpi $operador $meta hasta $hasta base " . var_export($base, true));
        $r = $this->Objetivos_model->guardar(array(
            'kpi'           => $kpi,
            'fuente'        => $kpis[$kpi]['fuente'],
            'operador'      => $operador,
            'meta'          => $meta,
            'hasta'         => $hasta,
            'responsable'   => $responsable,
            'propuesto_por' => 'usuario',
            'petr_id'       => $petrId,
            'hito_id'       => $hito,
            'linea_base'    => $base,
        ));
        echo json_encode($r);
    }

    /**
     * POST Pedidotrabajo/cancelarMeta/{petr_id}/{objetivo_id} — solo metas de ese pedido
     * (las metas generales de la empresa las maneja el administrador desde el Tablero).
     */
    public function cancelarMeta($petrId = null, $objetivoId = null)
    {
        if (strtoupper($this->input->method()) !== 'POST' || !ctype_digit((string) $petrId) || !ctype_digit((string) $objetivoId)) {
            echo json_encode(array('ok' => false, 'error' => 'Pedido inválido.'));
            return;
        }
        $this->load->model('Objetivos_model');
        $esDelPedido = false;
        foreach ($this->Objetivos_model->dePedido($petrId) as $m) {
            if ($m['objetivo_id'] === (string) $objetivoId) {
                $esDelPedido = true;
                break;
            }
        }
        if (!$esDelPedido) {
            echo json_encode(array('ok' => false, 'error' => 'La meta no es de este pedido.'));
            return;
        }
        $n = $this->Objetivos_model->cancelar($objetivoId);
        echo json_encode(array('ok' => $n > 0, 'error' => $n > 0 ? '' : 'No se pudo cancelar la meta.'));
    }

    /** Valor actual de un KPI de Mantenimiento (AssetPlanner) o null si la empresa no tiene datos. */
    public function _valorKpiMan($kpi)
    {
        $this->load->model('Objetivos_model');
        $kpis = $this->Objetivos_model->kpisDisponibles();
        if (!isset($kpis[$kpi]) || $kpis[$kpi]['fuente'] !== 'man') {
            return null;
        }
        $this->load->model('Dashs');
        $r = $this->Dashs->obtenerKpiMan($kpis[$kpi]['kpi_nombre']);
        return (isset($r['valor']) && $r['valor'] !== null && $r['valor'] !== '') ? (float) $r['valor'] : null;
    }

    public function hito($hitoId = false)
    {  
        if($hitoId){
            $data['hito'] = $this->Pedidotrabajos->obtenerHito($hitoId)['data'][0];
            $this->load->view('pedidos_trabajo/detalle_hito', $data);
        }else{
            $this->load->view('pedidos_trabajo/form_hito');
        }
    }

    /**
        * Busca en el case especificado, que el proceso se encuentre parado actualmente sobre la tarea enviada y la cierra
        *@param array $post con estado, case_id, proc_id y petr_id
        *@return array respuesta según servicio
    */
    public function finalizarTrabajo(){
        log_message('DEBUG','#TRAZA | TRAZ-COMP-BPM | Pedidotrabajo | finalizarTrabajo()');
        $post  = $this->input->post();
        $proceso = $this->Pedidotrabajos->procesos($post['proc_id'])->proceso;
        // Un pedido del proceso estándar no abre caso propio en Bonita: solo cambia de estado
        if (empty($post['case_id']) || $proceso->lanzar_bpm == "false" || $proceso->lanzar_bpm === false) {
            $rsp = $this->Pedidotrabajos->cambiarEstado($post['petr_id'], $post['estado']);
            echo json_encode($rsp);
            return;
        }
        $taskObtenido = $this->bpm->ObtenerTaskidXNombre($proceso->nombre_bpm,$post['case_id'], TAREA_IT);
        if(!empty($taskObtenido)){
            $aux = $this->bpm->setUsuario($taskObtenido,userId());
            $auxi = $this->bpm->cerrarTarea($taskObtenido);
            $rsp = $this->Pedidotrabajos->cambiarEstado($post['petr_id'], $post['estado']);
        }else{
            $rsp['status'] = false;
            $rsp['msj'] = "El case especificado no se encuentra en el paso de la TAREA IT";
        }
        echo json_encode($rsp);
    }
    
    /**
        * Trae cabecera relacionada con el proceso
        *@param $case_id (metodo GET)
        *@return array forularios
    */
    public function cargar_detalle_cabecera(){
        $case_id = $this->input->get('case_id');
        // $case_id = $this->input->post('case_id');
        $proccessname = $this->session->userdata('proccessname');

        if ($proccessname == 'YUDI-NEUMATICOS') {
            $this->load->model(YUDIPROC.'Yudiproctareas');
        }

        //Id del proceso desde la tabla pro.procesos
        $processId = $this->Pedidotrabajos->procesos($proccessname)->proceso->nombre_bpm;

        $tarea = new StdClass();
        $tarea->caseId = $case_id;
        $tarea->processId = $processId;
        $tarea->nombreTarea = '';

        if ($proccessname == 'YUDI-NEUMATICOS') {
            $cabecera = $this->Yudiproctareas->desplegarCabecera($tarea);
        }else{
            $this->load->model(SEIN.'Proceso_tareas');
            $cabecera = $this->Proceso_tareas->desplegarCabecera($tarea);
        }
        echo $cabecera;
    }
    /**
        * Trae listado de hitos con sus respectivas tareas para el pedido de trabajo
        *@param $petr_id (método GET)
        *@return array forularios
    */
    public function cargar_detalle_tareas_planificadas(){
        $petr_id = $this->input->get('petr_id');
        $proccessname = $this->session->userdata('proccessname');

        //Id del proceso desde la tabla pro.procesos
        $processId = $this->Pedidotrabajos->procesos($proccessname)->proceso->nombre_bpm;
        $rsp = $this->Pedidotrabajos->obtenerHitosXPedido($petr_id);
        $data['listadoHitos'] = $rsp['status'] ? $rsp['data'] : null;

        $this->load->view(BPM.'pedidos_trabajo/tbl_tareas_planificadas', $data);
    }
    /**
        * Crea la vista con el detalle con listado de pedidos de materiales las tareas planificadas
        *@param $tapl_id (método GET)
        *@return view vista listado de pedidos de materiales
    */
    public function listadoPedidosMaterialesXTarea($tapl_id){
        $this->load->model(TST.'Pedidos');
        $data['pedidos'] = $this->Pedidos->obtenerXTarea($tapl_id);
        $this->load->view('pedidos_trabajo/listado_pedidos_materiales', $data);
    }


    /**
	* Genera el listado de los pedidos de trabajo paginado
	* @param integer;integer;string start donde comienza el listado; length cantidad de registros; search cadena a buscar
	* @return array listado paginado y la cantidad
	*/
	public function paginado(){//server side processing

		$start = $this->input->post('start');
		$length = $this->input->post('length');
		$search = $this->input->post('search')['value'];
		$PedidosFinalizados = $this->input->post('PedidosFinalizados');
        
        //recibo los datos que vienen del dataTable
        $myData = array(
            'order' =>  $this->input->post('order[0][dir]'),
            'columna' => intval($this->input->post('order[0][column]')),
            'petr_id' => $this->input->post('columns[1][data]'),
            'cod_proyecto' => $this->input->post('columns[2][data]'),
            'nombre' => $this->input->post('columns[3][data]'),
            'dir_entrega' => $this->input->post('columns[4][data]'),
            'tipo_trabajo' => $this->input->post('columns[5][data]'),
            'fec_inicio' => $this->input->post('columns[6][data]')
        );
      

        //consulta si trae los pedidos finalizados o los no finalizados
        if($PedidosFinalizados)
        {
            $r = $this->Pedidotrabajos->pedidosTrabajoFinalizadosPaginados($start,$length,$search,$myData);
        }
        else{
            // echo var_dump($start,$length,$search,$myData);
            $r = $this->Pedidotrabajos->pedidosTrabajoPaginados($start,$length,$search,$myData);
        }

		// Sin pedidos el model no trae 'datos' ni 'numDataTotal': se responde una grilla vacía válida
		$datos = (isset($r['datos']) && is_array($r['datos'])) ? array_values($r['datos']) : array();
		$totalDatos = isset($r['numDataTotal']) ? intval($r['numDataTotal']) : 0;
		// Sin filas en la primera página no hay pedidos (el servicio vacío no es una lista y contaba 1)
		if (empty($datos) && intval($start) == 0) $totalDatos = 0;

		$json_data = array(
			"draw" 				=> intval($this->input->post('draw')),
			"recordsTotal"  	=> $totalDatos, // total de pedidos, no el tamaño de la página
			"recordsFiltered"	=> intval($totalDatos),
			"data" 				=> $datos,
            "filtro" => isset($r['filtro']) ? $r['filtro'] : '',
            "estadoFinal" => isset($r['estadoFinal']) ? $r['estadoFinal'] : '',
            'search' => $search,
            "mydata" => isset($r['mydata']) ? $r['mydata'] : null
            
		);
		echo json_encode($json_data);
	}


     /**
	* Trae fecha de tarea finalizada desde bonita
	* @return $fecha fin de tarea
	*/
    public function fechaFinTareaDesdeBonita(){
        $case_id = $_GET['case_id'];
        $proc_id =  $_GET['proc_id'];   
        $proceso = $this->Pedidotrabajos->procesos($proc_id)->proceso;
        $datos = $this->Pedidotrabajos->traeDatosPedidoEntregadoBonita($case_id, $proceso->nombre_bpm);
        $fecha = $datos[0]['reached_state_date'];
        echo $fecha;
    }
}