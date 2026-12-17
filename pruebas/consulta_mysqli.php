<?php
require dirname(__DIR__).'/src/bootstrap.php';
$c=configuracion();mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$db=new mysqli($c['host'],$c['user'],$c['password'],$c['database'],$c['port']);$db->set_charset('utf8mb4');
$codigo=$argv[1]??'W-18';$hora=Reglas::hora($argv[2]??'2026-12-16 16:00:00');
$sql="SELECT w.codigo pedido,w.estado,w.codigo_retiro,w.vence,p.codigo producto,e.fisicas,COALESCE((SELECT SUM(r.unidades) FROM reserva r JOIN linea_pedido lr ON lr.id=r.linea_id JOIN pedido_web wr ON wr.id=lr.pedido_id WHERE wr.local_id=w.local_id AND lr.producto_id=l.producto_id AND r.estado='Vigente' AND r.vence>?),0) reservadas,(SELECT COUNT(*) FROM movimiento m WHERE m.pedido_id=w.id) historial,(SELECT COUNT(*) FROM entrega d WHERE d.pedido_id=w.id) entregas FROM pedido_web w JOIN linea_pedido l ON l.pedido_id=w.id JOIN producto p ON p.id=l.producto_id JOIN existencia e ON e.local_id=w.local_id AND e.producto_id=l.producto_id WHERE w.codigo=? ORDER BY p.id";
$s=$db->prepare($sql);$s->bind_param('ss',$hora,$codigo);$s->execute();$filas=$s->get_result()->fetch_all(MYSQLI_ASSOC);foreach($filas as &$f)$f['disponibles']=(int)$f['fisicas']-(int)$f['reservadas'];unset($f);echo json_encode($filas,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE).PHP_EOL;
