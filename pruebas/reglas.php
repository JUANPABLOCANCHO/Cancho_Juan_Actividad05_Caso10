<?php
require dirname(__DIR__).'/src/bootstrap.php';
function ok(bool $v,string $m):void {if(!$v)throw new RuntimeException($m);echo "OK $m\n";}
ok(Reglas::disponible(5,3)===2,'disponibilidad');
ok(Reglas::disponible(9,6)===3,'ejemplo PDF');
ok(Reglas::vence('2026-12-16 16:00:00')==='2026-12-17 16:00:00','24 horas');
ok(Reglas::vigente('2026-12-17 16:00:00','2026-12-17 15:59:00'),'un minuto antes');
ok(!Reglas::vigente('2026-12-17 16:00:00','2026-12-17 16:00:00'),'vencimiento exacto');
ok(Reglas::escaneos("LIC-01,1\nLIC-01,1\nHER-01,1")===['HER-01'=>1,'LIC-01'=>2],'consolidar códigos');
foreach(['HER-01,0','LIC-01,-1','LIC-01,1.5'] as $v){try{Reglas::escaneos($v);throw new RuntimeException('No rechazó '.$v);}catch(Conflicto $e){ok(true,'rechaza '.$v);}}
ok(Reglas::hora('2026-12-16T16:00')==='2026-12-16 16:00:00','reloj fijo');
