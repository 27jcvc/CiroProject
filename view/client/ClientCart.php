<?php /* El número de líneas de la cesta y el de unidades pueden diferir cuando se compran varias piezas
   del mismo artículo. */
/* Una fila por joya. La cantidad indica unidades y el precio unitario permite calcular el importe de esa fila. */ ?>

<!-- WELCOME SECTION -->
<section
    class="mb-8 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-colorPrimary px-6 py-4 text-colorFons"
    aria-label="Benvinguda">
    <div class="flex items-center gap-4">
        <span
<?php /* App\Helpers\Format identifica la clase que prepara el avatar. ::initials llama a su método
   estático sin crear un objeto. Por ejemplo, Ana Ruiz da AR. */ ?>
            class="flex size-11 items-center justify-center rounded-full bg-colorFons text-sm font-bold text-colorPrimary"><?= htmlspecialchars(\App\Helpers\Format::initials($userName)) ?></span>
        <div>
            <p class="text-2xl font-medium italic">Hola, <?= htmlspecialchars($userName) ?></p>
            <p class="text-[11px] text-colorFons/80">Tens <?= count($cartItems) ?> articles al carret</p>
        </div>
    </div>
    <div class="flex flex-wrap gap-3">
        <a href="index.php?action=shop"
            class="rounded-md bg-colorFons px-5 py-2.5 text-xs font-medium text-colorPrimary">Continuar comprant</a>
        <a href="index.php?action=client&client_page=favorites"
            class="rounded-md border border-colorFons/80 px-8 py-2.5 text-xs">Preferits</a>
        <a href="index.php?action=client&client_page=addresses"
            class="rounded-md border border-colorFons/80 px-8 py-2.5 text-xs">Adreces</a>
    </div>
</section>

<!-- CART CONTENT -->
<div class="grid gap-4 xl:grid-cols-[1fr_330px]">
    <!-- CART ITEMS -->
    <section class="min-h-[290px] rounded-xl border border-colorBorderDark bg-white shadow-card p-5"
        aria-label="Articles del carret">
        <?php if (empty($cartItems)): ?>
            <div class="text-center py-12">
                <span class="commerce-icon commerce-cart text-4xl text-muted mb-4" aria-hidden="true"></span>
                <h3 class="text-lg font-medium text-colorTitol mb-2">El teu carret està buit</h3>
                <p class="text-muted mb-6">Afegeix productes per continuar</p>
                <a href="index.php?action=shop"
                    class="inline-flex items-center gap-2 rounded-[10px] bg-colorPrimary px-5 py-3 text-sm font-medium text-white transition-colors hover:bg-colorPrimary-hover">
                    <span class="commerce-icon commerce-cart text-sm" aria-hidden="true"></span> Anar a la botiga
                </a>
            </div>
        <?php else: ?>
            <table class="w-full border-collapse">
                <thead>
                    <tr>
                        <th class="pb-2 text-left text-[9.5px] font-medium uppercase tracking-wide text-label">Article</th>
                        <th class="pb-2 text-left text-[9.5px] font-medium uppercase tracking-wide text-label">Quantitat
                        </th>
                        <th class="pb-2 text-left text-[9.5px] font-medium uppercase tracking-wide text-label">Preu</th>
                        <th class="pb-2 text-right text-[9.5px] font-medium uppercase tracking-wide text-label pr-4">
                            Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    <?php foreach ($cartItems as $item): ?>
                        <tr>
                            <td class="py-5">
                                <div class="flex gap-4">
                                    <?php if ($item['imatge']): ?>
                            <img class="size-[90px] shrink-0 rounded-xl object-cover"
                                src="<?= htmlspecialchars($item['imatge']) ?>"
                                alt="<?= htmlspecialchars(\App\Helpers\Format::catalogText($item['titol'])) ?>">
                                    <?php else: ?>
                                        <span
                                            class="size-[90px] shrink-0 rounded-xl bg-colorPrimary flex items-center justify-center"
                                            role="img" aria-label="<?= htmlspecialchars(\App\Helpers\Format::catalogText($item['titol'])) ?>">
                                            <i class="fa-solid fa-gem text-2xl text-colorFons/50"></i>
                                        </span>
                                    <?php endif; ?>
                                    <div class="pt-1">
                                        <p class="text-[13px] font-medium"><?= htmlspecialchars(\App\Helpers\Format::catalogText($item['titol'])) ?></p>
                                        <p class="mt-1 text-[11px] text-label">Ref.
<?php /* STR_PAD_LEFT coloca ceros a la izquierda hasta alcanzar cuatro caracteres. 23 pasa a 0023 y
   12345 se mantiene completo. */ ?>
                                            JOY-<?= str_pad($item['id'], 4, '0', STR_PAD_LEFT) ?></p>
                                        <a href="#" class="mt-1 inline-block text-[11px] text-colorPrimary hover:underline"
                                            data-action="remove" data-id="<?= $item['id'] ?>">Elimina</a>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="inline-flex items-center rounded-lg border border-field-line text-xs">
                                    <button type="button" data-qty="-1" data-id="<?= $item['id'] ?>" class="px-3 py-1.5"
                                        aria-label="Menys">−</button>
                                    <output class="w-7 text-center"><?= (int) $item['quantitat'] ?></output>
                                    <button type="button" data-qty="1" data-id="<?= $item['id'] ?>" class="px-3 py-1.5"
                                        aria-label="Més">+</button>
                                </div>
                            </td>
                            <td class="pr-4 text-[13px] font-medium"><?= \App\Helpers\Format::price($item['preu']) ?></td>
                            <td class="pr-4 text-right text-[13px] font-medium">
                                <?= \App\Helpers\Format::price($item['subtotal']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <!-- ORDER SUMMARY -->
    <aside class="rounded-xl border border-colorBorderDark bg-white shadow-card p-5 sticky top-24"
        aria-label="Resum de la comanda">
        <h2 class="text-sm font-semibold">Resum de la comanda</h2>
        <dl class="mt-4 space-y-2.5 text-xs">
            <div class="flex justify-between text-muted">
                <dt>Subtotal</dt>
                <dd class="text-ink"><?= \App\Helpers\Format::price($subtotal) ?></dd>
            </div>
            <div class="flex justify-between text-muted">
                <dt>Enviament</dt>
                <dd class="font-medium text-colorPrimary">Gratuït</dd>
            </div>
        </dl>
        <div class="mt-3 flex items-center justify-between border-t border-line pt-3 text-sm font-semibold">
            <span>Total</span>
            <span class="text-base"><?= \App\Helpers\Format::price($subtotal) ?></span>
        </div>
        <button type="button"
            class="inline-flex items-center justify-center gap-2 rounded-[10px] bg-colorPrimary px-5 py-3 text-sm font-medium text-white transition-colors hover:bg-colorPrimary-hover mt-4 w-full"
            data-action="checkout">
            <span class="commerce-icon commerce-cart text-sm" aria-hidden="true"></span> Finalitzar compra
        </button>
        <a href="index.php?action=shop"
            class="mt-3 flex h-[52px] w-full items-center justify-center rounded-xl border border-field-line bg-white text-sm font-medium hover:bg-panel">Continuar
            comprant</a>
        <p class="mt-5 pb-8 text-[13px] text-label">Pagament segur · Devolució en 30 dies</p>
    </aside>
</div>
