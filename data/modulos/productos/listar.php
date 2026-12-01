<?php
/* =====================================================================
   modulos/productos/listar.php  →  LISTA DE PRODUCTOS E INSUMOS
   - Pestañas: Todos | Terminados (se venden) | Insumos (materia prima)
   - Buscador, alerta de stock bajo y ajuste rápido de stock (+ / −)
   - Botones Agregar / Editar / Eliminar → formulario.php y acciones/productos/
   ===================================================================== */
require_once __DIR__ . '/../../config/inicio.php';
requiere_permiso('productos.gestionar');

// Filtros que vienen en la URL (?tipo=...&q=...)
$tipo = $_GET['tipo'] ?? 'todos';
if (!in_array($tipo, ['todos', 'terminado', 'insumo'], true)) { $tipo = 'todos'; }
$q = trim($_GET['q'] ?? '');
$like = '%' . $q . '%';

// SELECT: productos con el nombre de su sección (JOIN con categorias)
$sql = "SELECT p.*, c.nombre AS seccion
        FROM productos p LEFT JOIN categorias c ON c.id_categoria = p.id_categoria
        WHERE p.nombre LIKE ?";
if ($tipo !== 'todos') { $sql .= " AND p.tipo = ?"; }
$sql .= " ORDER BY p.tipo, c.nombre, p.nombre";

$st = $conn->prepare($sql);
if ($tipo !== 'todos') { $st->bind_param("ss", $like, $tipo); }
else                   { $st->bind_param("s", $like); }
$st->execute();
$filas = $st->get_result();

$titulo = "Productos e insumos";
include RUTA_INCLUDES . '/encabezado.php';
?>

<!-- Pestañas por tipo -->
<ul class="nav nav-pills mb-3">
    <?php foreach (['todos' => 'Todos', 'terminado' => 'Terminados (venta)', 'insumo' => 'Insumos (materia prima)'] as $k => $txt): ?>
        <li class="nav-item">
            <a class="nav-link <?= $tipo === $k ? 'active' : '' ?>"
               href="?tipo=<?= $k ?>&q=<?= urlencode($q) ?>"><?= $txt ?></a>
        </li>
    <?php endforeach; ?>
</ul>

<div class="d-flex flex-wrap gap-2 mb-3">
    <form method="get" class="d-flex gap-2">
        <input type="hidden" name="tipo" value="<?= e($tipo) ?>">
        <label for="buscar_producto" class="visually-hidden">Buscar producto</label>
        <input type="text" id="buscar_producto" class="form-control" name="q" value="<?= e($q) ?>" placeholder="Buscar producto...">
        <button class="btn btn-outline-secondary">Buscar</button>
    </form>
    <?php $cats_list = $conn->query("SELECT id_categoria, nombre FROM categorias ORDER BY nombre")->fetch_all(MYSQLI_ASSOC); ?>
<div class="mb-3">
    <details class="border rounded p-2 bg-light">
        <summary class="fw-semibold" style="cursor:pointer;">📂 Gestionar secciones / categorías (Crear, editar o eliminar)</summary>
        <div class="mt-3">
            <form method="post" action="<?= url('acciones/productos/categorias.php') ?>" class="d-flex gap-2 mb-3" style="max-width:420px;">
            <?= csrf_campo() ?>
                <input type="hidden" name="accion" value="crear">
                <label for="nueva_categoria_nombre" class="visually-hidden">Nombre de nueva sección</label>
                <input type="text" id="nueva_categoria_nombre" name="nombre" class="form-control form-control-sm" placeholder="Nueva sección (ej. Pan integral)" required>
                <button class="btn btn-sm btn-success">Agregar</button>
            </form>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($cats_list as $c): ?>
                    <div class="d-flex align-items-center gap-1 border rounded p-1 bg-white">
                        <form method="post" action="<?= url('acciones/productos/categorias.php') ?>" class="d-flex gap-1">
                            <?= csrf_campo() ?>
                            <label for="cat_nombre_<?= (int)$c['id_categoria'] ?>" class="visually-hidden">Editar sección</label>
                            <input type="text" id="cat_nombre_<?= (int)$c['id_categoria'] ?>" name="nombre" value="<?= e($c['nombre']) ?>" class="form-control form-control-sm" style="width:160px;" required>
                            <button class="btn btn-sm btn-outline-primary" title="Guardar nombre">✓</button>
                        </form>
                        <form method="post" action="<?= url('acciones/productos/categorias.php') ?>" onsubmit="return confirm('¿Eliminar esta sección? Sus productos pasarán a Sin sección.');">
                            <?= csrf_campo() ?>
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="id_categoria" value="<?= (int)$c['id_categoria'] ?>">
                            <button class="btn btn-sm btn-outline-danger" title="Eliminar sección">✕</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </details>
    <a class="btn btn-cafe ms-auto" href="<?= url('modulos/productos/formulario.php') ?>">➕ Agregar producto</a>
    
