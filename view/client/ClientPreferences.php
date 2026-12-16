<?php /* Escapar el mensaje antes de insertarlo en la alerta evita interpretar como HTML los valores que
   pueda citar. */
/* Separa las preferencias de catálogo de la medida del anillo, que puede quedar sin especificar. */ ?>
<div class="max-w-xl mx-auto">
    <h1 class="text-[26px] font-medium italic leading-tight mb-2">Preferències de compra</h1>
    <p class="text-sm text-muted mb-6">Personalitza com veus la botiga quan inicies sessió.</p>
    <?php if (!empty($error)): ?>
        <p role="alert" class="mb-4 text-colorPrimary"><?= htmlspecialchars($error) ?></p>
    <?php endif ?>
    <form method="post" class="space-y-6">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
        <section class="rounded-xl border border-card-line bg-white shadow-card p-6 space-y-4">
            <h2 class="font-medium text-colorPrimary"><i class="fa-solid fa-sliders mr-1" aria-hidden="true"></i> Catàleg</h2>
            <div>
                <label for="ordre" class="block text-sm font-medium mb-1">Ordena les joies per</label>
                <select id="ordre" name="ordre" class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm">
                    <?php foreach (SHOP_ORDERS as $key => [$title]): ?>
                        <option value="<?= $key ?>" <?= $user['ordre_botiga'] === $key ? 'selected' : '' ?>><?= $title ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div>
                <label for="quantitat" class="block text-sm font-medium mb-1">Joies per pàgina</label>
                <select id="quantitat" name="quantitat" class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm">
                    <?php foreach ([6,12,24] as $qty): ?>
                        <option <?= (int) $user['joies_pagina'] === $qty ? 'selected' : '' ?>><?= $qty ?></option>
                    <?php endforeach ?>
                </select>
            </div>
        </section>
        <section class="rounded-xl border border-card-line bg-white shadow-card p-6 space-y-4">
            <h2 class="font-medium text-colorPrimary"><i class="fa-solid fa-ring mr-1" aria-hidden="true"></i> La meva mida</h2>
        <div>
            <label for="diametre_anell" class="block text-sm font-medium mb-1">Diàmetre interior de l’anell</label>
            <select id="diametre_anell" name="diametre_anell" aria-describedby="size-help"
                class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink focus:border-colorPrimary">
                <option value="">Sense especificar</option>
                <?php foreach ($sizes as $size): ?>
                    <option value="<?= $size ?>" <?= ($user['diametre_anell'] ?? '') === $size ? 'selected' : '' ?>><?= str_replace('.', ',', $size) ?> mm</option>
                <?php endforeach ?>
            </select>
            <p id="size-help" class="mt-1 text-xs text-muted">Opcional. A la fitxa de cada anell amb mides podràs veure si hi ha la teva.</p>
        </div>
        </section>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="?action=shop" class="text-sm text-colorPrimary underline">Veure la botiga</a>
            <button type="submit" class="rounded-lg bg-colorPrimary px-5 py-3 text-sm font-medium text-white">Desar preferències</button>
        </div>
    </form>
</div>
