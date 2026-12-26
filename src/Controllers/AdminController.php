<?php

declare(strict_types=1);

namespace Market\Controllers;

use Market\Models\Sellers;
use Market\{NotFound, Rejected, Request, Response, Validator};

final class AdminController extends Controller
{
    public function users(Request $request): Response
    {
        $text = mb_substr($request->query('q'), 0, 60);

        return $this->view('admin/users', ['title' => 'Usuarios', 'text' => $text, 'users' => $this->app->users->search($text)]);
    }

    public function editUser(Request $request): Response
    {
        return $this->form($this->find($request));
    }

    public function updateUser(Request $request): Response
    {
        $person = $this->find($request);
        $check = new Validator($request);
        $data = $check->profile();
        $active = $request->input('status') === '1';
        if (!$active && $person['id'] === $this->app->user['id']) {
            $check->errors['general'] = 'No puedes desactivar tu propia cuenta.';
        }
        if (!$check->errors) {
            try {
                $this->app->users->update($person['id'], $data);
                $this->app->users->setStatus($person['id'], $active);

                return $this->redirect('/admin/usuarios', 'Cambios guardados.');
            } catch (Rejected $error) {
                $check->errors['general'] = $error->getMessage();
            }
        }

        return $this->form(['status' => $active] + $data + $person, $check->errors, 422);
    }

    public function deleteUser(Request $request): Response
    {
        $person = $this->find($request);
        if ($person['id'] === $this->app->user['id']) {
            return $this->redirect('/admin/usuarios', 'No puedes borrar tu propia cuenta.');
        }
        $this->app->users->delete($person['id']);

        return $this->redirect('/admin/usuarios', 'Cuenta borrada.');
    }

    public function products(): Response
    {
        return $this->view('admin/products', ['title' => 'Productos', 'products' => $this->app->products->forAdmin()]);
    }

    public function updateProduct(Request $request): Response
    {
        $product = $this->app->products->find($request->id()) ?? throw new NotFound();
        [$price, $previous, $stock] = [$request->int('price'), $request->int('previous_price') ?: null, $request->int('stock')];
        $limit = 100_000_000;
        if ($price < 1 || $price > $limit || $stock < 0 || $stock > 100_000 || !ctype_digit($request->input('stock'))) {
            return $this->redirect('/admin/productos', "No se guardó {$product['name']}: revisa el precio y las unidades.");
        }
        if ($previous !== null && ($previous <= $price || $previous > $limit)) {
            return $this->redirect('/admin/productos', "No se guardó {$product['name']}: el precio anterior debe ser mayor que el actual.");
        }
        $this->app->products->update($product['id'], $price, $previous, $stock, $request->input('active') === '1');

        return $this->redirect('/admin/productos', "{$product['name']} quedó actualizado.");
    }

    public function sellers(Request $request): Response
    {
        $status = $request->query('estado');
        if ($status !== '' && !isset(Sellers::STATUS[$status])) {
            throw new NotFound();
        }

        return $this->view('admin/sellers', ['title' => 'Emprendimientos', 'status' => $status, 'sellers' => $this->app->sellers->forAdmin($status)]);
    }

    /** Aprobar, pausar o rechazar. Pausar esconde los productos sin borrar nada. */
    public function reviewSeller(Request $request): Response
    {
        $seller = $this->app->sellers->find($request->id()) ?? throw new NotFound();
        $note = mb_substr($request->input('note'), 0, 300);
        try {
            $this->app->sellers->review($seller['id'], $request->input('status'), $note);
        } catch (Rejected $error) {
            return $this->redirect('/admin/emprendedores', $error->getMessage());
        }

        return $this->redirect('/admin/emprendedores', "{$seller['name']}: " . mb_strtolower(Sellers::STATUS[$request->input('status')]) . '.');
    }

    private function find(Request $request): array
    {
        return $this->app->users->find($request->id()) ?? throw new NotFound();
    }

    private function form(array $person, array $errors = [], int $status = 200): Response
    {
        return $this->view('admin/user', compact('person', 'errors') + ['title' => 'Editar usuario'], $status);
    }
}
