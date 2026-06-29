# MesaPro Restaurante

Sistema web en PHP y MySQL para registrar ventas, facturas, productos, clientes y reportes de un restaurante.

## Instalacion en XAMPP

1. Copia la carpeta del proyecto dentro de `htdocs`, por ejemplo `C:\xampp\htdocs\mesapro`.
2. Inicia Apache y MySQL desde el panel de XAMPP.
3. Abre `http://localhost/phpmyadmin` e importa `database/restaurante.sql`.
4. Revisa `config/database.php`. Por defecto usa `root` sin contrasena, como XAMPP local.
5. Entra a `http://localhost/mesapro`.

## Usuarios demo

- Administrador: `admin@restaurante.com` / `123456`
- Empleado: `empleado@restaurante.com` / `123456`

## Funcionalidades

- Login con sesiones, roles, `password_hash`/`password_verify` y CSRF.
- Dashboard diario con ingresos, cantidad de ventas, facturas y graficos simples.
- Registro, edicion y eliminacion de ventas.
- Facturas con detalle, IVA, estados e impresion/descarga a PDF desde el navegador.
- CRUD de productos/menu y clientes frecuentes.
- Reportes por fecha, metodo de pago y empleado, con exportacion Excel y PDF por impresion.

## Nota

El sistema esta pensado como base ampliable. Para produccion conviene agregar HTTPS, backups, configuracion de permisos del servidor y auditoria de cambios.
