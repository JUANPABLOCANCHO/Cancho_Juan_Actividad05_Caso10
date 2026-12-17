<?php
// Solo trabaja en la base retiro_caso10_pruebas. Se reconstruye entre escenarios.
require dirname(__DIR__).'/src/bootstrap.php';
const DB_PRUEBA='retiro_caso10_pruebas';
const H='2026-12-16 16:00:00';
function ok(bool $v,string $m):void {if(!$v)throw new RuntimeException('FALLO: '.$m);echo "OK $m\n";}
function resetear(): RepositorioPDO {
    $db=conectar('');$db->exec('DROP DATABASE IF EXISTS '.DB_PRUEBA);
    foreach(['01-esquema.sql','02-datos.sql'] as $f){$sql=str_replace('retiro_caso10',DB_PRUEBA,file_get_contents(__DIR__.'/../sql/'.$f));foreach(explode(';',$sql) as $q)if(trim($q)!=='')$db->exec($q);}
    $sql=file_get_contents(__DIR__.'/../sql/03-resumen.sql');$inicio=strpos($sql,'CREATE PROCEDURE');$fin=strpos($sql,'END$$');$db->exec(substr($sql,$inicio,$fin-$inicio+3));
    return new RepositorioPDO($db);
}
function saldo(RepositorioPDO $r,int $id,string $hora=H): array {return array_map(fn($l)=>[(int)$l['fisicas'],(int)$l['reservadas'],(int)$l['fisicas']-(int)$l['reservadas']],$r->lineas($id,$hora));}
function foto(RepositorioPDO $r): array {$f=[];foreach(['pedido_web','linea_pedido','reserva','existencia','movimiento','entrega'] as $t)$f[$t]=$r->q("SELECT * FROM $t ORDER BY 1,2")->fetchAll();return $f;}
function conflicto(callable $f):void {try{$f();}catch(Conflicto $e){return;}throw new RuntimeException('Se esperaba conflicto');}
$r=resetear();$s=new ServicioCaso($r);$s->confirmarReserva(2,18,H);$p=$r->buscar(18);
ok($p['estado']==='Listo' && $p['vence']==='2026-12-17 16:00:00' && $p['codigo_retiro'] && saldo($r,18)===[[5,5,0],[1,1,0]],'P01 últimas unidades');
$antes=foto($r);conflicto(fn()=>$s->confirmarReserva(2,18,H));ok(foto($r)===$antes,'P01 reenvío sin duplicados');
$rows=$r->resumen(3,1,0,H);$csv=(new ReporteCsv())->render($rows);ok(count($rows)===2 && array_sum(array_column($rows,'disponibles'))===0 && array_sum(array_column($rows,'fisicas'))===6 && str_contains($csv,'Centro,HER-01,Hervidor,1,1,0'),'RF05 resumen y CSV');
$r=resetear();$s=new ServicioCaso($r);$s->confirmarReserva(2,22,H);$antes=foto($r);conflicto(fn()=>$s->confirmarReserva(2,18,H));ok(foto($r)===$antes && $r->buscar(18)['codigo_retiro']===null && saldo($r,18)[0][2]===2,'P02 falta hervidor, sin escrituras');
$r=resetear();$r->q("UPDATE pedido_web SET vence=? WHERE id=20",[H]);$r->q("UPDATE reserva SET vence=? WHERE linea_id=4",[H]);$s=new ServicioCaso($r);$s->confirmarReserva(2,18,H);ok(saldo($r,18)[0][2]===1 && $r->buscar(20)['estado']==='Pagado','P03 vencida a la hora exacta');
$r=resetear();$s=new ServicioCaso($r);$s->confirmarReserva(2,18,H);$code=$r->buscar(18)['codigo_retiro'];$antes=foto($r);conflicto(fn()=>$s->entregar(2,18,'ERRADO','2026-12-17 15:59:00'));ok(foto($r)===$antes,'R02 código errado conserva Listo');
$s->entregar(2,18,$code,'2026-12-17 15:59:00');ok($r->buscar(18)['estado']==='Entregado' && saldo($r,18,'2026-12-17 15:59:00')===[[3,3,0],[0,0,0]],'P04 retiro válido');$antes=foto($r);conflicto(fn()=>$s->entregar(2,18,$code,'2026-12-17 15:59:00'));ok(foto($r)===$antes,'P04 segundo retiro sin cambios');
$r=resetear();$s=new ServicioCaso($r);$s->confirmarReserva(2,18,H);$code=$r->buscar(18)['codigo_retiro'];$s->entregar(2,18,$code,'2026-12-17 16:00:00');ok($r->buscar(18)['estado']==='Pagado' && saldo($r,18,'2026-12-17 16:00:00')===[[5,3,2],[1,0,1]],'P05 vencimiento exacto');
$s->preparar(1,18,"LIC-01,1\nLIC-01,1\nHER-01,1",'2026-12-17 16:01:00');$s->confirmarReserva(2,18,'2026-12-17 16:01:00');ok($r->buscar(18)['codigo_retiro']!==$code,'RF02 preparación y nuevo código');
$r=resetear();$s=new ServicioCaso($r);$antes=foto($r);try{$s->confirmarReserva(5,18,H);throw new RuntimeException('No denegó');}catch(Prohibido $e){ok(foto($r)===$antes,'P06 mismo rol, otro local, sin cambios');}$s->confirmarReserva(2,18,H);ok($r->buscar(18)['estado']==='Listo','P06 cuenta autorizada');
$r=resetear();$s=new ServicioCaso($r);$antes=foto($r);$r->db->exec("CREATE TRIGGER fallo_mov BEFORE INSERT ON movimiento FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fallo P07'");
try{try{$s->confirmarReserva(2,18,H);throw new RuntimeException('No falló');}catch(PDOException $e){if($e->getCode()!=='45000')throw $e;ok(foto($r)===$antes,'P07 rollback de reservas, código, estado e historial');}}finally{$r->db->exec('DROP TRIGGER fallo_mov');}
$s->confirmarReserva(2,18,H);ok($r->buscar(18)['estado']==='Listo','P07 repetición sin fallo');
$r=resetear();$s=new ServicioCaso($r);$s->preparar(1,21,'HER-01,1',H);$s->confirmarReserva(2,21,H);$r2=new RepositorioPDO(conectar(DB_PRUEBA));$s2=new ServicioCaso($r2);conflicto(fn()=>$s2->confirmarReserva(2,22,H));ok($r->buscar(21)['codigo_retiro']!==null && $r->buscar(22)['codigo_retiro']===null,'Variación: dos conexiones, solo un código (secuencial)');
echo "Integración terminada. Base de pruebas conservada.\n";
