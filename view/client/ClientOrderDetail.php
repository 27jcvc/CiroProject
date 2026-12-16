<?php
/* El mapa de estados distingue entre un pedido sin estado, que se trata como pendiente, y un
   código desconocido. */
// Desglose de una sola compra. Relaciona los datos del pedido con sus artículos para explicar el importe al cliente.
if (!$order) {
    echo '<div class="text-center py-12 text-muted">Comanda no trobada</div>';
    return;
}

$statusLabels = [
    'pendent' => ['label' => 'Pendent', 'class' => 'bg-yellow-100 text-yellow-700'],
    'confirmat' => ['label' => 'Confirmat', 'class' => 'bg-blue-100 text-blue-700'],
    'enviat' => ['label' => 'Enviat', 'class' => 'bg-purple-100 text-purple-700'],
    'entregat' => ['label' => 'Entregat', 'class' => 'bg-green-100 text-green-700'],
    'cancel·lat' => ['label' => 'Cancel·lat', 'class' => 'bg-red-100 text-red-700'],
];

$statusInfo = $statusLabels[$order['estat'] ?? 'pendent'] ?? ['label' => 'Desconegut', 'class' => 'bg-gray-100 text-gray-700'];
?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div class="flex flex-col gap-1">
        <h1 class="text-[26px] font-medium italic leading-tight">Comanda #<?= (int) $order['id'] ?></h1>
<?php /* strtotime interpreta la fecha de creación de la compra y date la presenta con el formato de
   la ficha. */ ?>
        <p class="text-sm text-muted">Realitzada el <?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></p>
    </div>
    <a href="index.php?action=client&client_page=orders" class="text-sm text-colorPrimary hover:underline">← Tornar a
        comandes</a>
</div>

<!-- ORDER HEADER -->
<section class="mb-8 rounded-xl border border-colorBorderDark bg-white shadow-card p-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-col gap-1">
            <h2 class="text-lg font-medium text-colorTitol">Resum de la comanda</h2>
            <p class="text-sm text-muted">#<?= (int) $order['id'] ?> ·
                <?= date('d/m/Y', strtotime($order['created_at'])) ?></p>
        </div>
        <div class="flex items-center gap-4">
            <span class="px-3 py-1 rounded-full text-xs font-medium <?= $statusInfo['class'] ?>">
                <?= $statusInfo['label'] ?>
            </span>
        </div>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4 text-sm">
        <div class="bg-gray-50 rounded-lg p-4">
            <p class="text-muted mb-1">Mètode de pagament</p>
            <p class="font-medium"><?= htmlspecialchars($order['metode_pagament'] ?? 'Targeta') ?></p>
        </div>
        <div class="bg-gray-50 rounded-lg p-4">
            <p class="text-muted mb-1">Adreça d'enviament</p>
            <!-- FIX: la columna real de pedidos es "adreca_enviament" (sin acento); con "adreça_enviament" siempre se mostraba "—". -->
            <p class="font-medium"><?= htmlspecialchars($order['adreca_enviament'] ?? '—') ?></p>
        </div>
        <div class="bg-gray-50 rounded-lg p-4">
            <p class="text-muted mb-1">Mètode d'enviament</p>
            <p class="font-medium"><?= htmlspecialchars($order['metode_enviament'] ?? 'Estàndard') ?></p>
        </div>
        <div class="bg-gray-50 rounded-lg p-4">
            <p class="text-muted mb-1">Número de seguiment</p>
            <p class="font-medium"><?= htmlspecialchars($order['tracking_number'] ?? '—') ?></p>
        </div>
    </div>
</section>

