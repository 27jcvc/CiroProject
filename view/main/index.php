<?php /* Start.php se incluye después de definir sitePage y pageTitle porque require comparte las
   variables de este ámbito. */
/* Página de inicio de la tienda. El recorrido de la petición empieza en el index.php de la raíz del proyecto. */ ?>
<?php
$sitePage = 'home';
$pageTitle = 'Joieria';
// Cabecera y recursos de las páginas públicas.
require __DIR__ . '/../shared/Start.php';
?>
<main id="contingut-principal" tabindex="-1">
    <section class="home-hero">
        <img src="./public/logo/logoNegre.png" alt="Ciro">
        <h1>La teva essència brilla en els petits detalls.</h1>
        <a class="site-button" href="index.php?action=shop">Botiga</a>
        <a class="home-arrow" href="#qui-som" aria-label="Vés a Qui som"><img src="./public/images/site/arrow.svg" alt=""></a>
    </section>
    <section id="qui-som" class="home-about">
        <div>
            <h2>Qui som</h2>
            <p>Creiem que cada joia és molt més que un accessori: és una emoció per guardar, un record per portar amb tu, un vincle que travessa el temps.</p>
            <p>La passió per la bellesa i l’atenció als detalls guien la nostra manera de viure la joieria. Estimem l’elegància que parla de qui la porta i fa preciosos els petits moments.</p>
            <p>Volem acompanyar-te a triar una joia que et representi, per regalar a algú especial o per dedicar-te-la. Perquè el seu valor més autèntic és la història que explicarà.</p>
        </div>
        <img src="./public/images/imageIndex.jpg" alt="Detall d’un collaret de Ciro">
    </section>
</main>
<?php /* El pie incluye los paneles de cesta y favoritos. */ ?>
<?php require __DIR__ . '/../shared/End.php'; ?>
