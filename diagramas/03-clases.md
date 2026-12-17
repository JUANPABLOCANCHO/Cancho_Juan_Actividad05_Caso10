# Clases y relaciones

```mermaid
classDiagram
 Controlador --> ServicioCaso
 ServicioCaso --> RepositorioPDO
 RepositorioPDO ..|> RepositorioCaso
 ServicioCaso ..> Reglas
 ReporteCaso <|-- ReporteVista
 ReporteCaso <|-- ReporteCsv
 class Controlador {
 procesarPost()
 mostrarDetalle()
 }
 class ServicioCaso {
 autorizar()
 preparar()
 confirmarReserva()
 entregar()
 }
 class RepositorioCaso {
 <<interface>>
 buscar()
 guardarOperacion()
 }
 class RepositorioPDO {
 q()
 permiso()
 lineas()
 resumen()
 }
 class ReporteCaso {
 <<abstract>>
 render(filas)
 }
 LocalTienda "1" -- "0..*" PedidoWeb
 PedidoWeb "1" *-- "1..*" LineaPedido
 LineaPedido "1" -- "0..*" Reserva
 Producto "1" -- "0..*" LineaPedido
 Producto "1" -- "0..*" Existencia
 LocalTienda "1" -- "0..*" Existencia
 Cuenta "1" -- "0..*" Ambito
 LocalTienda "1" -- "0..*" Ambito
 PedidoWeb "1" -- "0..*" Movimiento
 Cuenta "1" -- "0..*" Movimiento
 PedidoWeb "1" -- "0..1" Entrega
```

Las entidades del dominio se representan mediante filas asociativas PDO, no clases PHP independientes. La existencia tiene PK (local_id, producto_id); cada línea puede tener muchas reservas históricas pero solo una marcada Vigente mediante UNIQUE(activa), una columna generada. Entrega tiene PK pedido_id. El servicio bloquea el local, verifica la disponibilidad y el estado y confirma o revierte todas las escrituras. Así se conserva historial sin duplicar entregas. El reporte HTML y el CSV reciben las mismas filas de resumen_local.
