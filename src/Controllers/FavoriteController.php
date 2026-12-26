<?php

declare(strict_types=1);

namespace Market\Controllers;

use Market\Models\Favorites;
use Market\{Request, Response};

final class FavoriteController extends Controller
{
    public function index(): Response
    {
        $ids = (new Favorites($this->app->db))->ids($this->app->user['id']);

        return $this->view('favorites', ['title' => 'Favoritos', 'products' => $this->app->products->byIds($ids)]);
    }

    public function toggle(Request $request): Response
    {
        $added = (new Favorites($this->app->db))->toggle($this->app->user['id'], $request->int('product_id'));
        $notice = $added ? 'Guardado en favoritos.' : 'Quitado de favoritos.';
        if ($request->partial) {
            return new Response('', 200, ['X-Aviso' => rawurlencode($notice), 'X-Favorito' => $added ? 'true' : 'false']);
        }

        return $this->redirect($request->back(), $notice);
    }
}
