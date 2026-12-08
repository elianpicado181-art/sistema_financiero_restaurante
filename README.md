# Sistema financiero para restaurante (Monster Dogs)

Aplicación web en PHP y MySQL para controlar las finanzas de un restaurante.

## Funciones
- Inicio de sesión con roles de administrador y empleado
- Apertura y cierre de caja
- Registro de ventas (efectivo, SINPE Móvil y datáfono)
- Registro de gastos
- Control de depósitos del datáfono y saldos
- Historial, reportes y gestión de usuarios

## Tecnologías
PHP, MySQL, HTML, CSS y Bootstrap 5

## Instalación local (con XAMPP)
1. Copie la carpeta del repositorio `sistema_financiero_restaurante` en `htdocs`.
2. Inicie Apache y MySQL.
3. En phpMyAdmin, cree la base de datos `monster_dogs`.
4. Importe el archivo `monster_dogs.sql` en esa base.
5. Revise los datos de conexión en `config/conexion.php`.
6. Abra http://localhost/sistema_financiero_restaurante/