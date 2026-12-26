<?php

declare(strict_types=1);

namespace Market\Controllers;

use Market\{App, Response};

abstract class Controller
{
    public function __construct(protected readonly App $app)
    {
    }

    protected function view(string $template, array $data = [], int $status = 200): Response
    {
        return new Response($this->app->view->render($template, $data), $status);
    }

    /** Vuelve a otra página con un aviso. */
    protected function redirect(string $path, ?string $notice = null): Response
    {
        if ($notice !== null) {
            $this->app->session->set('notice', $notice);
        }

        return Response::redirect($path);
    }
}
