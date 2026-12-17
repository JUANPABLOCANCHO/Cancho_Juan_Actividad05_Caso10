# Evidencias - Actividad 05, Caso 10

Juan Pablo Cancho Carcasi - VI ciclo  
Docente: Ing. Fernando Leandro Flores Coayla  
Fecha de pruebas: 16/12/2026

Commit del código probado (referencia para P01-P07 y variación): `PENDIENTE_HASH_REAL`

Las pruebas de navegador se hicieron en XAMPP. Las automáticas usaron `retiro_caso10_pruebas`, separada de la base original. Los resultados automáticos se respaldan con la salida de CMD, no con capturas SQL individuales de cada escenario.

## Instalación

Se crearon 10 tablas y se importaron los datos y el procedimiento `resumen_local`. El aviso 1305 fue por intentar eliminar un procedimiento que aún no existía. [Esquema](evidencias/01-instalacion-esquema.png) · [Datos](evidencias/02-instalacion-datos.png) · [Procedimiento](evidencias/03-procedimiento-almacenado.png).

## Pruebas P01-P07

Hora de confirmación común: 16/12/2026, 16:00. Cada escenario automático comienza con los datos iniciales, salvo los pasos que requieren continuidad. El script [integracion.php](pruebas/integracion.php) compara los estados y las tablas de MySQL. [Resultado de CMD: 15 comprobaciones OK](evidencias/10-pruebas-integracion.png).

| Prueba / requisito | Cuenta y datos iniciales | Pasos | Esperado | Resultado real y MySQL |
|---|---|---|---|---|
| P01 / RF03 | jefe_centro; W-18 en revisión, 5 licuadoras físicas (3 reservadas) y 1 hervidor libre | Confirmar y reenviar | Listo, vence el 17/12 a las 16:00, sin duplicados | Listo; físicas 5 y 1, disponibles 0 y 0. SQL e integración correctos. |
| P02 / RF03 | jefe_centro; W-18 inicial, hervidor reservado por W-22 | Confirmar W-18 | Rechazo, sin código y con 2 licuadoras disponibles | Integración OK: tablas sin cambios, código nulo y saldo 2. |
| P03 / RF03, R01 | jefe_centro; W-20 tiene una licuadora reservada que vence a las 16:00 | Confirmar W-18 a esa hora | 1 licuadora disponible | Integración OK: saldo 1 y W-20 en Pagado. |
| P04 / RF04 | jefe_centro; W-18 Listo, vence el 17/12 a las 16:00 | Probar código errado, entregar con código válido a las 15:59 y repetir | Código errado conserva Listo; entrega única, stock 3 y 0 | Navegador y SQL: Entregado, 1 entrega, 2 reservas consumidas, 2 movimientos. Integración OK sin segundo descuento. |
| P05 / RF04, R02 | jefe_centro; W-18 reservado | Retirar el 17/12 a las 16:00 | Pagado, reserva liberada, disponibles 2 y 1 | Integración OK: stock físico 5 y 1; disponibles 2 y 1. |
| P06 / RF03, CU06 | jefe_mirador y jefe_centro; W-18 en Centro | Confirmar con ambas cuentas (primero Mirador) | Denegar otro local sin cambios y permitir Centro | Integración OK: las seis tablas comparadas quedaron iguales tras la denegación; Centro confirmó. |
| P07 / RF03 | jefe_centro; W-18 inicial | Crear trigger de fallo, confirmar, quitar trigger y repetir | Rollback total y luego éxito | Integración OK: tablas sin cambios tras el error; Listo al repetir. |

Capturas directas: [P01 reserva](evidencias/04-P01-reserva-confirmada.png), [P01 SQL](evidencias/05-P01-verificacion-mysql.png), [P04 entrega](evidencias/08-P04-retiro-valido.png), [P04 SQL](evidencias/09-P04-verificacion-mysql.png).

