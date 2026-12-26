<?php

declare(strict_types=1);

namespace Market\Controllers;

use Market\Models\Images;
use Market\{NotFound, Request, Response};

final class ShopController extends Controller
{
    public function home(): Response
    {
        $deals = $this->app->products->search(deals: true, limit: 4);
        $shown = array_column($deals, 'id');
        $new = array_filter($this->app->products->search(limit: 12), fn ($p) => !in_array($p['id'], $shown, true));

        return $this->view('home', [
            'title' => 'Mercado Vecino', 'side' => $this->side(), 'deals' => $deals,
            'new' => array_slice($new, 0, 4), 'categories' => $this->app->products->categories(),
            'sellers' => array_slice($this->app->sellers->approved(), 0, 3), 'impact' => $this->app->products->impact(),
        ]);
    }

    public function catalog(Request $request): Response
    {
        $filters = ['q' => mb_substr($request->query('q'), 0, 60), 'categoria' => $request->query('categoria'), 'orden' => $request->query('orden'), 'ofertas' => $request->query('ofertas')];
        $categories = $this->app->products->categories();
        $names = array_column($categories, 'name', 'slug');
        if ($filters['categoria'] !== '' && !isset($names[$filters['categoria']])) {
            throw new NotFound();
        }
        $heading = match (true) {
            $filters['q'] !== '' => "Resultados para «{$filters['q']}»",
            $filters['categoria'] !== '' => $names[$filters['categoria']],
            $filters['ofertas'] !== '' => 'Ofertas',
            default => 'Catálogo',
        };
        $products = $this->app->products->search($filters['q'], $filters['categoria'], $filters['ofertas'] !== '', $filters['orden']);

        return $this->view('catalog', compact('filters', 'categories', 'heading', 'products') + ['title' => $heading, 'side' => $this->side()]);
    }

    public function product(Request $request): Response
    {
        $product = $this->app->products->findBySlug($request->params['slug']) ?? throw new NotFound();
        $side = $this->side(except: $product['id']);
        $seen = array_diff($this->app->session->get('seen', []), [$product['id']]);
        $this->app->session->set('seen', array_slice([$product['id'], ...$seen], 0, 5));
        $fromSeller = array_filter($this->app->products->search(seller: $product['seller_id']), fn ($p) => $p['id'] !== $product['id']);
        $shown = [$product['id'], ...array_column($fromSeller, 'id')];
        $related = array_filter($this->app->products->search(category: $product['category']), fn ($p) => !in_array($p['id'], $shown, true));

        return $this->view('product', compact('product', 'side') + [
            'title' => $product['name'], 'fromSeller' => array_slice($fromSeller, 0, 4), 'related' => array_slice($related, 0, 4),
        ]);
    }

    /** Fotos que suben los emprendimientos. La clave cambia con cada foto nueva, así que el navegador puede guardarla un año. */
    public function image(Request $request): Response
    {
        $image = (new Images($this->app->db))->find($request->params['key']) ?? throw new NotFound();

        return new Response($image['content'], 200, ['Content-Type' => $image['type'], 'Cache-Control' => 'public, max-age=31536000, immutable']);
    }

    public function about(): Response
    {
        return $this->view('about', ['title' => 'Cómo está hecho']);
    }

    /** La columna derecha: sugerencias y productos vistos. */
    private function side(int $except = 0): array
    {
        $seen = array_slice(array_values(array_diff($this->app->session->get('seen', []), [$except])), 0, 4);

        return [
            'suggestions' => $this->app->products->suggestions(array_column($this->app->cart->items(), 'id')),
            'seen' => $this->app->products->byIds($seen),
        ];
    }
}
