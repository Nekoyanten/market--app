<?php

declare(strict_types=1);

use Market\Controllers\{AccountController, AdminController, CartController, FavoriteController, OrderController, PanelController, SellerController, ShopController};

// Cada ruta dice quién puede entrar:
//   'all' todos · 'guest' sin sesión · 'user' con sesión · 'seller' con un emprendimiento aprobado · 'admin' administración
return [
    ['GET',  '/',                          'all',    [ShopController::class, 'home']],
    ['GET',  '/catalogo',                  'all',    [ShopController::class, 'catalog']],
    ['GET',  '/producto/{slug}',           'all',    [ShopController::class, 'product']],
    ['GET',  '/imagen/{key}',              'all',    [ShopController::class, 'image']],
    ['GET',  '/proyecto',                  'all',    [ShopController::class, 'about']],
    ['GET',  '/emprendedores',             'all',    [SellerController::class, 'index']],
    ['GET',  '/emprendedor/{slug}',        'all',    [SellerController::class, 'show']],

    ['GET',  '/carrito',                   'all',    [CartController::class, 'show']],
    ['POST', '/carrito',                   'all',    [CartController::class, 'add']],
    ['POST', '/carrito/cantidad',          'all',    [CartController::class, 'update']],
    ['POST', '/carrito/cupon',             'all',    [CartController::class, 'coupon']],

    ['GET',  '/entrar',                    'guest',  [AccountController::class, 'loginForm']],
    ['POST', '/entrar',                    'guest',  [AccountController::class, 'login']],
    ['GET',  '/registro',                  'guest',  [AccountController::class, 'registerForm']],
    ['POST', '/registro',                  'guest',  [AccountController::class, 'register']],
    ['POST', '/salir',                     'user',   [AccountController::class, 'logout']],
    ['GET',  '/cuenta',                    'user',   [AccountController::class, 'show']],
    ['POST', '/cuenta',                    'user',   [AccountController::class, 'update']],
    ['POST', '/cuenta/clave',              'user',   [AccountController::class, 'password']],
    ['GET',  '/foto/{key}',                'user',   [AccountController::class, 'photo']],

    ['GET',  '/favoritos',                 'user',   [FavoriteController::class, 'index']],
    ['POST', '/favoritos',                 'user',   [FavoriteController::class, 'toggle']],
    ['GET',  '/pagar',                     'user',   [OrderController::class, 'form']],
    ['POST', '/pagar',                     'user',   [OrderController::class, 'place']],
    ['GET',  '/pedidos',                   'user',   [OrderController::class, 'index']],
    ['GET',  '/pedidos/{id}',              'user',   [OrderController::class, 'show']],

    ['GET',  '/vender',                    'all',    [SellerController::class, 'apply']],
    ['POST', '/vender',                    'user',   [SellerController::class, 'submit']],
    ['GET',  '/panel',                     'seller', [PanelController::class, 'home']],
    ['GET',  '/panel/tienda',              'seller', [PanelController::class, 'store']],
    ['POST', '/panel/tienda',              'seller', [PanelController::class, 'updateStore']],
    ['GET',  '/panel/productos',           'seller', [PanelController::class, 'products']],
    ['GET',  '/panel/productos/nuevo',     'seller', [PanelController::class, 'newProduct']],
    ['POST', '/panel/productos',           'seller', [PanelController::class, 'createProduct']],
    ['GET',  '/panel/productos/{id}',      'seller', [PanelController::class, 'editProduct']],
    ['POST', '/panel/productos/{id}',      'seller', [PanelController::class, 'updateProduct']],
    ['GET',  '/panel/pedidos',             'seller', [PanelController::class, 'orders']],
    ['POST', '/panel/pedidos/{id}',        'seller', [PanelController::class, 'advance']],

    ['GET',  '/admin/emprendedores',       'admin',  [AdminController::class, 'sellers']],
    ['POST', '/admin/emprendedores/{id}',  'admin',  [AdminController::class, 'reviewSeller']],
    ['GET',  '/admin/usuarios',            'admin',  [AdminController::class, 'users']],
    ['GET',  '/admin/usuarios/{id}',       'admin',  [AdminController::class, 'editUser']],
    ['POST', '/admin/usuarios/{id}',       'admin',  [AdminController::class, 'updateUser']],
    ['POST', '/admin/usuarios/{id}/borrar', 'admin', [AdminController::class, 'deleteUser']],
    ['GET',  '/admin/productos',           'admin',  [AdminController::class, 'products']],
    ['POST', '/admin/productos/{id}',      'admin',  [AdminController::class, 'updateProduct']],
];
