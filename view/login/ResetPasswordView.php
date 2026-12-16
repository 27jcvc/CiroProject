<?php /* El token del enlace identifica la solicitud de cambio. El campo CSRF vincula el envío con la
   sessió del navegador. */
/* Presentación del cambio de contraseña en el flujo de recuperación. La edición desde una sesión activa está en ClientSettings. */ ?>
<!DOCTYPE html>
<html lang="ca" class="h-full">

<head>
<?php /* El favicon es común a la tienda y a los paneles. */ ?>
    <?php require __DIR__ . '/../shared/Favicon.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restablir contrasenya - Ciro</title>

    <link href="./public/src/output.css" rel="stylesheet">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

<?php /* Estilos y posición del menú de cuenta. */ ?>
    <?php require __DIR__ . '/../shared/AccountAssets.php'; ?>
</head>

<body class="min-h-screen flex flex-col justify-between bg-fons">

    <header
        class="w-full px-6 py-6 md:px-12 flex justify-end items-center gap-4 md:gap-6 text-xs md:text-sm font-medium border-b border-colorBorderDark/50">

        <a href="index.php?action=home"
            class="text-colorTitol hover:text-colorPrimary-hover font-medium text-base underline underline-offset-4 transition-colors">
            Torna a l’inici
        </a>
<?php /* Menú de cuenta de esta cabecera. */ ?>
        <?php if (!empty($viewer['id'])) require __DIR__ . '/../shared/AccountMenu.php'; ?>
    </header>

    <!-- MAIN CONTENT / RESET PASSWORD SECTION -->
    <main class=" flex-grow flex items-center justify-center px-4 py-8 md:py-12">
        <div class="max-w-md w-full">
            <div class="border border-colorBorder md:border-2 rounded-xl p-8 md:p-12 flex flex-col justify-center">
                <h1 class="text-2xl md:text-3xl font-serif font-normal text-colorTitol mb-2">
                    Nova contrasenya
                </h1>
                <?php if ($resetUser && !$resetSuccess): ?>
                <p class="text-colorSubtitol text-sm mb-8">
                    Introdueix la teva nova contrasenya. Ha de tenir almenys 8 caràcters.
                </p>

                <?php endif ?>
                <?php if ($resetSuccess): ?>
                    <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-md text-green-700 text-sm"
                        role="alert">
                        <div class="flex items-center gap-2 mb-2">
                            <i class="fa-solid fa-check-circle"></i>
                            <strong>Contrasenya actualitzada correctament</strong>
                        </div>
                        <p>Ja pots iniciar sessió amb la nova contrasenya.</p>
                    </div>
                <?php else: ?>

                    <?php if (!empty($resetErrors)): ?>
                        <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded-md text-red-700 text-sm" role="alert">
                            <ul class="list-disc list-inside space-y-1">
                                <?php foreach ($resetErrors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if (!$resetUser): ?>
                        <a class="text-colorPrimary underline" href="index.php?action=forgot-password">Demana un enllaç nou</a>
                    <?php else: ?>
                    <form action="index.php?action=forgot-password&step=reset" method="POST" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <input type="hidden" name="token" value="<?= $resetToken ?? '' ?>">

                        <!-- Nova contrasenya -->
                        <div>
                            <label for="password" class="block text-xs text-colorTitol mb-1 font-medium">
                                Nova contrasenya
                            </label>
                            <input type="password" minlength="8" id="password" name="password" required
                                class="rounded-xs w-full bg-white border border-colorBorderDark rounded-sm px-3 py-2 text-sm text-colorTitol focus:outline-none focus:ring-1 focus:ring-colorBorder shadow-inner"
                                autocomplete="new-password" placeholder="Mínim 8 caràcters">
                        </div>

                        <!-- Confirma la contrasenya -->
                        <div>
                            <label for="confirm_password" class="block text-xs text-colorTitol mb-1 font-medium">
                                Confirma la nova contrasenya
                            </label>
                            <input type="password" minlength="8" id="confirm_password" name="confirm_password" required
                                class="rounded-xs w-full bg-white border border-colorBorderDark rounded-sm px-3 py-2 text-sm text-colorTitol focus:outline-none focus:ring-1 focus:ring-colorBorder shadow-inner"
                                autocomplete="new-password">
                        </div>

                        <!-- Botó Actualitzar -->
                        <div class="pt-2">
                            <button type="submit"
                                class="bg-colorPrimary hover:bg-colorPrimary-hover text-white text-xs font-normal px-6 py-2 rounded transition-colors shadow-sm w-full">
                                Actualitzar contrasenya
                            </button>
                        </div>
                    </form>
                    <?php endif ?>

                <?php endif; ?>

                <!-- Tornar al login -->
                <div class="pt-4 text-center">
                    <a href="index.php?action=login"
                        class="text-xs text-colorTitol hover:text-colorPrimary-hover underline underline-offset-2 transition-colors">
                        ← Tornar a l'inici de sessió
                    </a>
                </div>
            </div>
        </div>
    </main>

    <footer class="w-full border-t border-colorBorderDark/50 mt-12 pt-12 pb-8 px-6 md:px-12">
    </footer>

</body>

</html>
