<?php /* date toma el año del servidor en cada renderizado y evita actualizar manualmente todas las
   páginas en enero. */
/* Cierra las páginas públicas e incluye Drawers.php para compartir los paneles y el aviso de favoritos. */ ?>
<footer class="site-footer">
    <div class="footer-columns">
        <section>
            <h2>Atenció al Client</h2>
            <a href="index.php?action=contacto#dubte">Preguntes Freqüents (FAQ)</a>
            <p>Política de devolucions i reemborsaments</p>
            <p>Informació d’enviaments i terminis de lliurament</p>
            <a href="index.php?action=contacto">Contacte: Correu de suport, telèfon o accés directe a WhatsApp/Xat.</a>
        </section>
        <section>
            <h2>Confiança i Seguretat</h2>
            <p>Mètodes de pagament acceptats</p>
            <p>Empreses de transport</p>
        </section>
        <section>
            <h2>Informació Legal i Corporativa</h2>
            <p>Termes i condicions</p>
            <p>Política de privacitat i Avís legal</p>
            <p>Configuració / Política de cookies</p>
            <a href="index.php?action=home#qui-som">Sobre nosaltres / La nostra història</a>
        </section>
        <section>
            <h2>Navegació i Localització</h2>
            <p>Selector d’idioma i moneda</p>
            <p>Cercador de botigues físiques</p>
        </section>
    </div>
    <div class="footer-bottom">
        <span>© <?= date('Y') ?> Ciro. Tots els drets reservats.</span>
        <div>
            <img src="./public/images/site/x.svg" alt="X">
            <img src="./public/images/site/instagram.svg" alt="Instagram">
            <img src="./public/images/site/youtube.svg" alt="YouTube">
            <img src="./public/images/site/linkedin.svg" alt="LinkedIn">
        </div>
    </div>
</footer>
<?php /* End.php y Drawers.php comparten carpeta. Por eso basta con unir __DIR__ y /Drawers.php.
   Inserta los paneles de cesta y favoritos y el aviso de acceso antes de cerrar la página. */ ?>
<?php require __DIR__ . '/Drawers.php'; ?>
</body>
</html>
