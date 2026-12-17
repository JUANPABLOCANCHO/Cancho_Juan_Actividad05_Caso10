# Secuencia de confirmación de reserva

```mermaid
sequenceDiagram
 participant N as Navegador
 participant C as Controlador
 participant S as ServicioCaso
 participant R as RepositorioPDO
 participant M as MySQL
 N->>C: POST id y reloj
 C->>S: actor de sesión, id, hora
 S->>R: buscar y permiso
 R->>M: SELECT pedido y ámbito
 M-->>R: pedido y permiso
 alt Sin permiso
 S-->>C: Prohibido
 C-->>N: HTTP 403
 else Autorizado
 S->>M: BEGIN y bloqueo del local, pedido FOR UPDATE
 S->>R: releer líneas y reservas vigentes
 alt Pago/estado/preparación/stock inválidos
 S->>M: ROLLBACK
 C-->>N: HTTP 409
 else Datos válidos
 opt Hay pedidos vencidos
 S->>R: vencer y registrar movimiento
 end
 S->>R: insertar reservas, actualizar pedido, guardar movimiento
 alt Error de escritura
 S->>M: ROLLBACK
 C-->>N: HTTP 500
 else Correcto
 S->>M: COMMIT
 C-->>N: 303 GET detalle
 end
 end
 end
```
