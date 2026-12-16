<?php /* Alta y edición comparten formulario. La acción decide qué título mostrar y si hay datos
   anteriores que recuperar. */
/* Las acciones de cada formulario identifican la dirección. pages.js pide confirmación antes de enviar el borrado. */ ?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div class="flex flex-col gap-1">
        <h1 class="text-[26px] font-medium italic leading-tight">Les meves adreces</h1>
        <p class="text-sm text-muted">Gestiona les adreces d'enviament i facturació</p>
    </div>
    <a href="?action=client&client_page=addresses&addr_action=create"
        class="rounded-md bg-colorPrimary px-5 py-2 text-sm font-medium text-white transition-colors hover:bg-colorPrimary-hover">
        <i class="fa-solid fa-plus mr-1"></i> Nova adreça
    </a>
</div>

<?php if ($action === 'create' || $action === 'edit'): ?>
    <!-- ADDRESS FORM -->
    <div class="max-w-xl mx-auto">
        <h2 class="text-[26px] font-medium italic leading-tight mb-6">
            <?= $action === 'create' ? 'Nova adreça' : 'Edita adreça' ?></h2>

        <form method="post" class="space-y-6">
            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($csrfToken) ?>">

            <div class="rounded-xl border border-card-line bg-white shadow-card p-6">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="nom" class="block text-sm font-medium mb-1">Nom *</label>
                        <input type="text" id="nom" name="nom" required
                            value="<?= htmlspecialchars($editAddress['nom'] ?? '') ?>"
                            class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
                    </div>
                    <div>
                        <label for="cognoms" class="block text-sm font-medium mb-1">Cognoms</label>
                        <input type="text" id="cognoms" name="cognoms"
                            value="<?= htmlspecialchars($editAddress['cognoms'] ?? '') ?>"
                            class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="adreca" class="block text-sm font-medium mb-1">Adreça *</label>
                    <input type="text" id="adreca" name="adreca" required
                        value="<?= htmlspecialchars($editAddress['adreca'] ?? '') ?>"
                        class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="ciutat" class="block text-sm font-medium mb-1">Ciutat *</label>
                        <input type="text" id="ciutat" name="ciutat" required
                            value="<?= htmlspecialchars($editAddress['ciutat'] ?? '') ?>"
                            class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
                    </div>
                    <div>
                        <label for="codi_postal" class="block text-sm font-medium mb-1">Codi postal *</label>
                        <input type="text" id="codi_postal" name="codi_postal" required maxlength="5"
                            value="<?= htmlspecialchars($editAddress['codi_postal'] ?? '') ?>"
                            class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="provincia" class="block text-sm font-medium mb-1">Província</label>
                        <input type="text" id="provincia" name="provincia"
                            value="<?= htmlspecialchars($editAddress['provincia'] ?? '') ?>"
                            class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
                    </div>
                    <div>
                        <label for="pais" class="block text-sm font-medium mb-1">País</label>
                        <input type="text" id="pais" name="pais"
                            value="<?= htmlspecialchars($editAddress['pais'] ?? 'Espanya') ?>"
                            class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
                    </div>
                </div>

                <div>
                    <label for="telefon" class="block text-sm font-medium mb-1">Telèfon</label>
                    <input type="tel" id="telefon" name="telefon"
                        value="<?= htmlspecialchars($editAddress['telefon'] ?? $defaultPhone ?? '') ?>"
                        class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
                </div>

                <div class="flex items-center gap-2">
                    <input type="checkbox" id="es_principal" name="es_principal" <?= ($editAddress['es_principal'] ?? false) ? 'checked' : '' ?>
                        class="w-4 h-4 text-colorPrimary border-field-line rounded focus:ring-colorPrimary">
                    <label for="es_principal" class="text-sm text-ink">Marcar com adreça principal</label>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-line">
                <a href="index.php?action=client&client_page=addresses"
                    class="rounded-lg border border-field-line bg-white px-5 py-2.5 text-sm font-medium text-ink transition-colors hover:bg-panel">Cancel·lar</a>
                <button type="submit"
                    class="rounded-[10px] bg-colorPrimary px-5 py-3 text-sm font-medium text-white transition-colors hover:bg-colorPrimary-hover"><?= $action === 'create' ? 'Crear adreça' : 'Actualitzar' ?></button>
            </div>
        </form>
    </div>

