USE retiro_caso10;
DROP PROCEDURE IF EXISTS resumen_local;
DELIMITER $$
CREATE PROCEDURE resumen_local(IN p_cuenta INT, IN p_local INT, IN p_producto INT, IN p_hora DATETIME)
READS SQL DATA
BEGIN
 SELECT l.nombre AS local,p.codigo,p.nombre AS producto,e.fisicas,
 COALESCE(r.total,0) AS reservadas,e.fisicas-COALESCE(r.total,0) AS disponibles
 FROM existencia e JOIN local_tienda l ON l.id=e.local_id JOIN producto p ON p.id=e.producto_id
 LEFT JOIN (SELECT w.local_id,ln.producto_id,SUM(r.unidades) total FROM reserva r JOIN linea_pedido ln ON ln.id=r.linea_id JOIN pedido_web w ON w.id=ln.pedido_id WHERE r.estado='Vigente' AND r.vence>p_hora GROUP BY w.local_id,ln.producto_id) r ON r.local_id=e.local_id AND r.producto_id=e.producto_id
 WHERE e.local_id=p_local AND (p_producto=0 OR p.id=p_producto) AND EXISTS(SELECT 1 FROM ambito a WHERE a.cuenta_id=p_cuenta AND a.local_id=e.local_id AND a.rol='auditoria') ORDER BY p.codigo;
END$$
DELIMITER ;
