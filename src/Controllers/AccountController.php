<?php

declare(strict_types=1);

namespace Market\Controllers;

use Market\{NotFound, Rejected, Request, Response, Validator};

use function Market\safe_path;

final class AccountController extends Controller
{
    public function loginForm(Request $request): Response
    {
        return $this->view('login', ['title' => 'Entrar', 'email' => '', 'error' => null, 'back' => safe_path($request->query('volver'))]);
    }

    public function login(Request $request): Response
    {
        $email = $request->input('email');
        $back = safe_path($request->input('volver'));
        try {
            $user = $this->app->users->authenticate($email, $request->secret('password'));
            $error = 'El correo o la contraseña no coinciden.';
        } catch (Rejected $rejected) {
            [$user, $error] = [null, $rejected->getMessage()];
        }
        if (!$user) {
            return $this->view('login', compact('email', 'error', 'back') + ['title' => 'Entrar'], 422);
        }
        $this->app->login($user);

        return $this->redirect($back, "Hola, {$user['firstname']}.");
    }

    public function registerForm(Request $request): Response
    {
        return $this->view('register', ['title' => 'Crear cuenta', 'data' => [], 'errors' => [], 'back' => safe_path($request->query('volver'))]);
    }

    public function register(Request $request): Response
    {
        $check = new Validator($request);
        $data = $check->profile();
        $password = $check->newPassword();
        $back = safe_path($request->input('volver'));
        if (!$check->errors) {
            try {
                $this->app->login($this->app->users->create($data, $password));

                return $this->redirect($back, 'Tu cuenta está lista.');
            } catch (Rejected $error) {
                $check->errors['email'] = $error->getMessage();
            }
        }

        return $this->view('register', compact('data', 'back') + ['title' => 'Crear cuenta', 'errors' => $check->errors], 422);
    }

    public function logout(): Response
    {
        $this->app->session->clear();

        return $this->redirect('/', 'Cerraste la sesión.');
    }

    public function show(): Response
    {
        return $this->page($this->app->user);
    }

    public function update(Request $request): Response
    {
        $check = new Validator($request);
        $data = $check->profile();
        $id = $this->app->user['id'];
        // El correo es la llave de la cuenta: para cambiarlo se pide la contraseña
        if (mb_strtolower($data['email']) !== $this->app->user['email'] && !password_verify($request->secret('current_password'), $this->app->user['password'])) {
            $check->errors['current_password'] = 'Para cambiar el correo, escribe tu contraseña actual.';
        }
        if ($check->errors) {
            return $this->page($data, $check->errors, 422);
        }
        try {
            if ($file = $request->file('photo')) {
                if ($file['error'] !== UPLOAD_ERR_OK) {
                    throw new Rejected('Usa una imagen JPG, PNG o WebP de hasta 5 MB.');
                }
                $this->app->users->setPhoto($id, $file['tmp_name']);
            }
            $this->app->users->update($id, $data);
        } catch (Rejected $error) {
            return $this->page($data, ['general' => $error->getMessage()], 422);
        }

        return $this->redirect('/cuenta', 'Datos guardados.');
    }

    public function password(Request $request): Response
    {
        $check = new Validator($request);
        $password = $check->newPassword('new_password');
        if (!password_verify($request->secret('old_password'), $this->app->user['password'])) {
            $check->errors['old_password'] = 'Esa no es tu contraseña actual.';
        }
        if ($check->errors) {
            return $this->page($this->app->user, $check->errors, 422);
        }
        $this->app->users->setPassword($this->app->user['id'], $password);
        $this->app->login($this->app->users->find($this->app->user['id'])); // las demás sesiones quedan cerradas

        return $this->redirect('/cuenta', 'Contraseña cambiada. Cerramos tus otras sesiones.');
    }

    /** Cada foto la ven su dueño y la administración. */
    public function photo(Request $request): Response
    {
        $photo = $this->app->users->photo($request->params['key']);
        if (!$photo || ($photo['user_id'] !== $this->app->user['id'] && $this->app->user['role'] !== 'admin')) {
            throw new NotFound();
        }

        return new Response(base64_decode($photo['content']), 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, max-age=86400']);
    }

    private function page(array $data, array $errors = [], int $status = 200): Response
    {
        return $this->view('account', compact('data', 'errors') + ['title' => 'Mi cuenta'], $status);
    }
}
