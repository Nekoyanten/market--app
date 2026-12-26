<?php

declare(strict_types=1);

namespace Market\Controllers;

use Market\Models\Orders;
use Market\{NotFound, Rejected, Request, Response, Validator};

final class OrderController extends Controller
{
    public function form(): Response
    {
        if (!$this->app->cart->items()) {
            return $this->redirect('/carrito');
        }

        return $this->page(['delivery' => 'domicilio', 'address' => $this->app->user['address'], 'mobile_number' => $this->app->user['mobile_number']]);
    }

    public function place(Request $request): Response
    {
        $check = new Validator($request);
        $delivery = $request->input('delivery') === 'retiro' ? 'retiro' : 'domicilio';
        $data = [
            'delivery' => $delivery,
            'address' => $check->text('address', 200, 'Escribe la dirección de entrega.', $delivery === 'domicilio'),
            'mobile_number' => $check->mobile(),
        ];
        if ($check->errors) {
            return $this->page($data, $check->errors, 422);
        }
        // Si un precio o el cupón cambiaron desde que se abrió la página, se muestra el total nuevo antes de comprar
        $totals = $this->app->cart->totals($delivery === 'domicilio');
        if ($this->app->cart->items() && $request->int('amount') !== $totals->subtotal - $totals->discount) {
            return $this->page($data, ['general' => 'Los precios cambiaron. Revisa el total antes de confirmar.'], 409);
        }
        try {
            $id = (new Orders($this->app->db))->place($this->app->user['id'], $delivery, $data['address'], $data['mobile_number'], $this->app->cart->coupon()['code'] ?? null);
        } catch (Rejected $error) {
            return $this->redirect('/carrito', $error->getMessage());
        }
        $this->app->cart->forget();

        return $this->redirect("/pedidos/$id", 'Pedido confirmado. Cada emprendimiento verá su parte.');
    }

    public function index(): Response
    {
        return $this->view('orders', ['title' => 'Mis pedidos', 'orders' => (new Orders($this->app->db))->forUser($this->app->user['id'])]);
    }

    public function show(Request $request): Response
    {
        $order = (new Orders($this->app->db))->find($request->id(), $this->app->user['id']) ?? throw new NotFound();

        return $this->view('order', ['title' => "Pedido {$order['id']}", 'order' => $order]);
    }

    private function page(array $data, array $errors = [], int $status = 200): Response
    {
        return $this->view('checkout', compact('data', 'errors') + ['title' => 'Confirmar pedido'], $status);
    }
}
