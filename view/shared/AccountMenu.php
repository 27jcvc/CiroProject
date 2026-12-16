<?php /* trim elimina los espacios antes de aplicar el nombre alternativo, de modo que un nombre en
   blanco también recibe iniciales. */
/* Menú de cuenta compartido. account.js coloca el panel con respecto al botón que lo abre. */ ?>
<?php
$accountName = trim((string) ($viewer['name'] ?? '')) ?: 'Usuari';
$accountEmail = (string) ($viewer['email'] ?? '');
// App\Helpers\Format identifica la clase que prepara el avatar. ::initials llama a su método
// estático sin crear un objeto. Por ejemplo, Ana Ruiz da AR.
$initials = \App\Helpers\Format::initials($accountName);
?>
<button type="button" class="account-trigger" popovertarget="account-panel"
    aria-label="Compte de <?= htmlspecialchars($accountName) ?>">
    <span><?= htmlspecialchars($accountName) ?></span>
    <small><?= htmlspecialchars($initials) ?></small>
    <img src="./public/images/account/chevron.svg" alt="">
</button>
<div id="account-panel" popover="auto" role="group" aria-label="El meu compte">
    <div class="account-identity">
        <span class="account-avatar"><?= htmlspecialchars($initials) ?></span>
        <div>
            <strong><?= htmlspecialchars($accountName) ?></strong>
            <small><?= htmlspecialchars($accountEmail) ?></small>
        </div>
    </div>
    <hr>
    <?php if (($viewer['role'] ?? '') === 'admin'): ?>
    <a href="index.php?action=admin"><img src="./public/images/account/profile.svg" alt="">Panell</a>
    <a href="index.php?action=admin&amp;admin_page=orders"><img src="./public/images/account/tracking.svg" alt="">Comandes</a>
    <?php else: ?>
    <a href="index.php?action=client&amp;client_page=settings">
        <img src="./public/images/account/profile.svg" alt="">Àrea personal
    </a>
    <a href="index.php?action=client&amp;client_page=orders">
        <img src="./public/images/account/tracking.svg" alt="">Seguiment
    </a>
    <a href="index.php?action=contacto#contact-form">
        <img src="./public/images/account/appointment.svg" alt="">Cita a botiga
    </a>
    <?php endif; ?>
    <div class="account-locale">
        <img src="./public/images/account/language.svg" alt="">Idioma i moneda
        <small>CA · EUR €</small>
    </div>
    <hr>
    <a href="index.php?action=logout">
        <img src="./public/images/account/logout.svg" alt="">Tancar sessió
    </a>
</div>
