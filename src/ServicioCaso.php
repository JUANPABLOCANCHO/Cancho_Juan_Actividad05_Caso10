<?php
declare(strict_types=1);
class ServicioCaso {
    public function __construct(private RepositorioPDO $r){}
    public function autorizar(int $actor,int $id,?string $rol=null): array {
        $p=$this->r->buscar($id);
        if(!$p || !$this->r->permiso($actor,(int)$p['local_id'],$rol)) throw new Prohibido('Acceso denegado al pedido.');return $p;
    }
    private function operar(int $actor,int $id,string $rol,callable $f): string {
        $p=$this->autorizar($actor,$id,$rol);$db=$this->r->db;$db->beginTransaction();
        try {
            // Bloqueo del local: todas las operaciones de stock usan el mismo orden.
            $this->r->q('SELECT id FROM local_tienda WHERE id=? FOR UPDATE',[$p['local_id']]);
            $p=$this->r->q('SELECT * FROM pedido_web WHERE id=? FOR UPDATE',[$id])->fetch();
            if(!$p || !$this->r->permiso($actor,(int)$p['local_id'],$rol)) throw new Prohibido('Acceso denegado.');
            $msg=$f($p);$db->commit();return $msg;
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
    public function preparar(int $actor,int $id,string $escaneos,string $hora): string {
        return $this->operar($actor,$id,'preparador',function($p)use($actor,$id,$escaneos,$hora){
            if(!$p['pagado'] || $p['estado']!=='Pagado')throw new Conflicto('El pedido debe estar Pagado.');
            $recibidas=Reglas::escaneos($escaneos);$lineas=$this->r->lineas($id,$hora);$esperadas=[];
            if(count($lineas)!==(int)$this->r->q('SELECT COUNT(*) FROM linea_pedido WHERE pedido_id=?',[$id])->fetchColumn())throw new Conflicto('Falta existencia asociada.');
            foreach($lineas as $l)$esperadas[$l['codigo']]=(int)$l['cantidad'];ksort($esperadas);
            if(!$esperadas || $recibidas!==$esperadas)throw new Conflicto('Los artículos preparados deben coincidir con todo el pedido.');
            $this->r->q('UPDATE linea_pedido SET preparadas=cantidad WHERE pedido_id=?',[$id]);
            $this->r->q("UPDATE pedido_web SET estado='En revision' WHERE id=?",[$id]);
            $this->r->guardarOperacion($id,$actor,'Preparacion',$hora);return 'Pedido enviado a revisión.';
        });
    }
    private function vencer(int $id,int $actor,string $hora): void {
        $this->r->q("UPDATE reserva r JOIN linea_pedido l ON l.id=r.linea_id SET r.estado='Vencida' WHERE l.pedido_id=? AND r.estado='Vigente'",[$id]);
        $this->r->q('UPDATE linea_pedido SET preparadas=0 WHERE pedido_id=?',[$id]);
        $this->r->q("UPDATE pedido_web SET estado='Pagado',codigo_retiro=NULL,vence=NULL WHERE id=?",[$id]);
        $this->r->guardarOperacion($id,$actor,'Vencimiento',$hora);
    }
    public function confirmarReserva(int $actor,int $id,string $hora): string {
        return $this->operar($actor,$id,'despacho',function($p)use($actor,$id,$hora){
            if(!$p['pagado'] || $p['estado']!=='En revision')throw new Conflicto('El pedido debe estar pagado y En revisión.');
            $lineas=$this->r->lineas($id,$hora);$n=(int)$this->r->q('SELECT COUNT(*) FROM linea_pedido WHERE pedido_id=?',[$id])->fetchColumn();
            if(!$n || count($lineas)!==$n)throw new Conflicto('Pedido sin existencia asociada.');
            foreach($lineas as $l) if((int)$l['preparadas']!==(int)$l['cantidad'] || Reglas::disponible((int)$l['fisicas'],(int)$l['reservadas'])<(int)$l['cantidad'])throw new Conflicto('Stock insuficiente o preparación incompleta: '.$l['codigo']);
            $vencidos=$this->r->q("SELECT id FROM pedido_web WHERE local_id=? AND estado='Listo' AND vence<=? ORDER BY id",[$p['local_id'],$hora])->fetchAll();
            foreach($vencidos as $v)$this->vencer((int)$v['id'],$actor,$hora);
            $vence=Reglas::vence($hora);$codigo=strtoupper(bin2hex(random_bytes(8)));
            foreach($lineas as $l)$this->r->q("INSERT INTO reserva(linea_id,unidades,vence,estado) VALUES(?,?,?,'Vigente')",[$l['id'],$l['cantidad'],$vence]);
            $this->r->q("UPDATE pedido_web SET estado='Listo',codigo_retiro=?,vence=? WHERE id=?",[$codigo,$vence,$id]);
            $this->r->guardarOperacion($id,$actor,'Reserva',$hora);return 'Reserva confirmada. Código de retiro: '.$codigo;
        });
    }
    public function entregar(int $actor,int $id,string $codigo,string $hora): string {
        return $this->operar($actor,$id,'despacho',function($p)use($actor,$id,$codigo,$hora){
            if($p['estado']!=='Listo' || !$p['pagado'])throw new Conflicto('El pedido no está Listo.');
            // La entrega no puede realizarse antes de la confirmación de la reserva.
            $confirmada=(new DateTimeImmutable($p['vence']))->modify('-24 hours')->format('Y-m-d H:i:s');
            if($hora<$confirmada)throw new Conflicto('La fecha de retiro es anterior a la reserva.');
            if(!Reglas::vigente($p['vence'],$hora)){$this->vencer($id,$actor,$hora);return 'Reserva vencida. Pedido devuelto a Pagado.';}
            if(!hash_equals((string)$p['codigo_retiro'],trim($codigo)))throw new Conflicto('Código de retiro incorrecto.');
            $lineas=$this->r->lineas($id,$hora);$n=(int)$this->r->q('SELECT COUNT(*) FROM linea_pedido WHERE pedido_id=?',[$id])->fetchColumn();
            if(!$n || count($lineas)!==$n)throw new Conflicto('Pedido incompleto.');
            foreach($lineas as $l){
                $r=$this->r->q("SELECT id,unidades FROM reserva WHERE linea_id=? AND estado='Vigente' AND vence>?",[$l['id'],$hora])->fetch();
                if(!$r || (int)$r['unidades']!==(int)$l['cantidad'])throw new Conflicto('Reserva incompleta.');
                $s=$this->r->q('UPDATE existencia SET fisicas=fisicas-? WHERE local_id=? AND producto_id=? AND fisicas>=?',[$l['cantidad'],$p['local_id'],$l['producto_id'],$l['cantidad']]);
                if($s->rowCount()!==1)throw new Conflicto('Stock físico insuficiente.');
                $this->r->q("UPDATE reserva SET estado='Consumida' WHERE id=?",[$r['id']]);
            }
            $this->r->q('INSERT INTO entrega VALUES(?,?,?)',[$id,$actor,$hora]);
            $this->r->q("UPDATE pedido_web SET estado='Entregado' WHERE id=?",[$id]);
            $this->r->guardarOperacion($id,$actor,'Entrega',$hora);return 'Pedido entregado.';
        });
    }
}
