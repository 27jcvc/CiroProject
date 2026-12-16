<?php
// Mapa de navegación. Los alias conservan enlaces antiguos y las acciones indican qué controlador atiende cada página.
// Por ejemplo, home_productes lleva al catálogo actual mediante la acción shop.
// Los alias conservan enlaces antiguos. Las rutas se resuelven desde app/Controllers.
return [
    // Un alias traduce un nombre antiguo a la acción actual y permite conservar enlaces guardados sin
    // duplicar controladores.
    'aliases' => [
        'inicio' => 'home', 'inici' => 'home', 'home_publicacions' => 'home',
        'contacte' => 'contact', 'contacto' => 'contact',
        'home_productes' => 'shop', 'tienda_favoritos_login' => 'shop',
    ],
    'actions' => [
        'home' => 'PublicController', 'contact' => 'PublicController',
        'shop' => 'Shop/ShopController',
        'login' => 'Auth/LoginController', 'logout' => 'Auth/LogoutController',
        'register' => 'Auth/RegisterController', 'forgot-password' => 'Auth/ForgotPasswordController',
        'client' => 'Client/ClientController', 'admin' => 'Admin/AdminController',
        'ajax' => 'Api/AjaxController', 'api' => 'Api/ApiController',
    ],
];
