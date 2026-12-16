<?php
/* El operador ?? da una sección por defecto a las páginas que no declaran currentPage antes de
   incluir el layout. */
/**
 * AdminLayout.php - Layout base per a les vistes d'administració
 * 
 * Inclou: sidebar d'admin, header amb usuari, navegació principal
 * 
 * @package ProjectCiro\View\Admin
 */

// El layout se muestra cuando la sección ha terminado de preparar su HTML.
if (!isset($adminContent)) {
  return;
}

$currentPage = $currentPage ?? 'dashboard';
$userName = htmlspecialchars($viewer['name'] ?? 'Admin');

// Capçalera de la pàgina. Cada vista pot definir el títol, el subtítol i les accions
// abans de construir $adminContent; si no ho fa, es mostra la capçalera genèrica.
$adminPageTitle = $adminPageTitle ?? 'Administració';
$adminPageSubtitle = $adminPageSubtitle ?? 'Gestiona la teva botiga';
$adminHeaderActions = $adminHeaderActions ?? '';

$navItem = static function (string $page, string $label) use ($currentPage): string {
  $active = $currentPage === $page;
  $classes = $active
    ? 'bg-colorFons font-semibold text-colorPrimary'
    : 'text-colorFons/[0.82] hover:bg-white/10';
  $current = $active ? ' aria-current="page"' : '';
  return '<a href="index.php?action=admin&admin_page=' . $page . '" class="flex h-[41px] items-center rounded-lg px-4 text-sm leading-[17px] transition-colors ' . $classes . '"' . $current . '>' . $label . '</a>';
};
?>
<!DOCTYPE html>
<html lang="ca" class="scroll-smooth">

<head>
<?php /* El favicon es común a la tienda y a los paneles. */ ?>
    <?php require __DIR__ . '/../shared/Favicon.php'; ?>
  <meta charset="UTF-8">
  <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken ?? '') ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
<?php /* ucfirst pone en mayúscula la primera letra del apartado para el título de la pestaña. Por
   ejemplo, products pasa a Products. */ ?>
  <title>Admin - <?= ucfirst($currentPage) ?> | Ciro</title>
  <!-- FIX: al servirse todo a través de index.php, "../../public" apuntaba fuera del proyecto (404). La ruta correcta es relativa a la raíz. -->
  <link href="./public/src/output.css" rel="stylesheet">
    <link rel="stylesheet" href="./public/css/icons.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:ital,wght@0,400;0,500;0,600;1,400;1,500&display=swap"
    rel="stylesheet">
<?php /* Estilos y posición del menú de cuenta. */ ?>
    <?php require __DIR__ . '/../shared/AccountAssets.php'; ?>
  <?php if (isset($jewelForm) || isset($jewelNotice)): ?>
    <link rel="stylesheet" href="./public/css/admin-jewel.css">
  <?php endif ?>
  <?php if (isset($adminBackUrl) || isset($deleteTarget)): ?>
    <link rel="stylesheet" href="./public/css/admin-detail.css">
  <?php endif ?>
</head>

<body class="min-h-screen bg-colorFons font-inter text-ink antialiased">
  <div class="flex min-h-screen">
    <!-- SIDEBAR ADMIN -->
    <aside class="hidden w-[272px] shrink-0 flex-col gap-1 bg-colorPrimary p-5 lg:flex">
      <a href="index.php?action=admin&admin_page=dashboard" class="block pb-4">
        <span class="flex h-6 items-center gap-2.5">
          <span class="text-xl font-medium italic leading-6 text-colorFons">Ciro</span>
          <span class="inline-flex h-[23px] items-center rounded-full bg-colorFons px-3 text-[11px] font-semibold leading-[13px] text-colorPrimary">Admin</span>
        </span>
      </a>
      <div class="h-px w-full bg-line"></div>
      <nav class="flex flex-col gap-1" aria-label="Administració">
        <?= $navItem('dashboard', 'Tauler general') ?>
        <?= $navItem('orders', 'Comandes') ?>
        <?= $navItem('products', 'Productes') ?>
        <?= $navItem('clients', 'Clients') ?>
        <a href="#"
          class="flex h-[41px] items-center rounded-lg px-4 text-sm leading-[17px] text-colorFons/[0.82] transition-colors hover:bg-white/10">Inventari</a>
        <a href="#"
          class="flex h-[41px] items-center rounded-lg px-4 text-sm leading-[17px] text-colorFons/[0.82] transition-colors hover:bg-white/10">Informes</a>
        <a href="#"
          class="flex h-[41px] items-center rounded-lg px-4 text-sm leading-[17px] text-colorFons/[0.82] transition-colors hover:bg-white/10">Rols
          i accessos</a>
      </nav>
      <div class="h-[220px]" aria-hidden="true"></div>
      <a href="index.php?action=logout"
        class="flex h-[41px] items-center rounded-lg px-4 text-sm leading-[17px] text-colorFons/[0.82] transition-colors hover:bg-white/10">Tanca la
        sessió</a>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
      <!-- TOP BAR -->
      <header class="flex h-[74px] shrink-0 items-center justify-between gap-4 border-b border-l border-sand px-5 md:px-8">
        <label class="relative block w-full max-w-[360px]">
          <span class="sr-only">Cerca</span>
          <input type="search" placeholder="Cerca comandes, clients i productes…"
            class="h-11 w-full rounded-full border border-field-line bg-white px-4 text-[13px] text-ink placeholder:text-muted focus:border-colorPrimary focus:outline-none">
        </label>
        <div class="flex shrink-0 items-center gap-5">
          <div class="flex items-center gap-3">
<?php /* Menú de cuenta de esta cabecera. */ ?>
            <?php require __DIR__ . '/../shared/AccountMenu.php'; ?>
          </div>
        </div>
      </header>

      <main class="flex flex-1 flex-col gap-[25px] px-5 py-7 md:px-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
          <div class="flex flex-col gap-[5px]">
            <?php if (isset($adminBackUrl)): ?><a class="jd-back" href="<?= htmlspecialchars($adminBackUrl) ?>">← Torna a les joies</a><?php endif ?>
            <h1 class="text-[26px] font-medium italic leading-[31px] text-ink"><?= htmlspecialchars($adminPageTitle) ?></h1>
            <p class="text-sm leading-[17px] text-muted"><?= htmlspecialchars($adminPageSubtitle) ?></p>
          </div>
          <?php if ($adminHeaderActions !== ''): ?>
            <div class="flex flex-wrap items-center gap-3"><?= $adminHeaderActions ?></div>
          <?php endif; ?>
        </div>

        <!-- CONTENT WILL BE INJECTED HERE -->
        <?php if ($currentPage === 'products' && isset($jewelNotice)): ?>
          <p role="status" class="jewel-note"><?= htmlspecialchars($jewelNotice) ?></p>
        <?php endif ?>
        <?= $adminContent ?>
<?php /* Solo cuando hay una joya seleccionada para borrar, añade el diálogo de confirmación al listado. */ ?>
        <?php if (isset($deleteTarget)) require __DIR__ . '/AdminProductsDelete.php'; ?>
      </main>
    </div>
  </div>

  <?php if (isset($adminBackUrl) || isset($deleteTarget)): ?>
    <script defer src="./public/js/admin-detail.js"></script>
  <?php endif ?>
  <script src="./public/js/pages.js?v=<?= assetVersion('js/pages.js') ?>"></script>
</body>

</html>
