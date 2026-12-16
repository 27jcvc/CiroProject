<?php /* number_format agrupa las cifras de los contadores. Los importes se formatean aparte porque
   necesitan decimales y moneda. */
/* Los bloques de cifras y usuarios recientes se alimentan de las consultas de AdminDashboardModel. */ ?>

<!-- STATS CARDS -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
    <div class="bg-white border border-colorBorderDark rounded-xl p-6 shadow-sm">
        <h3 class="text-sm text-colorSubtitol mb-1">Total usuaris</h3>
        <p class="text-3xl font-bold text-colorTitol"><?= number_format($stats['users']) ?></p>
    </div>
    <div class="bg-white border border-colorBorderDark rounded-xl p-6 shadow-sm">
        <h3 class="text-sm text-colorSubtitol mb-1">Total productes</h3>
        <p class="text-3xl font-bold text-colorTitol"><?= number_format($stats['products']) ?></p>
    </div>
    <div class="bg-white border border-colorBorderDark rounded-xl p-6 shadow-sm">
        <h3 class="text-sm text-colorSubtitol mb-1">Comandes (total)</h3>
        <p class="text-3xl font-bold text-colorTitol"><?= number_format($stats['orders']) ?></p>
    </div>
    <div class="bg-white border border-colorBorderDark rounded-xl p-6 shadow-sm">
        <h3 class="text-sm text-colorSubtitol mb-1">Ingressos totals</h3>
        <p class="text-3xl font-bold text-colorTitol"><?= \App\Helpers\Format::price($stats['revenue']) ?></p>
    </div>
</div>

<!-- ACCIONS RÀPIDES -->
<div class="bg-white border border-colorBorderDark rounded-xl p-6 shadow-sm">
    <h2 class="text-lg font-medium text-colorTitol mb-4">Accions ràpides</h2>
    <div class="flex flex-wrap gap-4">
        <a href="index.php?action=admin&admin_page=products"
            class="bg-colorPrimary hover:bg-colorPrimary-hover text-white px-4 py-2 rounded-md text-sm transition-colors">
            Gestió de productes
        </a>
        <a href="index.php?action=admin&admin_page=clients"
            class="bg-colorPrimary hover:bg-colorPrimary-hover text-white px-4 py-2 rounded-md text-sm transition-colors">
            Gestió d'usuaris
        </a>
        <a href="index.php?action=admin&admin_page=orders"
            class="bg-colorPrimary hover:bg-colorPrimary-hover text-white px-4 py-2 rounded-md text-sm transition-colors">
            Comandes
        </a>
    </div>
</div>

<!-- TAULA: ÚLTIMS USUARIS REGISTRATS -->
<div class="bg-white border border-colorBorderDark rounded-xl shadow-sm overflow-hidden">
    <div class="p-4 border-b border-colorBorderDark flex justify-between items-center">
        <h2 class="text-lg font-medium text-colorTitol">Últims usuaris registrats</h2>
        <a href="index.php?action=admin&admin_page=clients" class="text-sm text-colorPrimary hover:underline">Veure
            tots</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-medium text-colorSubtitol uppercase tracking-wider">ID
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-colorSubtitol uppercase tracking-wider">Nom
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-colorSubtitol uppercase tracking-wider">
                        Correu electrònic</th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-colorSubtitol uppercase tracking-wider">Rol
                    </th>
                    <th class="px-4 py-3 text-left text-xs font-medium text-colorSubtitol uppercase tracking-wider">Data
                        registre</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-colorBorderDark">
                <?php if (empty($recentUsers)): ?>
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-colorSubtitol">No hi ha usuaris</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentUsers as $user): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-colorTitol"><?= (int) $user['id'] ?></td>
                            <td class="px-4 py-3 text-colorTitol"><?= htmlspecialchars($user['nom']) ?></td>
                            <td class="px-4 py-3 text-colorSubtitol"><?= htmlspecialchars($user['email']) ?></td>
                            <td class="px-4 py-3">
                                <span
                                    class="px-2 py-0.5 rounded text-xs <?= $user['rol'] === 'admin' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700' ?>">
                                    <?= $user['rol'] === 'admin' ? 'Administrador' : 'Usuari' ?>
                                </span>
                            </td>
<?php /* strtotime interpreta la fecha almacenada y date la presenta como día, mes y año. */ ?>
                            <td class="px-4 py-3 text-colorSubtitol"><?= date('d/m/Y', strtotime($user['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
