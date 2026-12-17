USE retiro_caso10;
INSERT INTO local_tienda VALUES (1,'CENTRO','Centro'),(2,'MIRADOR','Mirador');
INSERT INTO cuenta VALUES (1,'preparador_centro','$2y$12$Xe3wOQ2no6ZHn0hb9dowtuTL8csi/uJ1EFhoSx0IYIKWyebldiWje'),(2,'jefe_centro','$2y$12$Xe3wOQ2no6ZHn0hb9dowtuTL8csi/uJ1EFhoSx0IYIKWyebldiWje'),(3,'auditoria_centro','$2y$12$Xe3wOQ2no6ZHn0hb9dowtuTL8csi/uJ1EFhoSx0IYIKWyebldiWje'),(4,'preparador_mirador','$2y$12$Xe3wOQ2no6ZHn0hb9dowtuTL8csi/uJ1EFhoSx0IYIKWyebldiWje'),(5,'jefe_mirador','$2y$12$Xe3wOQ2no6ZHn0hb9dowtuTL8csi/uJ1EFhoSx0IYIKWyebldiWje'),(6,'auditoria_mirador','$2y$12$Xe3wOQ2no6ZHn0hb9dowtuTL8csi/uJ1EFhoSx0IYIKWyebldiWje');
INSERT INTO ambito VALUES (1,1,'preparador'),(2,1,'despacho'),(3,1,'auditoria'),(4,2,'preparador'),(5,2,'despacho'),(6,2,'auditoria');
INSERT INTO producto VALUES (1,'LIC-01','Licuadora'),(2,'HER-01','Hervidor');
INSERT INTO existencia VALUES (1,1,5),(1,2,1),(2,1,4),(2,2,2);
INSERT INTO pedido_web VALUES (18,'W-18',1,1,'En revision',NULL,NULL),(19,'W-19',1,1,'Listo','PREV19','2026-12-19 16:00:00'),(20,'W-20',1,1,'Listo','PREV20','2026-12-19 16:00:00'),(21,'W-21',1,1,'Pagado',NULL,NULL),(22,'W-22',1,1,'En revision',NULL,NULL),(23,'W-23',2,1,'Pagado',NULL,NULL);
INSERT INTO linea_pedido VALUES (1,18,1,2,2),(2,18,2,1,1),(3,19,1,2,2),(4,20,1,1,1),(5,21,2,1,0),(6,22,2,1,1),(7,23,1,1,0);
INSERT INTO reserva(linea_id,unidades,vence,estado) VALUES (3,2,'2026-12-19 16:00:00','Vigente'),(4,1,'2026-12-19 16:00:00','Vigente');
