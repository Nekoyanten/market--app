<?php

declare(strict_types=1);

namespace Market;

/** Revisa los datos de una persona. El navegador también avisa, pero eso se puede saltar. */
final class Validator
{
    /** @var array<string, string> campo => qué hay que corregir */
    public array $errors = [];

    public function __construct(private readonly Request $request)
    {
    }

    public function text(string $field, int $max, string $message, bool $required = true): string
    {
        $value = $this->request->input($field);
        if (($required && $value === '') || mb_strlen($value) > $max) {
            $this->errors[$field] = $value === '' ? $message : "Usa máximo $max letras.";
        }

        return $value;
    }

    public function email(): string
    {
        $value = $this->request->input('email');
        if (!filter_var($value, FILTER_VALIDATE_EMAIL) || strlen($value) > 200) {
            $this->errors['email'] = 'Escribe un correo válido.';
        }

        return $value;
    }

    public function mobile(string $field = 'mobile_number'): string
    {
        $value = $this->request->input($field);
        if (!preg_match('/^\+?[0-9][0-9 ]{6,18}$/D', $value)) {
            $this->errors[$field] = 'Escribe un teléfono de 7 dígitos o más.';
        }

        return $value;
    }

    /** Un número entero sin puntos ni letras, dentro de un rango. */
    public function number(string $field, int $min, int $max, string $message, bool $required = true): ?int
    {
        $value = str_replace('.', '', $this->request->input($field)); // «12.900» también vale
        if ($value === '' && !$required) {
            return null;
        }
        if (!ctype_digit($value) || (int) $value < $min || (int) $value > $max) {
            $this->errors[$field] = $message;

            return null;
        }

        return (int) $value;
    }

    /** Los datos públicos de un emprendimiento. */
    public function store(): array
    {
        return [
            'name' => $this->text('name', 60, 'Escribe el nombre del emprendimiento.'),
            'story' => $this->text('story', 600, 'Cuenta en pocas líneas qué haces.'),
            'neighborhood' => $this->text('neighborhood', 60, 'Escribe tu barrio.'),
            'phone' => $this->mobile('phone'),
            'pickup' => $this->text('pickup', 200, 'Di dónde y cuándo se puede retirar.'),
        ];
    }

    /** @param int[] $categories ids válidos */
    public function product(array $categories): array
    {
        $category = $this->request->int('category_id');
        if (!in_array($category, $categories, true)) {
            $this->errors['category_id'] = 'Elige una categoría.';
        }
        $data = [
            'category_id' => $category,
            'name' => $this->text('name', 60, 'Escribe el nombre del producto.'),
            'variant' => $this->text('variant', 60, 'Escribe el color, el tamaño o la presentación.'),
            'description' => $this->text('description', 500, 'Describe el producto.'),
            'price' => $this->number('price', 100, 100_000_000, 'Escribe un precio entre $ 100 y $ 100.000.000.'),
            'previous_price' => $this->number('previous_price', 101, 100_000_000, 'Escribe un número o deja el campo vacío.', false),
            'stock' => $this->number('stock', 0, 100_000, 'Escribe cuántas unidades tienes, de 0 a 100.000.'),
            'active' => $this->request->input('active') === '1',
        ];
        if ($data['previous_price'] !== null && $data['price'] !== null && $data['previous_price'] <= $data['price']) {
            $this->errors['previous_price'] = 'El precio anterior debe ser mayor que el actual.';
        }

        return $data;
    }

    public function newPassword(string $field = 'password'): string
    {
        $value = $this->request->secret($field);
        if (mb_strlen($value) < 10 || strlen($value) > 72) { // password_hash solo usa los primeros 72 bytes
            $this->errors[$field] = 'Usa entre 10 y 72 letras.';
        }

        return $value;
    }

    public function profile(): array
    {
        $ide = $this->request->input('ide_number');
        if ($ide !== '' && !preg_match('/^[0-9A-Za-z-]{4,15}$/D', $ide)) {
            $this->errors['ide_number'] = 'Usa de 4 a 15 letras o números.';
        }

        return [
            'firstname' => $this->text('firstname', 60, 'Escribe el nombre.'),
            'lastname' => $this->text('lastname', 60, 'Escribe el apellido.'),
            'email' => $this->email(),
            'mobile_number' => $this->mobile(),
            'ide_number' => $ide,
            'address' => $this->text('address', 200, '', false),
        ];
    }
}
