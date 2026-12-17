# Casos de uso

```mermaid
flowchart LR
 P[Preparador] --> CU01((Consultar pedido))
 P --> CU02((Registrar preparación))
 J[Jefe de despacho] --> CU01
 J --> CU03((Confirmar reserva))
 J --> CU04((Entregar pedido))
 A[Auditoría] --> CU01
 A --> CU05((Consultar resumen))
 CU07((Exportar CSV)) -. extend .-> CU05
 A --> CU07
 CU02 -. include .-> CU06((Validar permiso y alcance))
 CU03 -. include .-> CU06
 CU04 -. include .-> CU06
```

CU03 comprueba `ambito.cuenta_id`, `ambito.local_id` y `ambito.rol` con el local leído del pedido, no con un local enviado por el usuario. Jefe Centro puede confirmar W-18; Jefe Mirador no. La comparación se prueba en P06.
