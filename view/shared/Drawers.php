<?php /* Los botones de cierre usan type="button" para que cerrar un panel nunca provoque el envío de un
   formulario asociado. */
// El aviso de favoritos empieza oculto. shop.js lo muestra y gestiona el cierre. ?>
    <div id="auth-modal" class="hidden" role="dialog" aria-modal="true" aria-labelledby="auth-modal-title">
        <div id="auth-modal-overlay"></div>
        <section>
            <button type="button" id="auth-modal-close" aria-label="Tancar">×</button>
            <span aria-hidden="true">♥</span>
            <h2 id="auth-modal-title">Guarda els teus preferits</h2>
            <p>Inicia sessió o crea un compte per desar les joies que t'agraden i trobar-les quan vulguis.</p>
            <a href="index.php?action=login&amp;redirect=shop">Iniciar sessió</a>
            <a href="index.php?action=register&amp;redirect=shop">Crear compte</a>
            <button type="button" data-auth-close>Continuar sense compte</button>
        </section>
    </div>

    <!-- CALAIX DEL CARRET -->
    <div id="cart-overlay" class="hidden fixed inset-0 bg-black/50 z-40"></div>
    <aside id="cart-drawer" role="dialog" aria-modal="true" aria-labelledby="cart-drawer-title"
        class="fixed top-0 right-0 h-full w-full max-w-md bg-white z-50 flex flex-col shadow-xl translate-x-full invisible transition-[transform,visibility] duration-300 motion-reduce:transition-none">
        <div class="flex items-start justify-between px-6 pt-6 pb-4 border-b border-colorLine">
            <div>
                <h2 id="cart-drawer-title" class="text-2xl italic font-medium text-colorTitol"><span class="commerce-icon commerce-cart text-colorPrimary text-lg mr-2" aria-hidden="true"></span>La meva cistella</h2>
                <p id="cart-drawer-count" class="text-sm text-colorSubtitol mt-1 ml-7">0 articles</p>
            </div>
            <button type="button" id="cart-close" aria-label="Tancar la cistella" class="w-9 h-9 text-xl cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </div>
        <div id="cart-drawer-body" class="flex-1 overflow-y-auto px-6"></div>
        <div id="cart-drawer-foot" class="px-6 py-6 border-t border-colorLine"></div>
    </aside>

    <!-- CALAIX DELS PREFERITS -->
    <div id="wishlist-overlay" class="hidden fixed inset-0 bg-black/50 z-40"></div>
    <aside id="wishlist-drawer" role="dialog" aria-modal="true" aria-labelledby="wishlist-drawer-title"
        class="fixed top-0 right-0 h-full w-full max-w-md bg-white z-50 flex flex-col shadow-xl translate-x-full invisible transition-[transform,visibility] duration-300 motion-reduce:transition-none">
        <div class="flex items-start justify-between px-6 pt-6 pb-4 border-b border-colorLine">
            <div>
                <h2 id="wishlist-drawer-title" class="text-2xl italic font-medium text-colorTitol"><span class="commerce-icon commerce-heart text-colorPrimary text-lg mr-2" aria-hidden="true"></span>Els meus preferits</h2>
                <p id="wishlist-drawer-count" class="text-sm text-colorSubtitol mt-1 ml-7">0 articles</p>
            </div>
            <button type="button" id="wishlist-close" aria-label="Tancar els preferits" class="w-9 h-9 text-xl cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-colorPrimary focus-visible:ring-offset-2"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
        </div>
        <div id="wishlist-drawer-body" class="flex-1 overflow-y-auto px-6"></div>
        <div id="wishlist-drawer-foot" class="px-6 py-6 border-t border-colorLine"></div>
    </aside>
