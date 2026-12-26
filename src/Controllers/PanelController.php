<?php

declare(strict_types=1);

namespace Market\Controllers;

use Market\Models\{Images, Orders};
use Market\{NotFound, Rejected, Request, Response, Validator};

/**
 * El panel de cada emprendimiento. Las rutas son 'seller': App ya comprobó que la cuenta tiene un emprendimiento aprobado.
 * Todo se busca con el id del emprendimiento de la sesión, nunca con uno que venga del formulario.
 */
final class PanelController extends Controller
{
    public function home(): Response
    {
        $orders = new Orders($this->app->db);
        $products = $this->app->products->forSeller($this->seller());

        return $this->view('panel/home', [
            'title' => 'Mi emprendimiento',
            'counts' => $orders->countsForSeller($this->seller()),
            'pending' => array_slice($orders->forSeller($this->seller(), 'nuevo'), 0, 5),
            'products' => count(array_filter($products, fn ($p) => $p['active'])),
            'low' => array_values(array_filter($products, fn ($p) => $p['active'] && $p['stock'] <= 3)),
        ]);
    }

    public function store(): Response
    {
        return $this->storePage($this->app->seller);
    }

    public function updateStore(Request $request): Response
    {
        $check = new Validator($request);
        $data = $check->store();
        if ($check->errors) {
            return $this->storePage($data, $check->errors, 422);
        }
        try {
            if ($file = $request->file('photo')) {
                $this->uploaded($file);
                $images = new Images($this->app->db);
                $images->forget($this->app->sellers->setPhoto($this->seller(), $images->store($this->app->user['id'], $file['tmp_name'], 1200, 600)));
            }
        } catch (Rejected $error) {
            return $this->storePage($data, ['photo' => $error->getMessage()], 422);
        }
        $this->app->sellers->update($this->seller(), $data);

        return $this->redirect('/panel/tienda', 'Datos del emprendimiento guardados.');
    }

    public function products(): Response
    {
        return $this->view('panel/products', ['title' => 'Mis productos', 'products' => $this->app->products->forSeller($this->seller())]);
    }

    public function newProduct(): Response
    {
        return $this->productPage(['active' => true, 'category_id' => 0]);
    }

    public function createProduct(Request $request): Response
    {
        $check = new Validator($request);
        $data = $check->product(array_column($this->app->products->categories(), 'id'));
        $file = $request->file('image');
        if (!$file && !isset($check->errors['image'])) {
            $check->errors['image'] = 'Sube una foto del producto.';
        }
        if ($check->errors) {
            return $this->productPage($data, $check->errors, 422);
        }
        try {
            $this->uploaded($file);
            $image = (new Images($this->app->db))->store($this->app->user['id'], $file['tmp_name'], 720, 800);
        } catch (Rejected $error) {
            return $this->productPage($data, ['image' => $error->getMessage()], 422);
        }
        $this->app->products->create($this->seller(), $data, $image);

        return $this->redirect('/panel/productos', "{$data['name']} ya está en la feria.");
    }

    public function editProduct(Request $request): Response
    {
        return $this->productPage($this->owned($request));
    }

    public function updateProduct(Request $request): Response
    {
        $product = $this->owned($request);
        $check = new Validator($request);
        $data = $check->product(array_column($this->app->products->categories(), 'id'));
        if ($check->errors) {
            return $this->productPage($data + $product, $check->errors, 422);
        }
        try {
            if ($file = $request->file('image')) {
                $this->uploaded($file);
                $images = new Images($this->app->db);
                $images->forget($this->app->products->setImage($product['id'], $images->store($this->app->user['id'], $file['tmp_name'], 720, 800)));
            }
        } catch (Rejected $error) {
            return $this->productPage($data + $product, ['image' => $error->getMessage()], 422);
        }
        $this->app->products->edit($product['id'], $data);

        return $this->redirect('/panel/productos', "{$data['name']} quedó actualizado.");
    }

    public function orders(Request $request): Response
    {
        $status = $request->query('estado');
        if ($status !== '' && !isset(Orders::STATUS[$status])) {
            throw new NotFound();
        }

        return $this->view('panel/orders', ['title' => 'Pedidos recibidos', 'status' => $status, 'orders' => (new Orders($this->app->db))->forSeller($this->seller(), $status)]);
    }

    public function advance(Request $request): Response
    {
        $status = $request->input('status');
        try {
            (new Orders($this->app->db))->advance($request->id(), $this->seller(), $status);
        } catch (Rejected $error) {
            return $this->redirect($request->back(), $error->getMessage());
        }

        return $this->redirect($request->back(), "Pedido {$request->id()}: " . mb_strtolower(Orders::STATUS[$status]) . '.');
    }

    private function seller(): int
    {
        return $this->app->seller['id'];
    }

    private function owned(Request $request): array
    {
        return $this->app->products->findOwned($request->id(), $this->seller()) ?? throw new NotFound();
    }

    private function uploaded(array $file): void
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Rejected('Usa una imagen JPG, PNG o WebP de hasta 5 MB.');
        }
    }

    private function storePage(array $data, array $errors = [], int $status = 200): Response
    {
        return $this->view('panel/store', compact('data', 'errors') + ['title' => 'Mi emprendimiento'], $status);
    }

    private function productPage(array $product, array $errors = [], int $status = 200): Response
    {
        return $this->view('panel/product', compact('product', 'errors') + [
            'title' => isset($product['id']) ? "Editar {$product['name']}" : 'Nuevo producto',
            'categories' => $this->app->products->categories(),
        ], $status);
    }
}
