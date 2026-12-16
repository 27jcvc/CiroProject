<?php /* El éxito sustituye al formulario incluso si el correo no corresponde a una cuenta. Así la
   pantalla no revela quién está registrado. */
/* Primer paso de recuperación. Se solicita el correo de la cuenta desde la que se quiere recuperar el acceso. */ ?>
<!DOCTYPE html>
<html lang="ca" class="h-full">

<head>
<?php /* El favicon es común a la tienda y a los paneles. */ ?>
    <?php require __DIR__ . '/../shared/Favicon.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contrasenya - Ciro</title>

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

    <!-- MAIN CONTENT / FORGOT PASSWORD SECTION -->
    <main class=" flex-grow flex items-center justify-center px-4 py-8 md:py-12">
        <div class="max-w-md w-full">
            <div class="border border-colorBorder md:border-2 rounded-xl p-8 md:p-12 flex flex-col justify-center">
                <h1 class="text-2xl md:text-3xl font-serif font-normal text-colorTitol mb-2">
                    Recuperar contrasenya
                </h1>
                <p class="text-colorSubtitol text-sm mb-8">
                    Introdueix el teu correu electrònic i t'enviarem les instruccions per restablir la contrasenya.
                </p>

                <?php if ($forgotSuccess): ?>
                    <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-md text-green-700 text-sm"
                        role="alert">
                        <div class="flex items-center gap-2 mb-2">
                            <i class="fa-solid fa-check-circle"></i>
                            <strong>Sol·licitud rebuda</strong>
                        </div>
                        <p>Si el correu està registrat, rebràs un enllaç per canviar la contrasenya. Caduca al cap d’una hora.</p>
                        <p class="mt-2">Revisa també el correu brossa. Si no arriba, espera un minut abans de tornar-ho a provar.</p>
                    </div>
                <?php else: ?>

                    <?php if (!empty($forgotErrors)): ?>
                        <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded-md text-red-700 text-sm" role="alert">
                            <ul class="list-disc list-inside space-y-1">
                                <?php foreach ($forgotErrors as $error): ?>
                                    <li><?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form action="index.php?action=forgot-password&step=request" method="POST" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                        <!-- Correu electrònic -->
                        <div>
                            <label for="email" class="block text-xs text-colorTitol mb-1 font-medium">
                                Correu electrònic
                            </label>
                            <input type="email" id="email" name="email" required value="<?= $forgotEmail ?? '' ?>"
                                class="rounded-xs w-full bg-white border border-colorBorderDark rounded-sm px-3 py-2 text-sm text-colorTitol focus:outline-none focus:ring-1 focus:ring-colorBorder shadow-inner"
                                autocomplete="email">
                        </div>

                        <!-- Botó Enviar -->
                        <div class="pt-2">
                            <button type="submit"
                                class="bg-colorPrimary hover:bg-colorPrimary-hover text-white text-xs font-normal px-6 py-2 rounded transition-colors shadow-sm w-full">
                                Enviar enllaç de restabliment
                            </button>
                        </div>
                    </form>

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
