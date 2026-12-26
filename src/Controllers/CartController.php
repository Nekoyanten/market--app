<?php

declare(strict_types=1);

namespace Market\Controllers;

use Market\{Rejected, Request, Response};

final class CartController extends Controller
{
    public function show(): Response
    {
        return $this->view('cart', ['title' => 'Carrito']);
    }

    public function add(Request $request): Response
    {
        $id = $request->int('product_id');
        $before = $this->app->cart->count();
        $this->app->cart->add($id);
        $added = $this->app->cart->count() > $before;

        return $this->answer($request, $added ? 'Agregado al carrito.' : 'No hay más unidades disponibles.');
    }

    public function update(Request $request): Response
    {
        $quantity = $request->int('quantity');
        $this->app->cart->set($request->int('product_id'), $quantity);

        return $this->answer($request, $quantity > 0 ? null : 'Producto quitado.');
    }

    public function coupon(Request $request): Response
    {
        try {
            $this->app->cart->applyCoupon($request->input('code'));

            return $this->answer($request, $request->input('code') === '' ? 'Cupón quitado.' : 'Cupón aplicado.');
        } catch (Rejected $error) {
            return $this->answer($request, $error->getMessage());
        }
    }

    /** Con JavaScript se cambia solo el carrito; sin JavaScript se recarga la página. */
    private function answer(Request $request, ?string $notice): Response
    {
        if (!$request->partial) {
            return $this->redirect($request->back(), $notice);
        }

        return new Response($this->app->view->partial('partials/cart'), 200, [
            'X-Aviso' => rawurlencode((string) $notice), 'X-Cantidad' => (string) $this->app->cart->count(),
        ]);
    }
}
