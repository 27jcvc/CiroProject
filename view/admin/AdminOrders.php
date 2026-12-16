<?php
/* El subtítulo usa total porque contar las filas de esta página solo daría el tamaño del bloque
   visible. */
// Listado administrativo de pedidos. El filtro de estado afecta tanto a las filas visibles como al número de páginas.
$currentPage = 'orders';
$adminPageTitle = 'Gestió de comandes';
$adminPageSubtitle = 'Total · ' . $total;
// El panel necesita el HTML de los pedidos antes de montar la página.
ob_start();
?>
<section class="rounded-xl border border-card-line bg-white shadow-card p-6">
    <form method="get" class="flex flex-wrap gap-3 mb-4">
        <input type="hidden" name="action" value="admin">
        <input type="hidden" name="admin_page" value="orders">
        <input class="rounded-lg border px-3 py-2" name="search" type="search" aria-label="Cerca" placeholder="Número de comanda o correu electrònic" value="<?= htmlspecialchars($search) ?>">
        <select name="status" aria-label="Estat" class="rounded-lg border px-3">
            <option value="">Tots els estats</option>
            <?php foreach ($statuses as $option): ?>
                <option <?= $status === $option ? 'selected' : '' ?>><?= htmlspecialchars($option) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="rounded-lg bg-colorPrimary text-white px-4 py-2">Cerca</button>
    </form>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-thead"><tr>
                <th scope="col" class="p-3">Comanda</th>
                <th scope="col" class="p-3">Client</th>
                <th scope="col" class="p-3">Data</th>
                <th scope="col" class="p-3">Total</th>
                <th scope="col" class="p-3">Estat</th>
            </tr></thead>
            <tbody>
            <?php foreach ($orders as $row): ?>
                <tr class="border-b">
                    <td class="p-3"><?= htmlspecialchars((string) ($row['id'] ?? '—')) ?></td>
                    <td class="p-3"><?= htmlspecialchars((string) ($row['usuari_nom'] ?? '—')) ?></td>
                    <td class="p-3"><?= htmlspecialchars((string) ($row['created_at'] ?? '—')) ?></td>
                    <td class="p-3"><?= \App\Helpers\Format::price($row['total']) ?></td>
                    <td class="p-3"><?= htmlspecialchars((string) ($row['estat'] ?? '—')) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$orders): ?>
                <tr><td class="p-3" colspan="5">Cap resultat</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
// Dibuja los enlaces de página con los filtros y el total calculados para este listado.
require __DIR__ . '/AdminPagination.php';
// El contenido queda listo para AdminLayout.
$adminContent = ob_get_clean();
// AdminLayout añade la navegación del panel.
require __DIR__ . '/AdminLayout.php';
