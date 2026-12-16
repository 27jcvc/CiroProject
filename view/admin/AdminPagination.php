<?php /* Calcular ambos destinos a partir de page permite reutilizar los enlaces en listados con
   distintos tamaños de página. */
/* El navegador de páginas solo es útil si los resultados ocupan más de una página. */ ?>
<?php if ($totalPages > 1): ?>
<nav aria-label="Paginació" class="flex gap-4 mt-4">
    <?php foreach (['Anterior' => $page - 1, 'Següent' => $page + 1] as $label => $target): ?>
        <?php if ($target >= 1 && $target <= $totalPages): ?>
<?php /* http_build_query conserva los filtros en el enlace. htmlspecialchars adapta el resultado al
   atributo href del HTML. */ ?>
            <a class="underline" href="?<?= htmlspecialchars(http_build_query([
                'action' => 'admin', 'admin_page' => $currentPage, 'page' => $target,
                'search' => $search, 'view' => $view ?? null, 'status' => $status ?? null,
            ])) ?>"><?= $label ?></a>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>
<?php endif; ?>
