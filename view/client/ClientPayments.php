
<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div class="flex flex-col gap-1">
        <h1 class="text-[26px] font-medium italic leading-tight">Mètodes de pagament</h1>
        <p class="text-sm text-muted">Gestiona les targetes i mètodes de pagament guardats</p>
    </div>
    <a href="?action=client&client_page=payments&pay_action=create"
        class="rounded-md bg-colorPrimary px-5 py-2 text-sm font-medium text-white transition-colors hover:bg-colorPrimary-hover">
        <i class="fa-solid fa-plus mr-1"></i> Afegir targeta
    </a>
</div>

<?php /* substr con un índice negativo toma las cuatro últimas cifras. str_repeat completa la máscara sin
   depender de la longitud original. */
if ($action === 'create' || $action === 'edit'): ?>
    <!-- PAYMENT METHOD FORM -->
    <div class="max-w-xl mx-auto">
        <h2 class="text-[26px] font-medium italic leading-tight mb-6">
            <?= $action === 'create' ? 'Nova targeta' : 'Edita targeta' ?></h2>

        <form method="post" class="space-y-6">
            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($csrfToken) ?>">

            <div class="rounded-xl border border-card-line bg-white shadow-card p-6">
                <div class="space-y-4">
                    <div>
                        <label for="tipus" class="block text-sm font-medium mb-1">Tipus</label>
                        <select id="tipus" name="tipus"
                            class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
                            <option value="targeta" <?= ($editMethod['tipus'] ?? '') === 'targeta' ? 'selected' : '' ?>>Targeta
                                de crèdit/dèbit</option>
                            <option value="paypal" <?= ($editMethod['tipus'] ?? '') === 'paypal' ? 'selected' : '' ?>>PayPal
                            </option>
                            <option value="bizum" <?= ($editMethod['tipus'] ?? '') === 'bizum' ? 'selected' : '' ?>>Bizum
                            </option>
                            <option value="transferencia" <?= ($editMethod['tipus'] ?? '') === 'transferencia' ? 'selected' : '' ?>>Transferència bancària</option>
                        </select>
                    </div>

                    <div>
                        <label for="titular" class="block text-sm font-medium mb-1">Titular *</label>
                        <input type="text" id="titular" name="titular" required
                            value="<?= htmlspecialchars($editMethod['titular'] ?? '') ?>"
                            class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="numero" class="block text-sm font-medium mb-1">Número de targeta *</label>
                            <input type="text" id="numero" name="numero" required maxlength="19"
                                placeholder="1234 5678 9012 3456"
                                value="<?= $action === 'edit' && $editMethod ? str_repeat('•', 12) . substr($editMethod['numero_masked'], -4) : '' ?>"
                                class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none"
                                autocomplete="cc-number">
                            <?php if ($action === 'edit'): ?>
                                <p class="mt-1 text-xs text-muted">Deixa en blanc per mantenir el número actual</p>
                            <?php endif; ?>
                        </div>
                        <div>
                            <label for="expiracio" class="block text-sm font-medium mb-1">Expiració *</label>
                            <input type="month" id="expiracio" name="expiracio" required
                                value="<?= htmlspecialchars($editMethod['expiracio'] ?? '') ?>"
                                class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="es_principal" name="es_principal" <?= ($editMethod['es_principal'] ?? false) ? 'checked' : '' ?>
                            class="w-4 h-4 text-colorPrimary border-field-line rounded focus:ring-colorPrimary">
                        <label for="es_principal" class="text-sm text-ink">Marcar com a mètode principal</label>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-line">
                <a href="index.php?action=client&client_page=payments"
                    class="rounded-lg border border-field-line bg-white px-5 py-2.5 text-sm font-medium text-ink transition-colors hover:bg-panel">Cancel·lar</a>
                <button type="submit"
                    class="rounded-[10px] bg-colorPrimary px-5 py-3 text-sm font-medium text-white transition-colors hover:bg-colorPrimary-hover"><?= $action === 'create' ? 'Afegir targeta' : 'Actualitzar' ?></button>
            </div>
        </form>
    </div>

