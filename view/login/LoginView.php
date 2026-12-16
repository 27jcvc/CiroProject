<?php /* La clave pública condiciona la carga del desafío para evitar inicializarlo sin una configuración
   válida. */
/* Presenta el acceso. El navegador recoge las credenciales y LoginController procesa el envío. */ ?>
<!DOCTYPE html>
<html lang="ca" class="h-full">

<head>
<?php /* El favicon es común a la tienda y a los paneles. */ ?>
    <?php require __DIR__ . '/../shared/Favicon.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inici de sessió - Ciro</title>
    <?php if ($captchaSiteKey !== ''): ?>
        <script src="https://www.google.com/recaptcha/api.js?hl=ca" async defer></script>
    <?php endif; ?>

    <link href="./public/src/output.css" rel="stylesheet">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400;1,500;1,600&display=swap"
        rel="stylesheet">
    <script src="./public/js/auth-form.js?v=<?= assetVersion('js/auth-form.js') ?>" defer></script>
    <script src="./public/js/login-form.js?v=<?= assetVersion('js/login-form.js') ?>" defer></script>

    <link rel="stylesheet" href="./public/css/auth.css?v=<?= assetVersion('css/auth.css') ?>">
<?php /* Estilos y posición del menú de cuenta. */ ?>
    <?php require __DIR__ . '/../shared/AccountAssets.php'; ?>
</head>

<body class="min-h-screen flex flex-col justify-between bg-colorFons">

    <!-- Enllaç per saltar al contingut (primer element en tabular) -->
    <a href="#formulari"
        class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:bg-white focus:text-colorTitol focus:px-4 focus:py-2 focus:rounded focus:underline focus:outline-none focus:ring-2 focus:ring-colorPrimary">
        Saltar al contingut principal
    </a>

    <header class="w-full px-6 py-3 md:px-12 flex items-center justify-between gap-4 border-b border-colorLine">
        <a href="index.php?action=home" aria-label="Ciro, joieria: inici" class="shrink-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary rounded-sm">
            <img src="./public/logo/logoNegre.png" alt="Ciro, joieria" class="h-12 md:h-14 w-auto object-contain" />
        </a>
        <nav aria-label="Navegació principal" class="flex items-center gap-4 md:gap-6 text-xs md:text-sm font-medium">
            <a href="index.php?action=contacto" class="text-colorTitol hover:text-colorPrimary transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2 rounded-sm">Contacte</a>
            <a href="index.php?action=home" class="text-colorTitol hover:text-colorPrimary underline underline-offset-4 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2 rounded-sm">Torna a l’inici</a>
