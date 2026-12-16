<?php
/* function_exists permite volver a cargar la vista en la misma petición sin declarar de nuevo las
   funciones de formato. */
// Historial de compras. El enlace de cada pedido permite abrir su desglose sin mostrar todas las líneas en este listado.
use App\Helpers\Format;

/**
 * Codi visible de la comanda.
 */
if (!function_exists('clientPanelOrderCode')) {
    /**
     * Formatea el identificador del pedido para el cliente.
     *
     * @param int $orderId ID del pedido.
     * @return string Código visible del pedido.
     */
    function clientPanelOrderCode(int $orderId): string
    {
        // STR_PAD_LEFT coloca ceros a la izquierda hasta alcanzar cuatro caracteres. 23 pasa a 0023 y
        // 12345 se mantiene completo.
        return '#ORD-' . str_pad((string) $orderId, 4, '0', STR_PAD_LEFT);
    }
}

/**
 * Data curta en català.
 */
if (!function_exists('clientPanelDate')) {
    /**
     * Convierte la fecha al formato del panel.
     *
     * @param string|null $date Fecha de origen o null si no está informada.
     * @return string Texto de fecha para la vista.
     */
    function clientPanelDate(?string $date): string
    {
        if (!$date) {
            return '—';
        }
        // strtotime convierte la fecha a segundos desde 1970. Si devuelve false mostramos un guion en
        // lugar de una fecha incorrecta.
        $timestamp = strtotime($date);
        if ($timestamp === false) {
            return '—';
        }
        $months = [1 => 'gen', 2 => 'feb', 3 => 'mar', 4 => 'abr', 5 => 'mai', 6 => 'jun',
            7 => 'jul', 8 => 'ago', 9 => 'set', 10 => 'oct', 11 => 'nov', 12 => 'des'];
        return date('d', $timestamp) . ' ' . $months[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp);
    }
}

/**
 * Etiqueta i colors d'estat.
 *
 * @return array{0:string,1:string}
 */
if (!function_exists('clientPanelStatus')) {
    /**
     * Asocia un estado de pedido a su presentación.
     *
     * @param string|null $estat Estado interno, por ejemplo enviat.
     * @return array Par [etiqueta, clases CSS].
     */
    function clientPanelStatus(?string $estat): array
    {
        return match ($estat) {
            'pendent' => ['Pendent', 'bg-chip-pend-bg text-chip-pend'],
            'confirmat' => ['Confirmada', 'bg-chip-sent-bg text-chip-sent'],
            'enviat' => ['Enviada', 'bg-chip-sent-bg text-chip-sent'],
            'entregat' => ['Lliurada', 'bg-chip-ok-bg text-chip-ok'],
            'cancel·lat' => ['Cancel·lada', 'bg-chip-off-bg text-muted'],
            // Si no hay una etiqueta prevista para este estado, mostramos su nombre con la primera letra en
            // mayúscula.
            default => [ucfirst((string) $estat), 'bg-chip-off-bg text-muted'],
        };
    }
}

$spentDeltaLabel = '0%';
if ($spentPrevMonth > 0) {
    $delta = (int) round((($spentThisMonth - $spentPrevMonth) / $spentPrevMonth) * 100);
    $spentDeltaLabel = ($delta > 0 ? '+' : '') . $delta . '%';
} elseif ($spentThisMonth > 0) {
    $spentDeltaLabel = '+' . number_format($spentThisMonth, 0, ',', '.') . ' €';
}

$ordersUrl = static function (int $targetPage) use ($search, $statusFilter): string {
    $params = ['action' => 'client', 'client_page' => 'orders'];
    if ($search !== '') {
        $params['q'] = $search;
    }
    if ($statusFilter !== 'all') {
        $params['estat'] = $statusFilter;
    }
    if ($targetPage > 1) {
        $params['page'] = $targetPage;
    }
    // El enlace de página incluye la búsqueda y el estado activos. http_build_query codifica los
    // valores para la URL.
    return 'index.php?' . http_build_query($params);
};

$filterUrl = static function (string $status) use ($search): string {
    $params = ['action' => 'client', 'client_page' => 'orders'];
    if ($search !== '') {
        $params['q'] = $search;
    }
    if ($status !== 'all') {
        $params['estat'] = $status;
    }
    // Al cambiar de estado, el enlace conserva la búsqueda y omite la página para volver al
    // inicio.
    return 'index.php?' . http_build_query($params);
};

$statusTabs = [
    'all' => 'Totes',
    'enviat' => 'Enviades',
    'entregat' => 'Lliurades',
    'cancel·lat' => 'Cancel·lades',
];

