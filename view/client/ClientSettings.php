<?php
/* Cada clave de tabs identifica la sección en la URL. El texto y el icono pueden cambiar sin
   romper los enlaces. */
// Configuración de cuenta. Las secciones separan la edición del perfil, el cambio de contraseña y la eliminación de la cuenta.
$tabs = [
    'profile' => ['Perfil', 'fa-regular fa-user'],
    'password' => ['Contrasenya', 'fa-solid fa-lock'],
    'delete_account' => ['Elimina compte', 'fa-regular fa-trash-can'],
];
?>

<header class="max-w-xl mx-auto text-left">
    <h1 class="text-[26px] font-medium italic leading-tight mb-2">Configuració del compte</h1>
    <p class="text-sm text-muted mb-6">Gestiona les dades personals i la seguretat del compte</p>
</header>

<!-- TABS -->
<nav class="settings-tabs" aria-label="Configuració">
    <?php foreach ($tabs as $key => [$label, $icon]): ?>
        <a href="?action=client&amp;client_page=settings&amp;settings_action=<?= $key ?>"
            <?= $action === $key ? 'aria-current="page"' : '' ?>>
            <i class="<?= $icon ?>" aria-hidden="true"></i>
            <?= $label ?>
        </a>
    <?php endforeach; ?>
</nav>

<?php if (isset($success)): ?>
    <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg text-green-700 text-sm" role="alert">
        <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm" role="alert">
        <ul class="list-disc list-inside space-y-1">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<!-- PROFILE TAB -->
<?php if ($action === 'profile'): ?>
    <div class="max-w-xl mx-auto">
        <h2 class="text-[26px] font-medium italic leading-tight mb-6">Perfil</h2>

        <form method="post" class="space-y-6">
            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($csrfToken) ?>">

            <div class="rounded-xl border border-card-line bg-white shadow-card p-6">
                <div class="space-y-4">
                    <div>
                        <label for="nom" class="block text-sm font-medium mb-1">Nom complet *</label>
                        <input type="text" id="nom" name="nom" required value="<?= htmlspecialchars($user['nom'] ?? '') ?>"
                            class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium mb-1">Correu electrònic *</label>
                        <input type="email" id="email" name="email" required
                            value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                            class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
                    </div>

                    <div>
                        <label for="telefon" class="block text-sm font-medium mb-1">Telèfon de contacte</label>
                        <input type="tel" id="telefon" name="telefon" autocomplete="tel" maxlength="20"
                            value="<?= htmlspecialchars($user['telefon'] ?? '') ?>" placeholder="+34 600 123 456"
                            aria-describedby="phone-help"
                            class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink focus:border-colorPrimary">
                        <p id="phone-help" class="mt-1 text-xs text-muted">Opcional. Es proposarà quan afegeixis una adreça nova.</p>
                    </div>


                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-line">
                <button type="submit"
                    class="rounded-[10px] bg-colorPrimary px-5 py-3 text-sm font-medium text-white transition-colors hover:bg-colorPrimary-hover">Desa els
                    canvis</button>
            </div>
        </form>
    </div>

<?php elseif ($action === 'password'): ?>
    <!-- PASSWORD TAB -->
    <div class="max-w-xl mx-auto">
        <h2 class="text-[26px] font-medium italic leading-tight mb-2">Canviar contrasenya</h2>
        <p class="mb-6 text-sm text-muted">La sessió actual continuarà oberta. Es desactivarà «Recordar-me» a tots els dispositius.</p>

        <form method="post" action="?action=client&amp;client_page=settings&amp;settings_action=password" class="space-y-6">
            <input type="hidden" name="csrf_token"
                value="<?= htmlspecialchars($csrfToken) ?>">

            <div class="rounded-xl border border-card-line bg-white shadow-card p-6">
                <div class="space-y-4">
                    <div>
                        <label for="current_password" class="block text-sm font-medium mb-1">Contrasenya actual *</label>
                        <input type="password" id="current_password" name="current_password" required
                            autocomplete="current-password"
                            class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
                    </div>

                    <div>
                        <label for="new_password" class="block text-sm font-medium mb-1">Nova contrasenya *</label>
                        <input type="password" id="new_password" name="new_password" required minlength="8" maxlength="72" aria-describedby="password-rules"
                            autocomplete="new-password"
                            class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
                        <p id="password-rules" class="mt-1 text-xs text-muted">Mínim 8 caràcters amb una majúscula, una minúscula i un número.</p>
                    </div>

                    <div>
                        <label for="confirm_password" class="block text-sm font-medium mb-1">Confirmar nova contrasenya
                            *</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="8"
                            autocomplete="new-password"
                            class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-line">
                <button type="submit"
                    class="rounded-[10px] bg-colorPrimary px-5 py-3 text-sm font-medium text-white transition-colors hover:bg-colorPrimary-hover">Actualitzar
                    contrasenya</button>
            </div>
        </form>
    </div>

<?php elseif ($action === 'delete_account'): ?>
    <!-- DELETE ACCOUNT TAB -->
    <div class="max-w-xl mx-auto">
        <div class="rounded-xl border border-red-200 bg-red-50 p-6">
            <div class="flex items-center gap-3 mb-4">
                <i class="fa-solid fa-triangle-exclamation text-red-500 text-2xl"></i>
                <div>
                    <h2 class="text-[22px] font-medium text-red-700">Elimina compte</h2>
                    <p class="text-red-600 text-sm">Aquesta acció és irreversible</p>
                </div>
            </div>

            <div class="space-y-4 text-sm text-red-700 mb-6">
                <p><strong>Què passa quan elimines el teu compte:</strong></p>
                <ul class="list-disc list-inside space-y-2 mt-2">
                    <li>S'eliminaran totes les teves dades personals</li>
                    <li>S'eliminaran les teves comandes i historial</li>
                    <li>S'eliminaran les teves adreces i mètodes de pagament</li>
                    <li>No podràs recuperar el compte</li>
                </ul>
            </div>

            <form method="post" class="space-y-4">
                <input type="hidden" name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken) ?>">

                <div>
                    <label for="confirm_delete" class="block text-sm font-medium mb-1">Escriu "ELIMINAR" per confirmar
                        *</label>
                    <input type="text" id="confirm_delete" name="confirm_delete" required autocomplete="off"
                        class="w-full rounded-lg border border-field-line bg-white px-4 py-2.5 text-sm text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-line">
                    <a href="index.php?action=client&client_page=settings"
                        class="rounded-lg border border-field-line bg-white px-5 py-2.5 text-sm font-medium text-ink transition-colors hover:bg-panel">Cancel·lar</a>
                    <button type="submit"
                        class="rounded-[10px] bg-red-600 px-5 py-3 text-sm font-medium text-white transition-colors hover:bg-red-700">Elimina
                        el meu compte</button>
                </div>
            </form>
        </div>
    </div>

<?php endif; ?>