</div>

<div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead class="table-light">
            <tr>
                <th>Producto</th><th>Sección</th><th>Tipo</th><th>Precio</th><th>Costo</th>
                <th>Stock</th><th>Ajustar stock</th><th>Estado</th><th>Acciones</th>
            </tr>
        </thead>
        <tbody>
        <?php while ($f = $filas->fetch_assoc()):
            $bajo = (float)$f['stock'] <= (float)$f['stock_minimo'];   // ¿stock bajo?
        ?>
            <tr class="<?= $f['activo'] ? '' : 'text-muted' ?>">
                <td><?= e($f['nombre']) ?></td>
                <td><?= e($f['seccion'] ?? '—') ?></td>
                <td><?= $f['tipo'] === 'terminado' ? 'Terminado' : 'Insumo' ?></td>
                <td><?= $f['tipo'] === 'terminado' ? dinero($f['precio']) : '—' ?></td>
                <td><?= dinero($f['costo']) ?></td>
                <td>
                    <span class="badge <?= $bajo ? 'text-bg-danger' : 'text-bg-info' ?>">
                        <?= rtrim(rtrim(number_format($f['stock'], 2, '.', ''), '0'), '.') ?> <?= e($f['unidad']) ?>
                    </span>
                    <?php if ($bajo): ?><small class="text-danger d-block">Stock bajo</small><?php endif; ?>
                </td>
                <td>
                    <!-- AJUSTAR STOCK: suma o resta existencias (acciones/productos/ajustar_stock.php) -->
                    <form method="post" action="<?= url('acciones/productos/ajustar_stock.php') ?>" class="d-inline-flex gap-1">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="id" value="<?= $f['id_producto'] ?>">
                        <label for="cantidad_<?= (int)$f['id_producto'] ?>" class="visually-hidden">
                        Cantidad para ajustar existencias de <?= e($f['nombre']) ?>
                        </label>
                       <input type="number" id="cantidad_<?= (int)$f['id_producto'] ?>" name="cantidad"
                            class="form-control form-control-sm" style="width:80px"
                            min="<?= $f['unidad'] === 'pieza' ? '1' : '0.01' ?>"
                             step="<?= $f['unidad'] === 'pieza' ? '1' : '0.01' ?>"
                            placeholder="Cant." required>
                        <button name="operacion" value="sumar" class="btn btn-sm btn-success">+</button>
                        <button name="operacion" value="restar" class="btn btn-sm btn-warning">−</button>
                    </form>
                </td>
                <td><span class="badge <?= $f['activo'] ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= $f['activo'] ? 'Activo' : 'Inactivo' ?></span></td>
                <td>
                    <a class="btn btn-sm btn-outline-primary" href="<?= url('modulos/productos/formulario.php?id=' . $f['id_producto']) ?>">✏️</a>
                    <form method="post" action="<?= url('acciones/productos/eliminar.php') ?>" class="d-inline"
                          data-confirmar="¿Eliminar este producto? (si ya tiene ventas se desactivará)">
                        <?= csrf_campo() ?>
                        <input type="hidden" name="id" value="<?= $f['id_producto'] ?>">
                        <button class="btn btn-sm btn-outline-danger">🗑</button>
                    </form>
                </td>
            </tr>
        <?php endwhile; ?>
        <?php if ($filas->num_rows === 0): ?>
            <tr><td colspan="9" class="text-center text-muted py-4">No hay productos.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<p class="small text-muted">Etiqueta roja = el stock llegó al mínimo configurado en cada producto.</p>
<?php include RUTA_INCLUDES . '/pie.php'; ?>