En P07 se creó el trigger `fallo_mov` antes de insertar en `movimiento`, con SQLSTATE 45000. El error ocurre después de guardar las reservas y actualizar el pedido, por lo que se comprueba que el rollback revierte también esas escrituras. Luego se elimina el trigger y se repite la operación.

## Variación individual

W-21 y W-22 estaban en revisión en la base de pruebas, con un hervidor disponible. Se esperaba que la primera confirmación obtuviera el código y la otra fuera rechazada. Con jefe_centro en dos sesiones, W-21 confirmó a las 16:00 y W-22 recibió HTTP 409 con el reloj a las 20:55:27. No se comprobó simultaneidad exacta. El script también verificó dos conexiones secuenciales.

MySQL confirmó W-21 Listo con código, W-22 en revisión sin código y saldo del hervidor 1 físico, 1 reservado y 0 disponibles. Una consulta intermedia dio un resultado distinto; se comprobó la conexión y se repitió con el nombre completo de la base de pruebas. W-18 siguió Entregado en la base original.

[Confirmación](evidencias/13-competencia-stock-confirmada.png) · [Rechazo](evidencias/12-competencia-stock-rechazada.png) · [Conexión](evidencias/14-conexion-base-pruebas.png) · [Comparación](evidencias/15-comparacion-bases.png) · [Saldo SQL](evidencias/16-competencia-saldo-mysql.png).

## Reporte, MySQLi y Composer

- RF05: como auditoria_centro después de P01, el CSV general dio 6 físicas, 6 reservadas y 0 disponibles. Con filtro Centro/Licuadora a las 16:00, tanto el reporte web como el CSV dieron 5, 5 y 0. [CSV general](evidencias/06-P01-exportacion-csv.png), [reporte](evidencias/07-reporte-filtrado.png), [CSV filtrado](evidencias/resumen-filtrado.csv).
- RF02: integración verificó la nueva preparación de W-18 por preparador_centro tras el vencimiento y la generación de un código diferente por jefe_centro.
- MySQLi: W-18 Entregado, una entrega y dos movimientos; saldo físico de 3 licuadoras y 0 hervidores. [Captura](evidencias/11-consulta-mysqli.png).
- Composer: validación correcta con advertencia de licencia y generación del autoload mediante `composer install`. [Validación](evidencias/17-composer-validate.png), [instalación](evidencias/19-composer-install.png).

## Permisos y transacciones

La tabla `ambito` relaciona cuenta, local y rol. `ServicioCaso::autorizar` comprueba el permiso y `operar` lo vuelve a comprobar dentro de la transacción. Se bloquea el local con `FOR UPDATE` antes de releer el stock, y se hace rollback si falla alguna escritura.

Cada pedido tiene una o más líneas y cada línea puede tener varias reservas históricas. `UNIQUE(activa)` limita a una reserva marcada Vigente por línea; la disponibilidad solo cuenta las que aún no vencen. La clave primaria de `entrega` impide repetir una entrega. El controlador redirige con 303 después de guardar, y el servicio vuelve a comprobar el estado para evitar duplicados por reenvío. El resumen HTML y el CSV usan las mismas filas filtradas.

## Uso de IA y corrección realizada

Se usó IA como apoyo para organizar el código y las pruebas. En el primer intento de P04 se ingresó el 07/12 en vez del 17/12 y el sistema aceptó una entrega anterior a la reserva. Se agregó una comprobación en `ServicioCaso::entregar` para rechazar fechas anteriores a la confirmación (vencimiento menos 24 horas). Se restauró el escenario de práctica y se repitió P04 correctamente. Después se probó W-21 con una fecha anterior a la reserva: devolvió HTTP 409, mantuvo Listo y el stock visible no cambió.

[Error inicial](evidencias/20-incidencia-fecha-inicial.png) · [Restauración](evidencias/21-restauracion-escenario.png) · [Rechazo tras la corrección](evidencias/18-validacion-cronologica.png).
## Repositorio

Commit de referencia: 88875c2
