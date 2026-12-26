<?php

declare(strict_types=1);

namespace Market\Controllers;

use Market\{NotFound, Rejected, Request, Response, Validator};

/** Lo público de los emprendimientos y la solicitud para vender. */
final class SellerController extends Controller
{
    public function index(Request $request): Response
    {
        $neighborhoods = $this->app->sellers->neighborhoods();
        $barrio = $request->query('barrio');
        if ($barrio !== '' && !in_array($barrio, $neighborhoods, true)) {
            throw new NotFound();
        }

        return $this->view('sellers', ['title' => 'Emprendimientos', 'sellers' => $this->app->sellers->approved($barrio)] + compact('neighborhoods', 'barrio'));
    }

    public function show(Request $request): Response
    {
        $seller = $this->app->sellers->findPublic($request->params['slug']) ?? throw new NotFound();

        return $this->view('seller', ['title' => $seller['name'], 'store' => $seller, 'products' => $this->app->products->search(seller: $seller['id'])]);
    }

    /** Explica cómo vender. Con sesión muestra el formulario o en qué va la solicitud. */
    public function apply(): Response
    {
        if (($this->app->seller['status'] ?? null) === 'approved') {
            return $this->redirect('/panel');
        }

        return $this->page(['phone' => $this->app->user['mobile_number'] ?? '']);
    }

    public function submit(Request $request): Response
    {
        if ($this->app->seller) {
            return $this->redirect('/vender', 'Tu cuenta ya tiene un emprendimiento.');
        }
        $check = new Validator($request);
        $data = $check->store();
        if ($request->input('accept') !== '1') {
            $check->errors['accept'] = 'Para vender, acepta las reglas de la feria.';
        }
        if (!$check->errors) {
            try {
                $this->app->sellers->apply($this->app->user['id'], $data);

                return $this->redirect('/vender', 'Recibimos tu solicitud. Te avisaremos aquí cuando la revisemos.');
            } catch (Rejected $error) {
                $check->errors['general'] = $error->getMessage();
            }
        }

        return $this->page($data, $check->errors, 422);
    }

    private function page(array $data, array $errors = [], int $status = 200): Response
    {
        return $this->view('sell', compact('data', 'errors') + ['title' => 'Vende en la feria'], $status);
    }
}
