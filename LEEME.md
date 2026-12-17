# Actividad 05 - Caso 10

Preparación de compras con retiro en tienda  
Juan Pablo Cancho Carcasi - VI ciclo  
Taller de Programación Web

## Instalación

1. Copiar la carpeta `retiro_caso10` a `C:\xampp\htdocs` e iniciar Apache y MySQL.
2. En phpMyAdmin importar `sql/01-esquema.sql`. Seleccionar la base `retiro_caso10` e importar `sql/02-datos.sql` y `sql/03-resumen.sql`. No volver a importar los datos sobre una base ya instalada.
3. Si la conexión de XAMPP es diferente, copiar `config/ejemplo.php` a `config/local.php` y ajustar la conexión. No publicar este último archivo.
4. Abrir CMD en la carpeta del proyecto y ejecutar `composer install` y `composer validate`.
5. Entrar a http://localhost/retiro_caso10/public/index.php.

## Usuarios de prueba

| Centro | Mirador | Rol |
|---|---|---|
| preparador_centro | preparador_mirador | Preparador |
| jefe_centro | jefe_mirador | Jefe de despacho |
| auditoria_centro | auditoria_mirador | Auditoría |

Contraseña de las cuentas ficticias: `Demo10!`.

## Uso del sistema

El preparador registra los artículos y envía el pedido a revisión. El jefe de despacho confirma la reserva si hay stock y entrega el pedido con su código de retiro. Auditoría consulta las existencias y descarga el CSV.

Para repetir el caso principal en una instalación limpia, confirmar W-18 como jefe_centro el 16/12/2026 a las 16:00. Consultar el resumen y exportarlo como auditoria_centro con esa misma hora. Volver al jefe y entregar con el código generado el 17/12/2026 a las 15:59. Usar el reloj de prueba del formulario correspondiente.

## Pruebas en CMD

```cmd
cd /d C:\xampp\htdocs\retiro_caso10
C:\xampp\php\php.exe pruebas\reglas.php
C:\xampp\php\php.exe pruebas\integracion.php
C:\xampp\php\php.exe pruebas\consulta_mysqli.php W-18 "2026-12-17 15:59:00"
```

Integración reconstruye únicamente `retiro_caso10_pruebas`; requiere permisos locales para crear/eliminar esa base, procedimientos y triggers. No ejecutarla sobre datos que se quieran conservar. La consulta MySQLi es de solo lectura.

Para la variación individual, usar una instalación de demostración conectada a una base de pruebas limpia. Preparar W-21 con `HER-01,1`; W-22 ya está en revisión. Abrir dos sesiones como jefe_centro, consultar un pedido en cada una y confirmar con el reloj al 16/12/2026 16:00. Debe existir un solo hervidor disponible al inicio. Solo un pedido debe quedar Listo.

El reloj de prueba y las cuentas son para el ejercicio local. Los resultados están en [evidencias.md](evidencias.md).
