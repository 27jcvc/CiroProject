<?php
// Atiende las páginas públicas de inicio y contacto. Ambas comparten la navegación de la tienda.
use App\Helpers\View;

if ($action === 'contact') {
    // Conservamos el aviso mientras el formulario no tenga servicio de entrega.
    // Un POST recibe 503 para que el formulario de contacto no confirme una entrega que el servidor no
    // ha realizado.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') renderSiteError(503);
    View::render('public/contacto');
    return;
}
View::render('main/index');
