<?php
/* legacyViewer adapta los datos de sesión a la plantilla antigua de cesta vacía. El array vacío
   permite calcular el nombre y las iniciales aunque falte viewer. */
// Presentación de la cesta sin artículos. Permite distinguir el estado vacío del listado con productos.
/**
 * Client CartEmpty - Cistella buida
 */
// ClientLayout muestra el aviso de cesta vacía junto al menú de la cuenta.
require_once __DIR__ . '/ClientLayout.php';

[$userName, $userInitials] = \App\Helpers\Format::legacyViewer($viewer ?? []);
$currentPage = 'cart_empty';
?>
<?php $clientContent = <<<'HTML'
<section class="mb-8 flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-colorPrimary px-6 py-4 text-colorFons" aria-label="Benvinguda">
  <div class="flex items-center gap-4"><span class="flex size-11 items-center justify-center rounded-full bg-colorFons text-sm font-bold text-colorPrimary">LM</span>
  <div><p class="text-2xl font-medium italic">Hola, Lucía</p><p class="text-[11px] text-colorFons/80">Tens 1 comanda en curs · #ORD-1042 enviada</p></div></div>
  <div class="flex flex-wrap gap-3"><a href="index.php?action=client&client_page=orders" class="rounded-md bg-colorFons px-5 py-2.5 text-xs font-medium text-colorPrimary">Les meves comandes</a>
  <a href="index.php?action=client&client_page=favorites" class="rounded-md border border-colorFons/80 px-8 py-2.5 text-xs">Preferits</a>
  <a href="index.php?action=client&client_page=addresses" class="rounded-md border border-colorFons/80 px-8 py-2.5 text-xs">Adreces</a></div>