$pageLinks = [];
$windowStart = max(1, $page - 1);
$windowEnd = min($totalPages, $page + 1);
if ($windowStart > 1) {
    $pageLinks[] = 1;
    if ($windowStart > 2) {
        $pageLinks[] = null;
    }
}
for ($i = $windowStart; $i <= $windowEnd; $i++) {
    $pageLinks[] = $i;
}
if ($windowEnd < $totalPages) {
    if ($windowEnd < $totalPages - 1) {
        $pageLinks[] = null;
    }
    $pageLinks[] = $totalPages;
}

$addressLine = trim((string) ($primaryAddress['adreca'] ?? ''));
$addressMeta = trim((string) ($primaryAddress['codi_postal'] ?? '') . ' ' . (string) ($primaryAddress['ciutat'] ?? ''));
if ($addressMeta !== '' && !empty($primaryAddress['pais'])) {
    $addressMeta .= ', ' . $primaryAddress['pais'];
}
$paymentLabel = (string) ($primaryPayment['numero_masked'] ?? '');
if ($paymentLabel === '') {
    $paymentLabel = (string) ($primaryPayment['titular'] ?? '');
}
$paymentMeta = '';
if ($primaryPayment) {
    if (($primaryPayment['tipus'] ?? '') === 'targeta' && !empty($primaryPayment['expiracio'])) {
        // La caducidad se convierte a una marca de tiempo para que date muestre solo mes y año.
        $paymentMeta = 'Caduca ' . date('m/y', strtotime((string) $primaryPayment['expiracio']));
    } else {
        // Presentamos el tipo de pago con la inicial en mayúscula. El dato guardado conserva su valor
        // original.
        $paymentMeta = ucfirst((string) ($primaryPayment['tipus'] ?? ''));
    }
}
?>

<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div class="flex flex-col gap-1">
        <h1 class="text-[26px] font-medium italic leading-tight">Les meves comandes</h1>
        <p class="text-sm text-muted">Consulta l'estat de les teves comandes i gestiona el teu compte</p>
    </div>
    <a href="index.php?action=shop"
        class="inline-flex items-center rounded-lg bg-colorPrimary px-5 py-2.5 text-[13px] font-medium text-white transition-colors hover:bg-colorPrimary-hover">
        Tornar a la botiga
    </a>
</div>

<!-- STATS -->
<section class="mb-6 grid gap-4 sm:grid-cols-3" aria-label="Resum de comandes">
    <article class="flex min-h-[128px] flex-col gap-5 rounded-xl border border-card-line bg-white p-6 shadow-card">
        <p class="text-[13px] text-muted">Comandes totals</p>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-[24px] font-semibold leading-none"><?= $ordersCount ?></span>
            <span class="rounded-full bg-thead px-2.5 py-1 text-[11px] font-medium text-muted">+<?= $ordersThisMonth ?> aquest mes</span>
        </div>
    </article>
    <article class="flex min-h-[128px] flex-col gap-5 rounded-xl bg-colorPrimary p-6 text-white shadow-card">
        <p class="text-[13px] text-colorFons/90">En curs</p>
        <span class="text-[24px] font-semibold leading-none"><?= $inProgress ?></span>
    </article>
    <article class="flex min-h-[128px] flex-col gap-5 rounded-xl border border-card-line bg-white p-6 shadow-card">
        <p class="text-[13px] text-muted">Despesa acumulada</p>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <span class="text-[24px] font-semibold leading-none"><?= Format::price($totalSpent) ?></span>
            <span class="rounded-full bg-thead px-2.5 py-1 text-[11px] font-medium text-muted"><?= htmlspecialchars($spentDeltaLabel) ?></span>
        </div>
    </article>
</section>

<!-- SEARCH I FILTRES -->
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <form method="get" action="index.php" class="relative w-full sm:w-[300px]" role="search">
        <input type="hidden" name="action" value="client">
        <input type="hidden" name="client_page" value="orders">
        <?php if ($statusFilter !== 'all'): ?>
            <input type="hidden" name="estat" value="<?= htmlspecialchars($statusFilter) ?>">
        <?php endif; ?>
        <i class="fa-solid fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-[11px] text-label"
            aria-hidden="true"></i>
        <label for="orders-search" class="sr-only">Cercar a les meves comandes</label>
        <input type="search" id="orders-search" name="q" value="<?= htmlspecialchars($search) ?>"
            placeholder="Cerca a les meves comandes…"
            class="h-10 w-full rounded-full border border-field-line bg-white px-10 text-[13px] text-ink placeholder:text-label focus:border-colorPrimary focus:outline-none focus:ring-2 focus:ring-colorPrimary/20">
    </form>

    <nav class="flex flex-wrap gap-2 text-[12px] font-medium" aria-label="Filtrar comandes per estat">
        <?php foreach ($statusTabs as $statusKey => $statusLabel): ?>
            <?php if ($statusFilter === $statusKey): ?>
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-colorPrimary px-4 py-1.5 text-white"
                    aria-current="page">
                    <i class="fa-solid fa-check text-[9px]" aria-hidden="true"></i><?= $statusLabel ?>
                </span>
            <?php else: ?>
                <a href="<?= htmlspecialchars($filterUrl($statusKey)) ?>"
                    class="rounded-full border border-card-line bg-white px-4 py-1.5 text-colorPrimary transition-colors hover:bg-panel"><?= $statusLabel ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
