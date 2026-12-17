<?php
declare(strict_types=1);
require dirname(__DIR__).'/src/bootstrap.php';
session_start();$_SESSION['csrf']??=bin2hex(random_bytes(32));
$error='';$mensaje=$_SESSION['mensaje']??'';unset($_SESSION['mensaje']);
$actor=(int)($_SESSION['actor']??0);$usuario=$_SESSION['usuario']??'';
$reloj=(bool)configuracion()['reloj_prueba'];$hora=date('Y-m-d H:i:s');
$pedidos=$ambitos=$lineas=$historial=$productos=$reportes=[];$detalle=null;$local=0;$producto=0;$reporte=false;
try {
    $r=new RepositorioPDO(conectar());$c=new Controlador(new ServicioCaso($r));
    if($_SERVER['REQUEST_METHOD']==='POST'){
        if(!hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??'')))throw new Prohibido('Formulario inválido.');
        $accion=$_POST['accion']??'';
        if($accion==='login'){
            $u=$r->q('SELECT * FROM cuenta WHERE usuario=?',[(string)($_POST['usuario']??'')])->fetch();
            if(!$u || !password_verify((string)($_POST['clave']??''),$u['clave_hash']))throw new Prohibido('Usuario o contraseña incorrectos.');
            session_regenerate_id(true);$_SESSION['actor']=$u['id'];$_SESSION['usuario']=$u['usuario'];header('Location: index.php',true,303);exit;
        }
        if($accion==='salir'){session_destroy();header('Location: index.php',true,303);exit;}
        if(!$actor){header('Location: index.php',true,303);exit;}
        $hora=Reglas::hora($reloj?(string)($_POST['hora']??''):'');
        $_SESSION['mensaje']=$c->procesarPost($actor,$_POST,$hora);
        header('Location: index.php?id='.(int)$_POST['id'].'&hora='.rawurlencode($hora),true,303);exit;
    }
}catch(Prohibido $e){http_response_code(403);$error=$e->getMessage();}catch(Conflicto $e){http_response_code(409);$error=$e->getMessage();}catch(Throwable $e){http_response_code(500);$error='Error de conexión u operación. Revisa MySQL y la configuración.';error_log($e->getMessage());}
if($actor && isset($r,$c))try {
    $hora=Reglas::hora($reloj?(string)($_GET['hora']??$_POST['hora']??''):'');
    $ambitos=$r->q('SELECT a.*,l.nombre FROM ambito a JOIN local_tienda l ON l.id=a.local_id WHERE cuenta_id=?',[$actor])->fetchAll();
    $pedidos=$r->q('SELECT w.*,l.nombre local FROM pedido_web w JOIN local_tienda l ON l.id=w.local_id WHERE EXISTS(SELECT 1 FROM ambito a WHERE a.cuenta_id=? AND a.local_id=w.local_id) ORDER BY w.codigo',[$actor])->fetchAll();
    $id=(int)($_GET['id']??$_POST['id']??0);
    if($id){$detalle=$c->mostrarDetalle($actor,$id);$lineas=$r->lineas($id,$hora);$historial=$r->q('SELECT m.accion,m.registrado_en,c.usuario FROM movimiento m JOIN cuenta c ON c.id=m.actor_id WHERE pedido_id=? ORDER BY m.id',[$id])->fetchAll();}
    $aud=array_values(array_filter($ambitos,fn($a)=>$a['rol']==='auditoria'));
    if($aud){$reporte=true;$local=(int)($_GET['local']??$aud[0]['local_id']);$producto=(int)($_GET['producto']??0);$productos=$r->q('SELECT * FROM producto ORDER BY codigo')->fetchAll();$reportes=$r->resumen($actor,$local,$producto,$hora);
        if(isset($_GET['csv'])){header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="resumen.csv"');echo (new ReporteCsv())->render($reportes);exit;}
    }
}catch(Prohibido $e){http_response_code(403);$error=$e->getMessage();$detalle=null;}catch(Conflicto $e){http_response_code(409);$error=$e->getMessage();}catch(Throwable $e){http_response_code(500);$error='No se pudo cargar la consulta.';error_log($e->getMessage());}
require dirname(__DIR__).'/vistas/panel.php';