<?php else: ?>
    <!-- PAYMENT METHODS LIST -->
    <section class="rounded-xl border border-colorBorderDark bg-white shadow-card overflow-hidden">
        <?php if (empty($paymentMethods)): ?>
            <div class="text-center py-12">
                <i class="fa-regular fa-credit-card text-3xl text-muted mb-3"></i>
                <h3 class="text-lg font-medium text-colorTitol mb-2">No tens cap mètode de pagament</h3>
                <p class="text-muted mb-6">Afegeix una targeta per agilitzar les teves compres</p>
                <a href="?action=client&client_page=payments&pay_action=create"
                    class="inline-flex items-center gap-2 rounded-[10px] bg-colorPrimary px-5 py-3 text-sm font-medium text-white transition-colors hover:bg-colorPrimary-hover">
                    <i class="fa-solid fa-plus text-sm"></i> Afegir targeta
                </a>
            </div>
        <?php else: ?>
            <div class="grid gap-4 p-4 sm:grid-cols-2 lg:grid-cols-3">
                <?php foreach ($paymentMethods as $method): ?>
                    <article class="rounded-xl border border-card-line bg-white shadow-card p-5 relative">
                        <?php if ($method['es_principal']): ?>
                            <span
                                class="absolute -top-2 -right-2 inline-flex items-center gap-1 rounded-full bg-colorPrimary px-2 py-0.5 text-[10px] font-semibold text-colorFons">
                                <i class="fa-solid fa-star text-[8px]"></i> Principal
                            </span>
                        <?php endif; ?>

                        <div class="flex items-center gap-3 mb-3">
                            <div class="size-12 rounded-lg bg-colorPrimary/10 flex items-center justify-center">
                                <?php
// Métodos de pago de la cuenta. Al eliminar uno, el formulario envía su identificador y el token CSRF de la sesión.
                                $iconMap = [
                                    'targeta' => 'fa-credit-card',
                                    'paypal' => 'fa-brands fa-paypal',
                                    'bizum' => 'fa-mobile-alt',
                                    'transferencia' => 'fa-university'
                                ];
                                $icon = $iconMap[$method['tipus']] ?? 'fa-credit-card';
                                ?>
                                <i class="fa-solid <?= $icon ?> text-colorPrimary text-xl"></i>
                            </div>
                            <div>
<?php /* Presentamos el tipo de pago con la inicial en mayúscula. El dato guardado conserva su valor
   original. */ ?>
                                <p class="font-medium text-colorTitol"><?= htmlspecialchars(['targeta' => 'Targeta', 'paypal' => 'PayPal', 'bizum' => 'Bizum', 'transferencia' => 'Transferència bancària'][$method['tipus']] ?? 'Altres') ?></p>
                                <p class="text-xs text-muted">**** **** **** <?= substr($method['numero_masked'], -4) ?></p>
                            </div>
                        </div>

<?php /* Añadimos el día 01 para completar la fecha de caducidad. date muestra solo el mes y el año. */ ?>
                        <p class="text-sm text-muted mb-3">Expira: <?= date('m/Y', strtotime($method['expiracio'] . '-01')) ?></p>
                        <p class="text-sm text-muted">Titular: <?= htmlspecialchars($method['titular']) ?></p>

                        <div class="mt-4 flex gap-2 pt-3 border-t border-line">
                            <a href="?action=client&client_page=payments&pay_action=edit&id=<?= (int) $method['id'] ?>"
                                class="flex-1 inline-flex items-center justify-center gap-1 rounded-lg border border-field-line bg-white px-3 py-2 text-[11px] text-ink transition-colors hover:bg-panel">Edita</a>
                            <form method="post" action="?action=client&client_page=payments&pay_action=delete&id=<?= (int) $method['id'] ?>" class="flex-1"
                            data-confirm="Elimina aquesta targeta?">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                                <button type="submit"
                                    class="w-full inline-flex items-center justify-center gap-1 rounded-lg border border-field-line bg-white px-3 py-2 text-[11px] text-colorPrimary transition-colors hover:bg-panel">Elimina</button>
                            </form>
                            <?php if (!$method['es_principal']): ?>
                                <a href="?action=client&client_page=payments&pay_action=set_primary&id=<?= (int) $method['id'] ?>"
                                    class="flex-1 inline-flex items-center justify-center gap-1 rounded-lg border border-field-line bg-white px-3 py-2 text-[11px] text-colorPrimary transition-colors hover:bg-panel">Principal</a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