</div>

<!-- TAULA DE COMANDES -->
<section class="rounded-xl border border-card-line bg-white p-5 shadow-card" aria-label="Últimes comandes">
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-sm font-semibold">Últimes comandes</h2>
        <?php if ($search !== '' || $statusFilter !== 'all'): ?>
            <a href="index.php?action=client&client_page=orders"
                class="text-[12px] font-medium text-colorPrimary hover:underline">Neteja els filtres</a>
        <?php else: ?>
            <span class="text-[12px] text-label">Mostrant <?= $shownFrom ?>–<?= $shownTo ?> de <?= $total ?></span>
        <?php endif; ?>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[680px] border-collapse text-left">
            <thead>
                <tr class="bg-thead text-[9.5px] uppercase tracking-[.6px] text-label">
                    <th class="rounded-l-md py-2 pl-3 pr-3 font-medium">Comanda</th>
                    <th class="py-2 pr-3 font-medium">Articles</th>
                    <th class="py-2 pr-3 font-medium">Data</th>
                    <th class="py-2 pr-3 font-medium">Total</th>
                    <th class="rounded-r-md py-2 pr-3 font-medium">Estat</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line text-[13px]">
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="5" class="px-4 py-14 text-center">
                            <i class="fa-solid fa-box-open mb-3 text-3xl text-label" aria-hidden="true"></i>
                            <?php if ($ordersCount === 0): ?>
                                <p class="text-base font-medium text-ink">Encara no tens cap comanda</p>
                                <p class="mt-1 text-sm text-muted">Quan facis una compra, la veuràs aquí.</p>
                                <a href="index.php?action=shop"
                                    class="mt-4 inline-flex items-center gap-2 rounded-lg bg-colorPrimary px-5 py-2.5 text-[13px] font-medium text-white transition-colors hover:bg-colorPrimary-hover">
                                    <span class="commerce-icon commerce-cart text-xs" aria-hidden="true"></span> Anar a la botiga
                                </a>
                            <?php else: ?>
                                <p class="text-base font-medium text-ink">No hi ha comandes que coincideixin</p>
                                <p class="mt-1 text-sm text-muted">Prova un altre text de cerca o un altre estat.</p>
                                <a href="index.php?action=client&client_page=orders"
                                    class="mt-4 inline-flex items-center gap-2 rounded-lg border border-colorPrimary px-5 py-2.5 text-[13px] font-medium text-colorPrimary transition-colors hover:bg-panel">Veure totes les comandes</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <?php [$statusLabel, $statusClasses] = clientPanelStatus($order['estat'] ?? null); ?>
                        <tr class="h-[72px] transition-colors hover:bg-panel/50">
                            <td class="py-3 pl-3 pr-3">
                                <a href="index.php?action=client&client_page=order_detail&id=<?= (int) $order['id'] ?>"
                                    class="font-medium text-colorPrimary hover:underline">
                                    <?= clientPanelOrderCode((int) $order['id']) ?>
                                </a>
                            </td>
                            <td class="py-3 pr-3">
                                <div class="flex items-center gap-3">
                                    <?php if (!empty($order['first_image'])): ?>
                                        <img src="<?= htmlspecialchars((string) $order['first_image']) ?>" alt=""
                                            class="size-[30px] shrink-0 rounded-md border border-card-line object-cover"
                                            loading="lazy">
                                    <?php else: ?>
                                        <span class="flex size-[30px] shrink-0 items-center justify-center rounded-md bg-thumb text-[10px] text-label"
                                            aria-hidden="true"><i class="fa-solid fa-gem"></i></span>
                                    <?php endif; ?>
                                    <div class="min-w-0">
                                        <p class="max-w-[240px] truncate text-xs text-muted">
                                            <?= htmlspecialchars((string) (\App\Helpers\Format::catalogText($order['first_item'] ?? 'Sense articles'))) ?>
                                        </p>
                                        <p class="text-[10px] text-label"><?= (int) ($order['articles_count'] ?? 0) ?> article<?= (int) ($order['articles_count'] ?? 0) === 1 ? '' : 's' ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 pr-3 text-xs text-muted"><?= clientPanelDate($order['created_at'] ?? null) ?></td>
                            <td class="py-3 pr-3 text-xs font-semibold"><?= Format::price($order['total'] ?? 0) ?></td>
                            <td class="py-3 pr-3">
                                <span class="inline-flex rounded-full px-3 py-[5px] text-[11px] font-medium <?= $statusClasses ?>">
                                    <?= $statusLabel ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total > 0): ?>
        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
            <p class="text-[11px] text-label">Mostrant <?= $shownFrom ?>–<?= $shownTo ?> de <?= $total ?> comandes</p>
            <nav class="flex flex-wrap items-center gap-1.5" aria-label="Paginació de comandes">
                <?php if ($page > 1): ?>
                    <a href="<?= htmlspecialchars($ordersUrl($page - 1)) ?>" rel="prev"
                        class="inline-flex items-center gap-1.5 rounded-md border border-colorPrimary px-3 py-1.5 text-[13px] text-colorPrimary transition-colors hover:bg-colorPrimary hover:text-white">
                        <i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i> Anterior
                    </a>
                <?php else: ?>
                    <span
                        class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-md border border-field-line px-3 py-1.5 text-[13px] text-label/60">
                        <i class="fa-solid fa-arrow-left text-[10px]" aria-hidden="true"></i> Anterior
                    </span>
                <?php endif; ?>

                <?php foreach ($pageLinks as $pageLink): ?>
                    <?php if ($pageLink === null): ?>
                        <span class="flex size-8 items-center justify-center text-sm text-label" aria-hidden="true">…</span>
                    <?php elseif ($pageLink === $page): ?>
                        <span aria-current="page"
                            class="flex size-8 items-center justify-center rounded-md bg-colorPrimary text-sm font-medium text-white ring-2 ring-colorPrimary ring-offset-2 ring-offset-white"><?= $pageLink ?></span>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars($ordersUrl((int) $pageLink)) ?>"
                            class="flex size-8 items-center justify-center rounded-md bg-colorPrimary text-sm text-white transition-colors hover:bg-colorPrimary-hover"
                            aria-label="Anar a la pàgina <?= (int) $pageLink ?>"><?= (int) $pageLink ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="<?= htmlspecialchars($ordersUrl($page + 1)) ?>" rel="next"
                        class="inline-flex items-center gap-1.5 rounded-md bg-colorPrimary px-3 py-1.5 text-[13px] text-white transition-colors hover:bg-colorPrimary-hover">
                        Següent <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                    </a>
                <?php else: ?>
                    <span
                        class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-md bg-colorPrimary/60 px-3 py-1.5 text-[13px] text-white/70">
                        Següent <i class="fa-solid fa-arrow-right text-[10px]" aria-hidden="true"></i>
                    </span>
                <?php endif; ?>
            </nav>
        </div>
    <?php endif; ?>