<!-- ORDER ITEMS -->
<section class="rounded-xl border border-colorBorderDark bg-white shadow-card overflow-hidden">
    <table class="w-full border-collapse">
        <thead class="bg-thead">
            <tr>
                <th
                    class="first:rounded-l-md last:rounded-r-md px-3 py-2 text-left text-[10.5px] font-medium uppercase tracking-[.6px] text-label">
                    Producte</th>
                <th
                    class="first:rounded-l-md last:rounded-r-md px-3 py-2 text-left text-[10.5px] font-medium uppercase tracking-[.6px] text-label">
                    Preu unitari</th>
                <th
                    class="first:rounded-l-md last:rounded-r-md px-3 py-2 text-left text-[10.5px] font-medium uppercase tracking-[.6px] text-label">
                    Quantitat</th>
                <th
                    class="first:rounded-l-md last:rounded-r-md px-3 py-2 text-left text-[10.5px] font-medium uppercase tracking-[.6px] text-label">
                    Subtotal</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-line">
            <?php if (empty($items)): ?>
                <tr>
                    <td colspan="4" class="px-3 py-8 text-center text-muted">No hi ha articles</td>
                </tr>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td class="px-3 py-4">
                            <div class="flex items-center gap-3">
                                <?php if ($item['imatge']): ?>
                                    <img src="<?= htmlspecialchars($item['imatge']) ?>" alt=""
                                        class="size-16 rounded-lg object-cover">
                                <?php else: ?>
                                    <div
                                        class="size-16 rounded-lg bg-colorPrimary flex items-center justify-center text-colorFons/50">
                                        <i class="fa-solid fa-gem text-xl"></i>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <p class="font-medium text-[13px]"><?= htmlspecialchars(\App\Helpers\Format::catalogText($item['titol'] ?? 'Producte')) ?></p>
                                    <p class="text-[11px] text-muted">Ref. <?= htmlspecialchars($item['article_ref'] ?? '—') ?>
                                    </p>
                                </div>
                            </div>
                        </td>
                        <td class="px-3 py-4 text-[13px] font-medium">
                            <?= \App\Helpers\Format::price($item['preu_unitari'] ?? 0) ?></td>
                        <td class="px-3 py-4 text-[13px] text-muted"><?= (int) ($item['quantitat'] ?? 1) ?></td>
                        <td class="px-3 py-4 text-[13px] font-medium">
                            <?= \App\Helpers\Format::price($item['lineTotal']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</section>

<!-- ORDER SUMMARY -->
<section class="mt-6 rounded-xl border border-colorBorderDark bg-white shadow-card p-6">
    <h3 class="text-lg font-semibold mb-4">Resum econòmic</h3>
    <dl class="space-y-3 text-sm">
        <div class="flex justify-between">
            <dt class="text-muted">Subtotal</dt>
            <dd class="font-medium"><?= \App\Helpers\Format::price($order['subtotal'] ?? $order['total']) ?></dd>
        </div>
        <div class="flex justify-between">
            <dt class="text-muted">Enviament</dt>
            <dd class="font-medium text-colorPrimary"><?= \App\Helpers\Format::price($order['cost_enviament'] ?? 0) ?>
            </dd>
        </div>
        <?php if (($order['descompte'] ?? 0) > 0): ?>
            <div class="flex justify-between">
                <dt class="text-muted">Descompte</dt>
                <dd class="font-medium text-green-600">-<?= \App\Helpers\Format::price($order['descompte']) ?></dd>
            </div>
        <?php endif; ?>
        <div class="flex justify-between border-t border-line pt-3 text-base font-semibold">
            <dt>Total</dt>
            <dd><?= \App\Helpers\Format::price($order['total'] ?? 0) ?></dd>
        </div>
    </dl>
</section>

<!-- TIMELINE -->
<section class="mt-6 rounded-xl border border-colorBorderDark bg-white shadow-card p-6">
    <h3 class="text-lg font-semibold mb-4">Historial d'estats</h3>
    <div class="relative pl-4 border-l-2 border-colorBorderDark">
        <div class="mb-6 relative">
            <div class="absolute left-[-11px] top-1 size-4 rounded-full bg-green-500"></div>
            <p class="text-sm font-medium">Comanda realitzada</p>
<?php /* Cada paso del pedido usa su propia fecha. strtotime la convierte y date muestra el día y la
   hora del evento. */ ?>
            <p class="text-xs text-muted"><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></p>
        </div>
        <?php if (($order['estat'] ?? '') !== 'pendent'): ?>
            <div class="mb-6 relative">
                <div class="absolute left-[-11px] top-1 size-4 rounded-full bg-blue-500"></div>
                <p class="text-sm font-medium">Comanda confirmada</p>
                <p class="text-xs text-muted">
                    <?= $order['confirmed_at'] ? date('d/m/Y H:i', strtotime($order['confirmed_at'])) : '—' ?></p>
            </div>
        <?php endif; ?>
        <?php if (in_array($order['estat'] ?? '', ['enviat', 'entregat'])): ?>
            <div class="mb-6 relative">
                <div class="absolute left-[-11px] top-1 size-4 rounded-full bg-purple-500"></div>
                <p class="text-sm font-medium">Enviada</p>
                <p class="text-xs text-muted">
                    <?= $order['shipped_at'] ? date('d/m/Y H:i', strtotime($order['shipped_at'])) : '—' ?></p>
            </div>
        <?php endif; ?>
        <?php if (($order['estat'] ?? '') === 'entregat'): ?>
            <div class="relative">
                <div class="absolute left-[-11px] top-1 size-4 rounded-full bg-green-500"></div>
                <p class="text-sm font-medium">Entregada</p>
                <p class="text-xs text-muted">
                    <?= $order['delivered_at'] ? date('d/m/Y H:i', strtotime($order['delivered_at'])) : '—' ?></p>
            </div>
        <?php endif; ?>
        <?php if (($order['estat'] ?? '') === 'cancel·lat'): ?>
            <div class="relative">
                <div class="absolute left-[-11px] top-1 size-4 rounded-full bg-red-500"></div>
                <p class="text-sm font-medium">Cancel·lada</p>
                <p class="text-xs text-muted">
                    <?= $order['cancelled_at'] ? date('d/m/Y H:i', strtotime($order['cancelled_at'])) : '—' ?></p>
            </div>
        <?php endif; ?>
    </div>
</section>