<?php else: ?>
    <!-- ADDRESSES LIST -->
    <section class="rounded-xl border border-colorBorderDark bg-white shadow-card overflow-hidden">
        <?php if (empty($addresses)): ?>
            <div class="text-center py-12">
                <i class="fa-solid fa-location-dot text-3xl text-muted mb-3" aria-hidden="true"></i>
                <h3 class="text-lg font-medium text-colorTitol mb-2">No tens cap adreça</h3>
                <p class="text-muted mb-6">Afegeix la teva primera adreça per agilitzar les compres</p>
                <a href="?action=client&client_page=addresses&addr_action=create"
                    class="inline-flex items-center gap-2 rounded-[10px] bg-colorPrimary px-5 py-3 text-sm font-medium text-white transition-colors hover:bg-colorPrimary-hover">
                    <i class="fa-solid fa-plus text-sm"></i> Afegir adreça
                </a>
            </div>
        <?php else: ?>
            <div class="grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($addresses as $address): ?>
                    <article class="rounded-xl border border-card-line bg-white shadow-card p-5 relative">
                        <?php if ($address['es_principal']): ?>
                            <span
                                class="absolute -top-2 -right-2 inline-flex items-center gap-1 rounded-full bg-colorPrimary px-2 py-0.5 text-[10px] font-semibold text-colorFons">
                                <i class="fa-solid fa-star text-[8px]"></i> Principal
                            </span>
                        <?php endif; ?>

                        <p class="font-medium text-colorTitol"><?= htmlspecialchars($address['nom']) ?>
                            <?= htmlspecialchars($address['cognoms']) ?></p>
                        <p class="text-sm text-muted mt-1"><?= htmlspecialchars($address['adreca']) ?></p>
                        <p class="text-sm text-muted"><?= htmlspecialchars($address['codi_postal']) ?>
                            <?= htmlspecialchars($address['ciutat']) ?>, <?= htmlspecialchars($address['provincia']) ?></p>
                        <p class="text-sm text-muted"><?= htmlspecialchars($address['pais']) ?></p>
                        <?php if ($address['telefon']): ?>
                            <p class="text-sm text-muted mt-1"><i
                                    class="fa-solid fa-phone mr-1"></i><?= htmlspecialchars($address['telefon']) ?></p>
                        <?php endif; ?>

                        <div class="mt-4 flex gap-2 pt-4 border-t border-line">
                            <a href="?action=client&client_page=addresses&addr_action=edit&id=<?= (int) $address['id'] ?>"
                                class="flex-1 inline-flex items-center justify-center gap-1 rounded-lg border border-field-line bg-white px-3 py-2 text-[11px] text-ink transition-colors hover:bg-panel">Edita</a>
                            <form method="post" action="?action=client&client_page=addresses&addr_action=delete&id=<?= (int) $address['id'] ?>" class="flex-1"
                            data-confirm="Elimina aquesta adreça?">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-1 rounded-lg border border-field-line bg-white px-3 py-2 text-[11px] text-colorPrimary transition-colors hover:bg-panel">Elimina</button>
                            </form>
                            <?php if (!$address['es_principal']): ?>
                                <a href="?action=client&client_page=addresses&addr_action=set_primary&id=<?= (int) $address['id'] ?>"
                                    class="flex-1 inline-flex items-center justify-center gap-1 rounded-lg border border-field-line bg-white px-3 py-2 text-[11px] text-colorPrimary transition-colors hover:bg-panel">Principal</a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