</section>

<!-- ADREÇA I PAGAMENT -->
<section class="mt-6 grid gap-4 sm:grid-cols-2" aria-label="Dades del compte">
    <article class="rounded-xl border border-card-line bg-white p-5 shadow-card">
        <h2 class="text-[10px] uppercase tracking-[.12em] text-label">Adreça d'enviament</h2>
        <?php if ($primaryAddress): ?>
            <p class="mt-2 text-[13px] font-medium"><?= htmlspecialchars($addressLine) ?></p>
            <p class="mt-1 text-xs text-muted"><?= htmlspecialchars($addressMeta) ?></p>
        <?php else: ?>
            <p class="mt-2 text-[13px] text-muted">Encara no tens cap adreça guardada.</p>
        <?php endif; ?>
        <a href="index.php?action=client&client_page=addresses"
            class="mt-3 inline-block text-[12px] font-medium text-colorPrimary hover:underline"><?= $primaryAddress ? 'Canviar' : 'Afegir adreça' ?></a>
    </article>

    <article class="rounded-xl border border-card-line bg-white p-5 shadow-card">
        <h2 class="text-[10px] uppercase tracking-[.12em] text-label">Mètode de pagament</h2>
        <?php if ($primaryPayment): ?>
            <p class="mt-2 text-[13px] font-medium"><?= htmlspecialchars($paymentLabel) ?></p>
            <p class="mt-1 text-xs text-muted"><?= htmlspecialchars($paymentMeta) ?></p>
        <?php else: ?>
            <p class="mt-2 text-[13px] text-muted">Encara no tens cap mètode de pagament guardat.</p>
        <?php endif; ?>
        <a href="index.php?action=client&client_page=payments"
            class="mt-3 inline-block text-[12px] font-medium text-colorPrimary hover:underline"><?= $primaryPayment ? 'Canviar' : 'Afegir mètode' ?></a>
    </article>
</section>
