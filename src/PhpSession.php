<?php

declare(strict_types=1);

namespace Market;

final class PhpSession extends Session
{
    public function __construct()
    {
        $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        session_name($https ? '__Host-market' : 'market');
        session_start([
            'cookie_httponly' => true,   // JavaScript no puede leer la cookie
            'cookie_samesite' => 'Lax',  // otra página no puede usarla para enviar formularios
            'cookie_secure' => $https,
            'cookie_path' => '/',
            'use_strict_mode' => true,
        ]);
        $this->data = &$_SESSION;
    }

    public function renew(): void
    {
        session_regenerate_id(true);
    }
}
