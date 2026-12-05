# Nutrilife

Aplicación de citas de nutrición hecha con PHP, MariaDB, HTML, CSS y JavaScript.

## Ejecutar en la computadora

1. Inicia **MySQL** en XAMPP (el servidor de desarrollo de PHP no necesita Apache).
2. En una base nueva, abre `nutriapp_mariadb.sql` en Workbench y ejecuta el script completo una sola vez. El script crea la base `nutriapp`, sus tablas y catálogos; no crea cuentas de usuario.
3. En la carpeta principal, crea `config.local.php` con los datos de tu propia instalación. Este archivo está en `.gitignore` y cada integrante debe crearlo en su computadora:

   ```php
   <?php
   return [
       "servidor" => "localhost",
       "usuario" => "tu_usuario",
       "contrasena" => "tu_contraseña",
       "base_datos" => "nutriapp",
       "puerto" => 3306
   ];
   ```

4. Abre una terminal de PowerShell en la carpeta del proyecto y ejecuta:

   ```powershell
   C:\xampp\php\php.exe -S localhost:8000
   ```

5. Abre `http://localhost:8000/iniciarSesion.html` en el navegador. Mantén la terminal abierta mientras uses el sistema; para detenerlo, presiona `Ctrl + C`.

Si tu base ya existía antes de agregar la columna `acepta_citas` a `tb_nutriologo`, revisa si tiene esa columna. Si falta, agrégala una sola vez; no vuelvas a ejecutar todo el script de creación sobre una base con datos:

```sql
ALTER TABLE tb_nutriologo
ADD COLUMN acepta_citas BOOLEAN NOT NULL DEFAULT TRUE;
```

## Crear la primera cuenta administradora

En una base existente, ejecuta `migracion_consultorios_nutriologos.sql` una vez para habilitar las asignaciones de consultorios. Después, desde **Nutriólogos**, selecciona y guarda los consultorios de cada profesional. Las citas anteriores se conservan; las asignaciones no se deducen automáticamente.

En una instalación nueva sin administrador activo, se puede crear la primera cuenta desde PowerShell. Este paso es local y la herramienta no se puede ejecutar desde la web. Abre la terminal en la carpeta del proyecto:

```powershell
$claveNutrilife = Read-Host "Contraseña del administrador (mínimo 8 caracteres)" -AsSecureString
$env:NUTRILIFE_ADMIN_PASSWORD = [System.Net.NetworkCredential]::new("", $claveNutrilife).Password
C:\xampp\php\php.exe crearAdministrador.php
Remove-Item Env:NUTRILIFE_ADMIN_PASSWORD
Remove-Variable claveNutrilife
```

Escribe nombre, apellido, correo y usuario cuando la herramienta los pida. El inicio de sesión usa **correo y contraseña**. Si ya existe un administrador activo, la herramienta no crea otro. No compartas ni subas las contraseñas o `config.local.php` al repositorio.

## Funciones actuales

- **Paciente:** crear cuenta, iniciar sesión, ver y cancelar sus próximas citas y agendar en línea o en un consultorio activo.
- **Nutriólogo:** configurar, editar y quitar bloques semanales; bloquear y desbloquear fechas; ver citas y agendar o cancelar citas de pacientes registrados. Si un cambio afecta citas, se muestran antes de confirmar.
- **Administrador:** registrar y editar datos, pausar, dar de baja y reactivar nutriólogos; registrar, editar, habilitar y deshabilitar consultorios. Una baja se detiene si el nutriólogo tiene citas pendientes.
- Las citas usan intervalos de 45 minutos. La disponibilidad evita horarios pasados, bloqueos y citas ocupadas; al guardar también se comprueba que el paciente y el consultorio no tengan otra cita simultánea.

## Avisos y datos de prueba

Los avisos al paciente y el enlace de videollamada se coordinan **manualmente**; no se envían correos ni mensajes de WhatsApp de forma automática. Para cambiar una cita, se debe coordinar con el paciente, cancelar la anterior y agendar una nueva. El sistema muestra la política de cancelación, pero no procesa pagos ni reembolsos.

Al editar la dirección de un consultorio, se mostrará la nueva dirección también en las citas existentes. Avisa manualmente a las personas afectadas.

El consultorio llamado «Consultorio de prueba», si existe en tu base local, contiene una dirección ficticia. Las citas creadas antes de conectar consultorios pueden no tener una dirección asociada. Antes de usar el sistema con personas reales, sustituye los datos de prueba y realiza una revisión de seguridad y privacidad.
