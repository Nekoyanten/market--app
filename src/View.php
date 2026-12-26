<?php

declare(strict_types=1);

namespace Market;

final class View
{
    /** @var array<string, mixed> datos que todas las vistas reciben */
    public array $shared = [];

    public function render(string $template, array $data = []): string
    {
        return $this->partial('layout', $data + ['content' => $this->partial($template, $data)]);
    }

    public function partial(string $__template, array $__data = []): string
    {
        // Los nombres con guiones bajos evitan que un dato de la vista choque con los de esta función
        extract($__data + $this->shared, EXTR_SKIP);
        $csrf = '<input type="hidden" name="csrf" value="' . e($this->shared['token'] ?? '') . '">';
        ob_start();
        require __DIR__ . "/../views/$__template.php";

        return (string) ob_get_clean();
    }
}