<?php /* Menú de cuenta de esta cabecera. */ ?>
        <?php if (!empty($viewer['id'])) require __DIR__ . '/../shared/AccountMenu.php'; ?>
        </nav>
    </header>

    <!-- MAIN CONTENT / LOGIN SECTION -->
    <main class=" flex-grow flex items-center justify-center px-4 py-8 md:py-12">
        <section class="max-w-4xl w-full grid grid-cols-1 md:grid-cols-2 gap-8 md:gap-12 items-center">

            <!-- LEFT COLUMN: FORM CARD -->
            <!-- redondeo -->
            <section
                class="border border-colorBorder rounded-xl p-8 md:p-12 flex flex-col justify-center min-h-[420px]">
                <h1 class="text-2xl md:text-3xl font-sans italic font-semibold text-colorTitol mb-6">
                    Inici de sessió
                </h1>

                <?php if (!empty($loginErrors)): ?>
                    <div class="form-message" data-state="error" role="alert">
                        <ul class="list-disc list-inside space-y-1">
                            <?php foreach ($loginErrors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="index.php?action=login" method="post" class="space-y-4" id="formulari" novalidate>
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken) ?>">

                    <!-- Correu electrònic -->
                    <div>
                        <label for="email" class="block text-xs text-colorTitol mb-1 font-medium">
                            Correu electrònic
                        </label>
                        <input type="email" id="email" name="email" required autocomplete="email"
                            value="<?= htmlspecialchars($loginEmail ?? '') ?>" aria-describedby="email-error"
                            class="w-full bg-white border border-colorBorderDark rounded-lg px-3 py-2 text-sm text-colorTitol focus:outline-none focus:ring-1 focus:ring-colorBorder">
                        <p id="email-error" class="form-error" hidden></p>
                    </div>

                    <!-- Contrasenya -->
                    <div>
                        <label for="password" class="block text-xs text-colorTitol mb-1 font-medium">
                            Contrasenya
                        </label>
                        <input type="password" id="password" name="password" required autocomplete="current-password"
                            aria-describedby="password-error"
                            class="w-full bg-white border border-colorBorderDark rounded-lg px-3 py-2 text-sm text-colorTitol focus:outline-none focus:ring-1 focus:ring-colorBorder">
                        <p id="password-error" class="form-error" hidden></p>
                    </div>

                    <!-- Remember me checkbox -->
                    <div class="flex items-center gap-2">
                        <input type="checkbox" id="remember_me" name="remember_me" <?= $rememberMe ? 'checked' : '' ?>
                            class="w-4 h-4 text-colorPrimary border-colorBorderDark rounded focus:ring-colorPrimary focus:ring-offset-2">
                        <label for="remember_me" class="text-xs text-colorTitol cursor-pointer">
                            Recordar-me
                        </label>
                        <a href="index.php?action=forgot-password" class="ml-auto text-xs text-colorPrimary underline">
                            Has oblidat la contrasenya?
                        </a>
                    </div>

                    <?php if ($loginTries > 0): ?>
                        <p class="form-help" role="status">Intents fallits: <?= $loginTries ?></p>
                    <?php endif; ?>
                    <?php if ($requiresCaptcha): ?>
                        <div>
                            <?php if ($captchaSiteKey !== ''): ?>
                                <p class="text-sm mb-2">Per continuar, confirma que no ets un robot.</p>
                                <div class="g-recaptcha" data-size="compact"
                                    data-sitekey="<?= htmlspecialchars($captchaSiteKey, ENT_QUOTES, 'UTF-8') ?>"></div>
                                <?php if ($captchaTest): ?>
                                    <p class="form-help">reCAPTCHA en mode de proves local.</p>
                                <?php endif; ?>
                                <noscript>Activa JavaScript per completar la verificació.</noscript>
                                <?php if ($captchaError !== ''): ?>
                                    <p class="form-message" data-state="error" role="alert"><?= htmlspecialchars($captchaError) ?></p>
                                <?php endif; ?>
                            <?php else: ?>
                                <p class="form-message" data-state="error" role="alert">La verificació no està disponible. Contacta amb l’administrador.</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Botó Accedir -->
                    <div class="pt-2">
                        <button type="submit" <?= $requiresCaptcha && $captchaSiteKey === '' ? 'disabled' : '' ?>
                            class="bg-colorPrimary hover:bg-colorPrimary-hover text-white text-sm font-medium px-6 py-2 rounded-md transition-colors cursor-pointer w-full">
                            Accedir
                        </button>
                    </div>

                    <p id="form-status" class="form-message" role="alert" hidden></p>

                    <!-- Vull registrar-me link -->
                    <section class="pt-1">
                        <a href="index.php?action=register"
                            class="text-xs text-colorTitol hover:text-colorPrimary-hover underline underline-offset-2 transition-colors">
                            Vull registrar-me
                        </a>
                    </section>
                </form>

            </section>

            <!-- RIGHT COLUMN: IMAGE CARD -->
            <section
                class="w-full h-full min-h-[350px] md:min-h-[420px] rounded-xl overflow-hidden shadow-sm border-t border-colorBorderDark/50">
                <img src="./public/images/imageLogin.jpeg" alt="imatge de joies Ciro"
                    class="w-full h-full object-cover object-center" />
            </section>

        </section>
    </main>

    <footer class="w-full border-t border-colorBorder mt-12 pt-12 pb-8 px-6 md:px-12">
        <nav aria-label="Mapa del lloc" class="max-w-4xl mx-auto">
            <h2 class="font-normal text-base md:text-lg text-colorTitol mb-3">Mapa del lloc</h2>
            <ul class="flex flex-wrap gap-4 text-sm text-colorSubtitol">
                <li><a href="index.php?action=home"
                        class="hover:text-colorPrimary-hover underline underline-offset-2 transition-colors">Inici</a>
                </li>
                <li><a href="index.php?action=shop"
                        class="hover:text-colorPrimary-hover underline underline-offset-2 transition-colors">Botiga</a>
                </li>
                <li><a href="index.php?action=login"
                        class="hover:text-colorPrimary-hover underline underline-offset-2 transition-colors">Inici de
                        sessió</a></li>
                <li><a href="index.php?action=register"
                        class="hover:text-colorPrimary-hover underline underline-offset-2 transition-colors">Crear
                        compte</a></li>
            </ul>
        </nav>
    </footer>

</body>

</html>