</section>
<div class="md:px-9">
  <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
    <div class="flex items-center gap-3">
      <button type="button" aria-label="Filtres" class="flex size-10 items-center justify-center rounded-full bg-colorPrimary text-white"><i class="fa-solid fa-bars"></i></button>
      <label class="flex h-10 items-center gap-6 rounded-full bg-colorPrimary px-4 text-sm text-white/75"><span class="sr-only">Cerca</span><input type="search" placeholder="Cerca" class="w-20 bg-transparent placeholder:text-white/70 focus:outline-none"><i class="fa-solid fa-magnifying-glass text-xs text-white/80"></i></label>
    </div>
    <div class="flex flex-wrap gap-2"><button type="button" class="inline-flex items-center gap-2 rounded-md bg-ink px-3 py-1.5 text-sm text-white"><i class="fa-solid fa-check text-xs"></i> Novetats</button>
    <button type="button" class="rounded-md bg-colorPrimary px-3 py-1.5 text-sm text-white transition-colors hover:bg-colorPrimary-hover">Preu ascendent</button><button type="button" class="rounded-md bg-colorPrimary px-3 py-1.5 text-sm text-white transition-colors hover:bg-colorPrimary-hover">Preu descendent</button><button type="button" class="rounded-md bg-colorPrimary px-3 py-1.5 text-sm text-white transition-colors hover:bg-colorPrimary-hover">Valoració</button></div>
  </div>
  <section class="grid gap-x-8 gap-y-10 sm:grid-cols-2 lg:grid-cols-3" aria-label="Productes">
    <article>
      <div class="relative h-[232px] bg-colorPrimary shadow-md" role="img" aria-label="Anell solitari Diamond Sparkle"><button type="button" data-fav aria-pressed="true" aria-label="Afegir a preferits" class="absolute right-3 top-3 flex size-9 items-center justify-center rounded-full bg-white text-colorPrimary transition-transform hover:scale-105"><span class="commerce-icon commerce-heart" aria-hidden="true"></span></button></div>
      <div class="mt-3 flex items-center gap-2"><button type="button" data-add class="rounded-md bg-colorPrimary px-2.5 py-1 text-[13px] text-white shadow-md transition-colors hover:bg-colorPrimary-hover">Afegir a la cistella</button><label class="ml-auto"><span class="sr-only">Diàmetre</span><select class="rounded-md border-0 bg-white px-2 py-1 text-[11px] shadow-md focus:outline-none"><option>Diàmetre: 17,2 mm</option><option>Diàmetre: 16,6 mm</option><option>Diàmetre: 17,8 mm</option><option>Diàmetre: 18,5 mm</option></select></label></div>
      <h2 class="mt-2 text-[22px] font-medium italic leading-snug [text-shadow:0_2px_4px_rgb(0_0_0/.25)]">Anell solitari Diamond Sparkle</h2><p class="mt-1 text-lg italic text-muted/90 [text-shadow:0_2px_4px_rgb(0_0_0/.25)]">450,00 €</p>
    </article>
    <article>
      <div class="relative h-[232px] bg-colorPrimary shadow-md" role="img" aria-label="Polsera rígida de titani Black"><button type="button" data-fav aria-pressed="false" aria-label="Afegir a preferits" class="absolute right-3 top-3 flex size-9 items-center justify-center rounded-full bg-white text-colorPrimary transition-transform hover:scale-105"><span class="commerce-icon commerce-heart" aria-hidden="true"></span></button></div>
      <div class="mt-3 flex items-center gap-2"><button type="button" data-add class="rounded-md bg-colorPrimary px-2.5 py-1 text-[13px] text-white shadow-md transition-colors hover:bg-colorPrimary-hover">Afegir a la cistella</button></div>
      <h2 class="mt-2 text-[22px] font-medium italic leading-snug [text-shadow:0_2px_4px_rgb(0_0_0/.25)]">Polsera rígida de titani Black</h2><p class="mt-1 text-lg italic text-muted/90 [text-shadow:0_2px_4px_rgb(0_0_0/.25)]">290,00 €</p>
    </article>
    <article>
      <div class="relative h-[232px] bg-colorPrimary shadow-md" role="img" aria-label="Anell de compromís Gold Royale"><button type="button" data-fav aria-pressed="false" aria-label="Afegir a preferits" class="absolute right-3 top-3 flex size-9 items-center justify-center rounded-full bg-white text-colorPrimary transition-transform hover:scale-105"><span class="commerce-icon commerce-heart" aria-hidden="true"></span></button></div>
      <div class="mt-3 flex items-center gap-2"><button type="button" data-add class="rounded-md bg-colorPrimary px-2.5 py-1 text-[13px] text-white shadow-md transition-colors hover:bg-colorPrimary-hover">Afegir a la cistella</button><label class="ml-auto"><span class="sr-only">Diàmetre</span><select class="rounded-md border-0 bg-white px-2 py-1 text-[11px] shadow-md focus:outline-none"><option>Diàmetre: 17,2 mm</option><option>Diàmetre: 16,6 mm</option><option>Diàmetre: 17,8 mm</option><option>Diàmetre: 18,5 mm</option></select></label></div>
      <h2 class="mt-2 text-[22px] font-medium italic leading-snug [text-shadow:0_2px_4px_rgb(0_0_0/.25)]">Anell de compromís Gold Royale</h2><p class="mt-1 text-lg italic text-muted/90 [text-shadow:0_2px_4px_rgb(0_0_0/.25)]">1.250,00 €</p>
    </article>
    <article>
      <div class="relative h-[232px] bg-colorPrimary shadow-md" role="img" aria-label="Arracades Hoop Silver Classic"><button type="button" data-fav aria-pressed="false" aria-label="Afegir a preferits" class="absolute right-3 top-3 flex size-9 items-center justify-center rounded-full bg-white text-colorPrimary transition-transform hover:scale-105"><span class="commerce-icon commerce-heart" aria-hidden="true"></span></button></div>
      <div class="mt-3 flex items-center gap-2"><button type="button" data-add class="rounded-md bg-colorPrimary px-2.5 py-1 text-[13px] text-white shadow-md transition-colors hover:bg-colorPrimary-hover">Afegir a la cistella</button></div>
      <h2 class="mt-2 text-[22px] font-medium italic leading-snug [text-shadow:0_2px_4px_rgb(0_0_0/.25)]">Arracades Hoop Silver Classic</h2><p class="mt-1 text-lg italic text-muted/90 [text-shadow:0_2px_4px_rgb(0_0_0/.25)]">120,00 €</p>
    </article>
    <article>
      <div class="relative h-[232px] bg-colorPrimary shadow-md" role="img" aria-label="Penjoll de medalla Rose Gold"><button type="button" data-fav aria-pressed="true" aria-label="Afegir a preferits" class="absolute right-3 top-3 flex size-9 items-center justify-center rounded-full bg-white text-colorPrimary transition-transform hover:scale-105"><span class="commerce-icon commerce-heart" aria-hidden="true"></span></button></div>
      <div class="mt-3 flex items-center gap-2"><button type="button" data-add class="rounded-md bg-colorPrimary px-2.5 py-1 text-[13px] text-white shadow-md transition-colors hover:bg-colorPrimary-hover">Afegir a la cistella</button></div>
      <h2 class="mt-2 text-[22px] font-medium italic leading-snug [text-shadow:0_2px_4px_rgb(0_0_0/.25)]">Penjoll de medalla Rose Gold</h2><p class="mt-1 text-lg italic [text-shadow:0_2px_4px_rgb(0_0_0/.25)]"><s class="text-muted/80">380,00 €
       <b class="font-medium text-colorPrimary">323,00 €</b></p>
    </article>
    <article>
      <div class="relative h-[232px] bg-colorPrimary shadow-md" role="img" aria-label="Collaret de perles cultivades"><button type="button" data-fav aria-pressed="false" aria-label="Afegir a preferits" class="absolute right-3 top-3 flex size-9 items-center justify-center rounded-full bg-white text-colorPrimary transition-transform hover:scale-105"><span class="commerce-icon commerce-heart" aria-hidden="true"></span></button></div>
      <div class="mt-3 flex items-center gap-2"><button type="button" data-add class="rounded-md bg-colorPrimary px-2.5 py-1 text-[13px] text-white shadow-md transition-colors hover:bg-colorPrimary-hover">Afegir a la cistella</button></div>
      <h2 class="mt-2 text-[22px] font-medium italic leading-snug [text-shadow:0_2px_4px_rgb(0_0_0/.25)]">Collaret de perles cultivades</h2><p class="mt-1 text-lg italic text-muted/90 [text-shadow:0_2px_4px_rgb(0_0_0/.25)]">580,00 €</p>
    </article>
  </section>
  <nav class="mt-10 flex flex-wrap items-center justify-between gap-4" aria-label="Paginació"><div><label class="relative inline-flex"><span class="sr-only">Articles per pàgina</span><select class="appearance-none rounded-md bg-colorPrimary py-2 pl-3 pr-9 text-sm font-semibold text-white"><option>6</option><option>12</option><option>24</option></select><i class="fa-solid fa-chevron-down pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[10px] text-white"></i></label></div>
  <div class="flex items-center gap-2"><a href="#" class="inline-flex items-center gap-2 rounded-md border border-colorPrimary px-4 py-1.5 text-sm text-colorPrimary transition-colors hover:bg-colorPrimary hover:text-white"><i class="fa-solid fa-arrow-left text-xs"></i> Anterior</a>
  <a href="#" class="flex size-8 items-center justify-center rounded-md bg-colorPrimary text-sm text-white transition-colors hover:bg-colorPrimary-hover" aria-current="page">1</a><a href="#" class="flex size-8 items-center justify-center rounded-md bg-colorPrimary text-sm text-white transition-colors hover:bg-colorPrimary-hover">2</a><a href="#" class="flex size-8 items-center justify-center rounded-md bg-colorPrimary text-sm text-white transition-colors hover:bg-colorPrimary-hover">3</a><a href="#" class="flex size-8 items-center justify-center rounded-md bg-colorPrimary text-sm text-white transition-colors hover:bg-colorPrimary-hover">…</a>
  <a href="#" class="inline-flex items-center gap-2 rounded-md bg-colorPrimary px-4 py-1.5 text-sm text-white transition-colors hover:bg-colorPrimary-hover">Següent <i class="fa-solid fa-arrow-right text-xs"></i></a></div></nav>
</div>
HTML;
// ClientLayout muestra el aviso de cesta vacía junto al menú de la cuenta.
require __DIR__ . '/ClientLayout.php';
