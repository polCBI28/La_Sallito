# La Sallito — Sistema de gestión para planta de lácteos

Proyecto de titulación. Sistema web para administrar los productos, la producción interna, el inventario y las ventas de una planta de productos lácteos (yogurt, leche, queso y derivados).

## Módulos

| Módulo | Funciones principales |
|---|---|
| **Productos** | Registro y categorías, código de barras, precio, presentación, activar/desactivar, historial de precios, lotes y vencimientos |
| **Producción interna** | Órdenes de producción, insumos utilizados, responsable, estados (pendiente, en proceso, finalizada, cancelada), mermas e incidencias |
| **Inventario** | Entradas, salidas, ajustes con motivo, stock disponible, historial de movimientos, alertas de poco stock y de productos próximos a vencer |
| **Ventas** | Punto de venta con lector de código de barras, cálculo automático de totales, medio de pago, descuento automático de stock, anulación |
| **Reportes** | Ventas del día/semana/mes, productos más vendidos, ingresos por periodo, producción realizada, stock actual, poco stock y por vencer |
| **Usuarios y seguridad** | Inicio y cierre de sesión, contraseñas cifradas, autenticación en dos pasos, registro del responsable de cada operación |
| **Auditoría** | Historial de creación, modificación y anulación con fecha, hora, usuario y valores anteriores/nuevos |

## Tecnologías

- PHP 8.3 · Laravel 13 · Livewire 4 · Flux UI
- Tailwind CSS 4 · Alpine.js · SweetAlert2
- MySQL 8
- Pest (pruebas automáticas)

## Instalación (Laragon / XAMPP)

```bash
git clone <url-del-repositorio> La_Sallito
cd La_Sallito

composer install
npm install

cp .env.example .env
php artisan key:generate
```

Edita `.env` con tus datos de MySQL:

```env
APP_NAME="La Sallito"
APP_LOCALE=es
APP_FALLBACK_LOCALE=es
APP_FAKER_LOCALE=es_PE

DB_CONNECTION=mysql
DB_DATABASE=la_sallito
DB_USERNAME=root
DB_PASSWORD=
```

Crea la base de datos `la_sallito` (utf8mb4) y luego:

```bash
php artisan migrate --seed   # tablas + categorías y productos de ejemplo
composer run dev             # servidor + Vite
```

Abre `http://localhost:8000`, regístrate y entra al sistema.

## Pruebas

```bash
php artisan test --filter="ModulosTest|CategoriaTest"
```

## Estructura principal

```
app/
├── Concerns/Auditable.php        # Auditoría automática de los modelos
├── Services/
│   ├── InventarioService.php     # Único punto que modifica el stock (lotes FEFO)
│   ├── ProduccionService.php     # Flujo de producción
│   └── VentaService.php          # Registro y anulación de ventas
├── Livewire/Admin/               # Pantallas de cada módulo
└── Models/                       # Producto, Lote, Venta, Produccion, Auditoria...
```
