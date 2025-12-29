<?php

ini_set('session.gc_maxlifetime', $config['session']['lifetime']);
ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_samesite', 'Lax');

if ($config['session']['driver'] === 'file')
    session_save_path(__DIR__ . DIRECTORY_SEPARATOR . '..' .
        DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'sessions');

session_name($config['session']['name'] ?? session_name());

if (isset($_COOKIE[session_name()])) {
    session_start();
    session_write_close();

    $sessionParams = session_get_cookie_params();
    unset($sessionParams['lifetime']);
    $sessionParams['expires'] = time() + $config['session']['lifetime'];

    setcookie(session_name(), session_id(), $sessionParams);
}
