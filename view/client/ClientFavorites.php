<?php
/* La comparación estricta con 1 selecciona el singular. El controlador debe entregar el contador
   como entero. */
// Presenta las joyas que la cuenta ha guardado para consultar más adelante. Guardar una joya no reserva unidades de stock.
use App\Helpers\Format;
?>

<div class="mb-6 flex flex-wrap items-start justify-between gap-4">
    <div class="flex flex-col gap-1">
        <h1 class="text-[26px] font-medium italic leading-tight">Llista de preferits</h1>
        <p class="text-sm text-muted"><?= $favoritesCount ?> article<?= $favoritesCount === 1 ? '' : 's' ?> guardat<?= $favoritesCount === 1 ? '' : 's' ?></p>
    </div>

    <?php if ($favoritesCount > 0): ?>
        <form method="post" action="index.php?action=client&client_page=favorites">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
            <input type="hidden" name="fav_action" value="add_all">
            <button type="submit"
                class="inline-flex items-center gap-2 rounded-lg border border-card-line bg-white px-5 py-2.5 text-xs font-medium text-colorPrimary shadow-card transition-colors hover:bg-panel">
                <span class="commerce-icon commerce-cart text-[10px]" aria-hidden="true"></span>
                Afegir-ho tot a la cistella
            </button>
        </form>
    <?php endif; ?>
</div>

<?php if ($favoritesCount === 0): ?>
    <div class="rounded-xl border border-card-line bg-white px-6 py-16 text-center shadow-card">
        <span class="commerce-icon commerce-heart mb-4 text-4xl text-label" aria-hidden="true"></span>
        <h2 class="text-lg font-medium text-ink">Encara no tens preferits</h2>
        <p class="mx-auto mt-2 max-w-md text-sm text-muted">Marca amb un cor els articles que t'agradin i els tindràs guardats aquí per comprar-los més endavant.</p>
        <a href="index.php?action=shop"
            class="mt-6 inline-flex items-center gap-2 rounded-lg bg-colorPrimary px-5 py-3 text-sm font-medium text-white transition-colors hover:bg-colorPrimary-hover">
            <i class="fa-solid fa-gem text-xs" aria-hidden="true"></i> Descobrir productes
        </a>
    </div>
<?php else: ?>
    <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" aria-label="Articles preferits">
        <?php foreach ($favorites as $product): ?>
            <?php
            $productId = (int) $product['id'];
            $productTitle = (string) (\App\Helpers\Format::catalogText($product['titol'] ?? 'Producte'));
            ?>
            <article class="flex flex-col rounded-xl border border-card-line bg-white p-2.5 shadow-card">
                <div class="relative aspect-[4/3] overflow-hidden rounded-lg bg-thumb">
                    <?php if (!empty($product['imatge'])): ?>
                        <img src="<?= htmlspecialchars((string) $product['imatge']) ?>"
                            alt="<?= htmlspecialchars($productTitle) ?>"
                            class="h-full w-full object-cover" loading="lazy">
                    <?php else: ?>
                        <div class="flex h-full w-full items-center justify-center text-label" aria-hidden="true">
                            <i class="fa-solid fa-gem text-4xl"></i>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="index.php?action=client&client_page=favorites"
                        class="absolute right-2 top-2">
                        <input type="hidden" name="csrf_token"
                            value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="fav_action" value="remove">
                        <input type="hidden" name="article_id" value="<?= $productId ?>">
                        <button type="submit" data-fav aria-pressed="true"
                            aria-label="Treure de preferits: <?= htmlspecialchars($productTitle) ?>"
                            class="flex size-8 items-center justify-center rounded-full bg-white text-xs text-colorPrimary shadow-sm transition-transform hover:scale-105 focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2">
                            <span class="commerce-icon commerce-heart" aria-hidden="true"></span>
                        </button>
                    </form>
                </div>

                <h2 class="mt-3 line-clamp-2 min-h-[2.4rem] text-[13px] font-semibold leading-snug">
                    <a href="?action=shop&amp;id=<?= $productId ?>"><?= htmlspecialchars($productTitle) ?></a></h2>
                <p class="mt-1 text-xs text-colorPrimary"><?= Format::price($product['preu'] ?? 0) ?></p>

                <form method="post" action="index.php?action=client&client_page=favorites" class="mt-3">
                    <input type="hidden" name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken) ?>">
                    <input type="hidden" name="fav_action" value="add">
                    <input type="hidden" name="article_id" value="<?= $productId ?>">
                    <button type="submit" data-add <?= $product['stock'] < 1 ? 'disabled' : '' ?>
                        aria-label="Afegir a la cistella: <?= htmlspecialchars($productTitle) ?>"
                        class="flex h-9 w-full items-center justify-center gap-2 rounded-lg bg-colorPrimary text-xs font-medium text-white transition-colors hover:bg-colorPrimary-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2">
                        <span class="commerce-icon commerce-cart text-[10px]" aria-hidden="true"></span>
                        <?= $product['stock'] > 0 ? 'Afegir a la cistella' : 'Sense estoc' ?>
                    </button>
                </form>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>
