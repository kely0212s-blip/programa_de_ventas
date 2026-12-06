<?php
    ob_start(); // agarra cualquqier output no esperdo antes del headers

    define('ROOT_PATH', __DIR__ . '/');

    require ROOT_PATH . 'vendor/autoload.php';
    require ROOT_PATH . 'config/App.php';
    require ROOT_PATH . 'config/server.php';
    require ROOT_PATH . 'app/view/renderView.php';
//cambia el directorio detrabajo actual a la rai del proyecto//
    chdir(ROOT_PATH);

    // Errores: en producción NO se muestran al usuario (se guardan en el log del servidor).
    // Para depurar, pon APP_DEBUG en true en config/App.php.
    ini_set('display_errors', APP_DEBUG ? '1' : '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);

    // Sesión segura: la cookie no es accesible desde JavaScript (HttpOnly), no viaja en
    // peticiones de otros sitios (SameSite, frena CSRF) y solo se acepta un id creado por el servidor.
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name(APP_SESSION_NAME);
    session_start();

    // Vaciar el buffer al finalizar, incluso si se llama exit() desde un controller
    register_shutdown_function(function() {
        if (ob_get_level() > 0) {
            ob_end_flush();
        }
    });

    use App\Pos\Controller\FrontController;
    $frontController = new FrontController();
?>
