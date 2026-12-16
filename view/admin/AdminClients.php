<?php
/* ob_start permite preparar el listado antes de incluir el layout, que debe imprimir la cabecera
   por delante de la tabla. */
// Tabla de clientes del administrador. Esta plantilla presenta los datos preparados por ClientsController y el layout aporta la navegación.
$currentPage = 'clients';
$adminPageTitle = 'Clients';
$adminPageSubtitle = 'Total · ' . $total;
// El panel necesita el HTML de el listado de clientes antes de montar la página.
ob_start();
?>
<section class="rounded-xl border border-card-line bg-white shadow-card p-6">
    <form method="get" class="flex flex-wrap gap-3 mb-4">
        <input type="hidden" name="action" value="admin">
        <input type="hidden" name="admin_page" value="clients">
        <input class="rounded-lg border px-3 py-2" name="search" type="search" aria-label="Cerca" placeholder="Nom o correu electrònic" value="<?= htmlspecialchars($search) ?>">
        <button class="rounded-lg bg-colorPrimary text-white px-4 py-2">Cerca</button>
    </form>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-thead"><tr>
                <th scope="col" class="p-3">Client</th>
                <th scope="col" class="p-3">Correu electrònic</th>
                <th scope="col" class="p-3">Registre</th>
            </tr></thead>
            <tbody>
            <?php foreach ($users as $row): ?>
                <tr class="border-b">
                    <td class="p-3"><?= htmlspecialchars((string) ($row['nom'] ?? '—')) ?></td>
                    <td class="p-3"><?= htmlspecialchars((string) ($row['email'] ?? '—')) ?></td>
                    <td class="p-3"><?= htmlspecialchars((string) ($row['created_at'] ?? '—')) ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$users): ?>
                <tr><td class="p-3" colspan="3">Cap resultat</td></tr>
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
