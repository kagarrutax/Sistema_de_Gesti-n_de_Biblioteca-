# 🚀 Guía Rápida de Inicio

## Instalación en 5 Minutos

### 1. Requisitos Previos
- XAMPP, WAMP o LAMP instalado
- Navegador web moderno

### 2. Instalación Rápida

```bash
# 1. Copiar archivos
Copiar la carpeta biblioteca_app a: C:\xampp\htdocs\

# 2. Iniciar servicios
Abrir XAMPP Control Panel
Iniciar Apache y MySQL

# 3. Crear base de datos
Abrir phpMyAdmin: http://localhost/phpmyadmin
Crear nueva base de datos: biblioteca_db
Importar archivo: sql/schema.sql

# 4. Configurar conexión (si es necesario)
Editar: src/config/database.php
Usuario por defecto: root
Contraseña por defecto: (vacía)

# 5. Acceder
Abrir navegador: http://localhost/biblioteca_app/public/
```

## 🎯 Primeros Pasos

### 1. Agregar tu Primer Libro
1. Click en **"Libros"** en el menú lateral
2. Click en **"Nuevo Libro"**
3. Llenar formulario:
   - Título: "Don Quijote de la Mancha"
   - Autor: "Miguel de Cervantes"
   - ISBN: 978-3-16-148410-0 (opcional)
   - Estado: Disponible
4. Click en **"Guardar"**

### 2. Registrar un Usuario
1. Click en **"Usuarios"** en el menú lateral
2. Click en **"Nuevo Usuario"**
3. Llenar formulario:
   - Nombre: "María González"
   - Email: maria@ejemplo.com
   - Tipo: Estudiante
   - Estado: Activo
4. Click en **"Registrar Usuario"**

### 3. Crear un Préstamo
1. Click en **"Préstamos"** en el menú lateral
2. Click en **"Nuevo Préstamo"**
3. Seleccionar:
   - Libro disponible
   - Usuario activo
   - Verificar fechas (automáticas)
4. Click en **"Registrar Préstamo"**

### 4. Registrar Devolución
1. Ir a **"Préstamos"**
2. Buscar el préstamo activo
3. Click en el botón de **"Devolver"** (↶)
4. Confirmar acción

## 📊 Dashboard

El dashboard muestra:
- **Total de libros** y libros disponibles
- **Usuarios activos** registrados
- **Préstamos activos** actuales
- **Préstamos vencidos** que requieren atención
- **Lista de préstamos recientes** con alertas

## 🔍 Búsqueda y Filtros

### Libros
- Buscar por: título, autor, ISBN
- Filtrar por: categoría, estado

### Usuarios
- Buscar por: nombre, email
- Filtrar por: tipo (estudiante/profesor/administrativo), estado

### Préstamos
- Buscar por: libro, usuario
- Filtrar por: estado (activo/devuelto/vencido), fechas

## ⚙️ Configuraciones Importantes

### Cambiar Período de Préstamo
**Archivo**: `public/vistas/form_prestamo.php`  
**Línea**: ~18  
**Valor por defecto**: 15 días

```php
$fechaDevolucionDefault = date('Y-m-d', strtotime('+15 days'));
// Cambiar '+15 days' por el período deseado
```

### Cambiar Credenciales de Base de Datos
**Archivo**: `src/config/database.php`

```php
private $host = "localhost";      // Host
private $db_name = "biblioteca_db"; // Base de datos
private $username = "root";         // Usuario
private $password = "";             // Contraseña
```

## 🎨 Personalización Básica

### Cambiar Nombre del Sistema
**Archivo**: `public/index.php`  
**Buscar**: "Biblioteca"  
**Reemplazar** con tu nombre preferido

### Cambiar Colores
**Archivo**: `public/index.php`  
**Sección**: `<style>`

```css
/* Color del menú activo */
.sidebar .nav-link.active {
    background-color: #007bff; /* Tu color aquí */
}

/* Color de fondo del sidebar */
.sidebar {
    background: linear-gradient(180deg, #343a40 0%, #212529 100%);
}
```

## 🐛 Problemas Comunes

### "Error de conexión"
✅ Verifica que MySQL esté iniciado  
✅ Revisa credenciales en `database.php`  
✅ Confirma que la base de datos exista

### "Página en blanco"
✅ Revisa errores en: `C:\xampp\apache\logs\error.log`  
✅ Verifica permisos de archivos  
✅ Confirma que PDO esté habilitado en PHP

### "Estilos no se ven"
✅ Verifica conexión a internet (usa CDN)  
✅ Revisa consola del navegador (F12)  
✅ Limpia caché del navegador

## 📱 Acceso Desde Móvil

Para acceder desde tu móvil en la misma red:

1. Encuentra tu IP local:
   ```bash
   # Windows
   ipconfig
   
   # Linux/Mac
   ifconfig
   ```

2. Accede desde el móvil:
   ```
   http://TU_IP/biblioteca_app/public/
   Ejemplo: http://192.168.1.100/biblioteca_app/public/
   ```

## 🔒 Seguridad Básica

### Para Producción:

1. **Cambiar credenciales de base de datos**
2. **Deshabilitar display_errors**:
   ```php
   // En .htaccess o php.ini
   php_flag display_errors Off
   ```
3. **Habilitar HTTPS**
4. **Crear usuarios de BD con permisos limitados**
5. **Hacer copias de seguridad regulares**

## 💾 Respaldo de Datos

### Exportar Base de Datos
```bash
# Desde terminal
mysqldump -u root -p biblioteca_db > backup.sql

# O desde phpMyAdmin:
Seleccionar biblioteca_db > Exportar > Ejecutar
```

### Restaurar Base de Datos
```bash
# Desde terminal
mysql -u root -p biblioteca_db < backup.sql

# O desde phpMyAdmin:
Seleccionar biblioteca_db > Importar > Seleccionar archivo
```

## 📚 Datos de Prueba

El sistema incluye datos de ejemplo:

**Libros**:
- Cien años de soledad (Disponible)
- El Quijote (Disponible)
- 1984 (Prestado)

**Usuarios**:
- María González (Estudiante)
- Carlos López (Profesor)
- Ana Martínez (Administrativo)

Puedes eliminarlos o modificarlos según necesites.

## 🎓 Recursos Adicionales

- **Documentación PHP**: https://www.php.net/manual/es/
- **MySQL**: https://dev.mysql.com/doc/
- **Bootstrap 5**: https://getbootstrap.com/docs/5.3/
- **Font Awesome**: https://fontawesome.com/icons

## ❓ Soporte

¿Problemas? Revisa:
1. ✅ README.md completo
2. ✅ Logs de Apache y PHP
3. ✅ Consola del navegador (F12)
4. ✅ GitHub Issues

## ✨ ¡Listo!

Tu sistema de biblioteca está funcionando. Algunas recomendaciones:

- 📚 Agrega más libros desde el menú de Libros
- 👥 Registra usuarios del sistema
- 📊 Revisa el dashboard regularmente
- 🔄 Mantén los préstamos actualizados
- 💾 Haz respaldos periódicos

**¡Disfruta gestionando tu biblioteca!** 🎉
