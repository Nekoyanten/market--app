<?php

declare(strict_types=1);

namespace Market;

use Market\Models\{Cart, Favorites, Products, Sellers, Users};

/** Recibe cada petición, revisa los permisos y llama al controlador. */
final class App
{
    public readonly Users $users;
    public readonly Products $products;
    public readonly Sellers $sellers;
    public readonly View $view;
    public ?array $user = null;
    /** El emprendimiento de la cuenta, aprobado o no. */
    public ?array $seller = null;
    public Cart $cart;

    public function __construct(public readonly Database $db, public readonly Session $session)
    {
        $this->users = new Users($db);
        $this->products = new Products($db);
        $this->sellers = new Sellers($db);
        $this->view = new View();
    }

    public function handle(Request $request): Response
    {
        try {
            $response = $this->dispatch($request);
        } catch (NotFound) {
            $response = $this->error(404, 'No encontramos esta página', 'Puede que el enlace haya cambiado.');
        } catch (\Throwable $error) {
            error_log((string) $error);
            $response = $this->error(500, 'Algo falló de nuestro lado', 'Intenta de nuevo en un momento.');
        }

        return $this->secure($response);
    }

    private function dispatch(Request $request): Response
    {
        $this->identify();
        [$access, $action, $params] = $this->match($request);
        if ($request->method === 'POST' && !hash_equals($this->session->token(), $request->input('csrf'))) {
            return $this->error(403, 'El formulario venció', 'Vuelve atrás, recarga la página e intenta de nuevo.');
        }
        if ($access === 'guest' && $this->user) {
            return Response::redirect('/');
        }
        if (in_array($access, ['user', 'seller', 'admin'], true) && !$this->user) {
            $target = $request->method === 'GET' ? $request->path : $request->back();

            return Response::redirect('/entrar?volver=' . rawurlencode($target));
        }
        if ($access === 'admin' && $this->user['role'] !== 'admin') {
            return $this->error(403, 'No tienes permiso', 'Esta sección es solo para administración.');
        }
        // El panel es solo para emprendimientos aprobados; los demás ven en qué va su solicitud
        if ($access === 'seller' && ($this->seller['status'] ?? null) !== 'approved') {
            $this->session->set('notice', $this->seller ? 'Tu emprendimiento todavía no está aprobado.' : 'Primero registra tu emprendimiento.');

            return Response::redirect('/vender');
        }
        $request->params = $params;
        [$class, $method] = $action;
        $result = (new $class($this))->$method($request);

        return is_string($result) ? new Response($result) : $result;
    }

    /** En cada petición se confirma que la cuenta siga activa y con la misma contraseña. */
    public function identify(): void
    {
        $this->user = $this->seller = null;
        if ($id = $this->session->get('user_id')) {
            $user = $this->users->find($id);
            if ($user && $user['status'] && hash_equals($this->users->fingerprint($user), (string) $this->session->get('fingerprint'))) {
                $this->user = $user;
            } else {
                $this->session->clear();
            }
        }
        $this->seller = $this->user ? $this->sellers->forUser($this->user['id']) : null;
        $this->cart = new Cart($this->db, $this->session, $this->user['id'] ?? null);
        $this->view->shared = [
            'user' => $this->user, 'seller' => $this->seller, 'cart' => $this->cart, 'token' => $this->session->token(), 'path' => '/',
            'favorites' => $this->user ? (new Favorites($this->db))->ids($this->user['id']) : [],
            'title' => 'Mercado Vecino', 'side' => false, 'notice' => null,
        ];
    }

    public function login(array $user): void
    {
        $guest = $this->cart->guestItems();
        $this->session->renew();
        $this->session->set('cart', []);
        $this->session->set('user_id', $user['id']);
        $this->session->set('fingerprint', $this->users->fingerprint($user));
        $this->identify();
        foreach ($guest as $productId => $quantity) {
            $this->cart->add($productId, $quantity);
        }
    }

    private function match(Request $request): array
    {
        $this->view->shared['path'] = $request->path;
        $this->view->shared['notice'] = $request->partial ? null : $this->session->pull('notice');
        foreach (require __DIR__ . '/routes.php' as [$method, $pattern, $access, $action]) {
            $regex = '~^' . str_replace(['{id}', '{slug}', '{key}'], ['(?<id>[1-9]\d{0,17})', '(?<slug>[a-z0-9-]+)', '(?<key>[a-f0-9]{32})'], $pattern) . '$~D';
            if ($method === $request->method && preg_match($regex, $request->path, $params)) {
                return [$access, $action, $params];
            }
        }
        throw new NotFound();
    }

    private function error(int $status, string $heading, string $text): Response
    {
        try {
            $body = $this->view->render('error', compact('status', 'heading', 'text') + ['title' => $heading]);
        } catch (\Throwable) { // por ejemplo, si no hay conexión a la base de datos
            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            $body = '<!doctype html><html lang="es"><meta charset="utf-8"><title>Mercado Vecino</title><h1>' . e($heading) . '</h1><p>' . e($text);
        }

        return new Response($body, $status);
    }

    private function secure(Response $response): Response
    {
        $response->headers += [
            // Solo se cargan archivos propios: aunque alguien logre meter un script, el navegador no lo ejecuta.
            // blob: deja ver la foto elegida antes de subirla.
            'Content-Security-Policy' => "default-src 'self'; img-src 'self' blob:; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'",
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'same-origin',
            'Cache-Control' => 'no-store',
        ];

        return $response;
    }
}
