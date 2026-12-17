<?php
declare(strict_types=1);
interface RepositorioCaso {public function buscar(int $id): ?array; public function guardarOperacion(int $id,int $actor,string $accion,string $hora): void;}
class RepositorioPDO implements RepositorioCaso {
    public function __construct(public PDO $db){}
    public function q(string $sql,array $p=[]): PDOStatement {$s=$this->db->prepare($sql);$s->execute($p);return $s;}
    public function buscar(int $id): ?array {return $this->q('SELECT * FROM pedido_web WHERE id=?',[$id])->fetch()?:null;}
    public function permiso(int $actor,int $local,?string $rol=null): bool {return (bool)$this->q('SELECT 1 FROM ambito WHERE cuenta_id=? AND local_id=?'.($rol!==null?' AND rol=?':''),$rol!==null?[$actor,$local,$rol]:[$actor,$local])->fetchColumn();}
    public function guardarOperacion(int $id,int $actor,string $accion,string $hora): void {$this->q('INSERT INTO movimiento(pedido_id,actor_id,accion,registrado_en) VALUES(?,?,?,?)',[$id,$actor,$accion,$hora]);}
    public function lineas(int $id,string $hora): array {return $this->q("SELECT ln.*,p.codigo,p.nombre,e.fisicas,COALESCE((SELECT SUM(r.unidades) FROM reserva r JOIN linea_pedido lr ON lr.id=r.linea_id JOIN pedido_web w ON w.id=lr.pedido_id WHERE w.local_id=o.local_id AND lr.producto_id=ln.producto_id AND r.estado='Vigente' AND r.vence>?),0) reservadas FROM linea_pedido ln JOIN pedido_web o ON o.id=ln.pedido_id JOIN producto p ON p.id=ln.producto_id JOIN existencia e ON e.local_id=o.local_id AND e.producto_id=p.id WHERE ln.pedido_id=? ORDER BY p.id",[$hora,$id])->fetchAll();}
    public function resumen(int $actor,int $local,int $producto,string $hora): array {if(!$this->permiso($actor,$local,'auditoria')) throw new Prohibido('Local fuera de ámbito.');$s=$this->q('CALL resumen_local(?,?,?,?)',[$actor,$local,$producto,$hora]);$rows=$s->fetchAll();$s->closeCursor();return $rows;}
}
