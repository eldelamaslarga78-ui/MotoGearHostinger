<?php
declare(strict_types=1);
/*
 * Front controller de la API.
 * Autoloader → bootstrap (cabeceras + sesión) → Contenedor → Router (?r=).
 */

require __DIR__ . '/src/Core/Autoloader.php';
(new \App\Core\Autoloader(__DIR__ . '/src'))->register();

define('MG_APP', true);

require __DIR__ . '/config.php';
require __DIR__ . '/src/Conexion.php';

/* ------------------------------ bootstrap ------------------------------- */

date_default_timezone_set('America/Bogota');

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=()');
header("Content-Security-Policy: default-src 'none'; frame-ancestors 'none'");
header('Cache-Control: no-store, max-age=0');

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => $https,
    'path'     => '/',
]);
ini_set('session.use_strict_mode', '1');
session_name('mgsid');
session_start();

/* ------------------------ contenedor de dependencias --------------------- */

$container = new \App\Core\Container();
$container->singleton(PDO::class, fn() => db());
$container->singleton(\App\Core\Sesion::class, fn() => new \App\Core\Sesion());
$container->singleton(
    \App\Repositories\Contracts\AuditoriaRepositoryInterface::class,
    fn($c) => new \App\Repositories\AuditoriaRepository($c->get(PDO::class))
);
$container->singleton(
    \App\Repositories\Contracts\UsuarioRepositoryInterface::class,
    fn($c) => new \App\Repositories\UsuarioRepository($c->get(PDO::class))
);
$container->singleton(
    \App\Core\Guard::class,
    fn($c) => new \App\Core\Guard(
        $c->get(\App\Repositories\Contracts\UsuarioRepositoryInterface::class),
        $c->get(\App\Repositories\Contracts\AuditoriaRepositoryInterface::class),
        $c->get(\App\Core\Sesion::class)
    )
);
$container->singleton(
    \App\Services\SeguridadService::class,
    fn($c) => new \App\Services\SeguridadService($c->get(\App\Repositories\Contracts\UsuarioRepositoryInterface::class))
);
$container->singleton(
    \App\Services\AuthService::class,
    fn($c) => new \App\Services\AuthService(
        $c->get(\App\Repositories\Contracts\UsuarioRepositoryInterface::class),
        $c->get(\App\Core\Sesion::class)
    )
);
$container->singleton(
    \App\Controllers\SeguridadController::class,
    fn($c) => new \App\Controllers\SeguridadController(
        $c->get(\App\Services\AuthService::class),
        $c->get(\App\Services\SeguridadService::class),
        $c->get(\App\Core\Sesion::class)
    )
);
$container->singleton(
    \App\Repositories\Contracts\CatalogoRepositoryInterface::class,
    fn($c) => new \App\Repositories\CatalogoRepository($c->get(PDO::class))
);
$container->singleton(
    \App\Services\ImagenService::class,
    fn($c) => new \App\Services\ImagenService(
        $c->get(PDO::class),
        $c->get(\App\Repositories\Contracts\CatalogoRepositoryInterface::class)
    )
);
$container->singleton(
    \App\Services\CatalogoService::class,
    fn($c) => new \App\Services\CatalogoService(
        $c->get(PDO::class),
        $c->get(\App\Repositories\Contracts\CatalogoRepositoryInterface::class)
    )
);
$container->singleton(
    \App\Controllers\CatalogoController::class,
    fn($c) => new \App\Controllers\CatalogoController(
        $c->get(\App\Services\CatalogoService::class),
        $c->get(\App\Services\ImagenService::class)
    )
);
$container->singleton(
    \App\Repositories\Contracts\PedidoRepositoryInterface::class,
    fn($c) => new \App\Repositories\PedidoRepository($c->get(PDO::class))
);
$container->singleton(
    \App\Services\PedidoService::class,
    fn($c) => new \App\Services\PedidoService(
        $c->get(PDO::class),
        $c->get(\App\Repositories\Contracts\PedidoRepositoryInterface::class)
    )
);
$container->singleton(
    \App\Controllers\PedidoController::class,
    fn($c) => new \App\Controllers\PedidoController($c->get(\App\Services\PedidoService::class))
);
$container->singleton(
    \App\Repositories\Contracts\CheckoutRepositoryInterface::class,
    fn($c) => new \App\Repositories\CheckoutRepository($c->get(PDO::class))
);
$container->singleton(
    \App\Repositories\Contracts\CrmRepositoryInterface::class,
    fn($c) => new \App\Repositories\CrmRepository($c->get(PDO::class))
);
$container->singleton(
    \App\Services\CrmService::class,
    fn($c) => new \App\Services\CrmService(
        $c->get(PDO::class),
        $c->get(\App\Repositories\Contracts\CrmRepositoryInterface::class)
    )
);
$container->singleton(
    \App\Core\Config::class,
    fn($c) => new \App\Core\Config($c->get(PDO::class))
);
$container->singleton(
    \App\Services\MailService::class,
    fn($c) => new \App\Services\MailService($c->get(\App\Core\Config::class))
);
$container->singleton(
    \App\Repositories\Contracts\OutboxRepositoryInterface::class,
    fn($c) => new \App\Repositories\OutboxRepository($c->get(PDO::class))
);
$container->singleton(
    \App\Services\OutboxService::class,
    fn($c) => new \App\Services\OutboxService(
        $c->get(\App\Repositories\Contracts\OutboxRepositoryInterface::class),
        $c->get(\App\Services\MailService::class)
    )
);
$container->singleton(
    \App\Repositories\Contracts\MarketingRepositoryInterface::class,
    fn($c) => new \App\Repositories\MarketingRepository($c->get(PDO::class))
);
$container->singleton(
    \App\Services\MarketingService::class,
    fn($c) => new \App\Services\MarketingService(
        $c->get(PDO::class),
        $c->get(\App\Repositories\Contracts\MarketingRepositoryInterface::class),
        $c->get(\App\Services\OutboxService::class),
        $c->get(\App\Services\CrmService::class),
        $c->get(\App\Core\Config::class)
    )
);
$container->singleton(
    \App\Controllers\MarketingController::class,
    fn($c) => new \App\Controllers\MarketingController($c->get(\App\Services\MarketingService::class))
);
$container->singleton(
    \App\Services\CheckoutService::class,
    fn($c) => new \App\Services\CheckoutService(
        $c->get(PDO::class),
        $c->get(\App\Repositories\Contracts\CheckoutRepositoryInterface::class),
        $c->get(\App\Services\CrmService::class),
        $c->get(\App\Services\MarketingService::class),
        $c->get(\App\Services\OutboxService::class)
    )
);
$container->singleton(
    \App\Controllers\CheckoutController::class,
    fn($c) => new \App\Controllers\CheckoutController($c->get(\App\Services\CheckoutService::class))
);
$container->singleton(
    \App\Controllers\CrmController::class,
    fn($c) => new \App\Controllers\CrmController($c->get(\App\Services\CrmService::class))
);
$container->singleton(
    \App\Repositories\Contracts\AdminRepositoryInterface::class,
    fn($c) => new \App\Repositories\AdminRepository($c->get(PDO::class))
);
$container->singleton(
    \App\Services\AdminService::class,
    fn($c) => new \App\Services\AdminService($c->get(\App\Repositories\Contracts\AdminRepositoryInterface::class))
);
$container->singleton(
    \App\Controllers\AdminController::class,
    fn($c) => new \App\Controllers\AdminController($c->get(\App\Services\AdminService::class))
);
$container->singleton(
    \App\Core\Cache::class,
    fn($c) => new \App\Core\Cache($c->get(PDO::class))
);
$container->singleton(
    \App\Repositories\Contracts\DashboardRepositoryInterface::class,
    fn($c) => new \App\Repositories\DashboardRepository($c->get(PDO::class))
);
$container->singleton(
    \App\Services\DashboardService::class,
    fn($c) => new \App\Services\DashboardService(
        $c->get(\App\Repositories\Contracts\DashboardRepositoryInterface::class),
        $c->get(\App\Core\Cache::class)
    )
);
$container->singleton(
    \App\Controllers\DashboardController::class,
    fn($c) => new \App\Controllers\DashboardController($c->get(\App\Services\DashboardService::class))
);

/* ------------------------------- helpers -------------------------------- */

$req = \App\Core\Request::fromGlobals();
$guard = $container->get(\App\Core\Guard::class);

// Delegados globales mínimos que usan los servicios (auditar/puede).
$GLOBALS['__guard'] = $guard;
function auditar(string $accion, string $entidad, ?int $entidadId = null, array $cambios = []): void {
    $GLOBALS['__guard']->auditar($accion, $entidad, $entidadId, $cambios);
}
function puede(string $permiso): bool {
    return $GLOBALS['__guard']->puede($permiso);
}

// Utilidades de validación/texto/SQL (del antiguo Util.php, ahora en Core).
function req(bool $ok, string $msg): void {
    if (!$ok) {
        throw new \App\Core\UserError($msg);
    }
}
function s($v, int $max): string {
    return \App\Core\Texto::s($v, $max);
}
function ph(int $n): string {
    return \App\Core\Sql::ph($n);
}
function body(): array {
    $j = json_decode(file_get_contents('php://input') ?: '', true);
    return is_array($j) ? $j : [];
}

/** Tallas y stock disponible de cada producto. */
function tallas_de(array $ids): array {
    if (!$ids) return [];
    $o = "FIELD(talla,'XS','S','M','L','XL','XXL','XXXL')";
    $q = db()->prepare('SELECT producto_id, talla, SUM(stock) AS stock
                          FROM variantes
                         WHERE activo = 1 AND producto_id IN (' . ph(count($ids)) . ")
                      GROUP BY producto_id, talla
                      ORDER BY producto_id, ($o=0), $o, talla");
    $q->execute(array_map('intval', $ids));
    $r = [];
    foreach ($q->fetchAll() as $x) {
        $r[(int)$x['producto_id']][] = ['talla' => (string)$x['talla'], 'stock' => (int)$x['stock']];
    }
    return $r;
}

/* --------------------------------- rutas -------------------------------- */

$router = new \App\Core\Router();

$router->on('catalogo', function () {
    $c = db()->query('SELECT id, nombre FROM categorias ORDER BY nombre')->fetchAll();
    $p = db()->query('SELECT id, nombre, categoria_id AS categoria, marca, descr AS `desc`, precio, img, badge, badge_tipo AS badgeTipo, destacado FROM productos WHERE activo=1 ORDER BY id')->fetchAll();
    $T = tallas_de(array_column($p, 'id'));
    foreach ($p as &$x) {
        $x['id'] = (int)$x['id']; $x['precio'] = (int)$x['precio']; $x['destacado'] = (bool)$x['destacado'];
        $x['tallas'] = $T[$x['id']] ?? [];
        $x['stock'] = array_sum(array_column($x['tallas'], 'stock'));
    }
    unset($x);
    return ['categorias' => $c, 'productos' => $p];
});

$router->on('cupon', function ($r) use ($container) {
    req($r->method() === 'POST', 'Método no permitido');
    $d = $container->get(\App\Controllers\MarketingController::class)->cuponValidar(body());
    req($d['valido'], (string)($d['error'] ?? 'Cupón no válido'));
    return $d;
});
$router->on('cupon_validar', function ($r) use ($container) {
    req($r->method() === 'POST', 'Método no permitido');
    $d = $container->get(\App\Controllers\MarketingController::class)->cuponValidar(body());
    req($d['valido'], (string)($d['error'] ?? 'Cupón no válido'));
    return $d;
});

$router->on('carrito', function ($r) use ($container) {
    req($r->method() === 'POST', 'Método no permitido');
    return $container->get(\App\Controllers\MarketingController::class)->carrito(body());
});

$router->on('pedido', function ($r) use ($container) {
    req($r->method() === 'POST', 'Método no permitido');
    $res = $container->get(\App\Controllers\CheckoutController::class)->crear(body(), $r->ip(), substr((string)($_SERVER['HTTP_IDEMPOTENCY_KEY'] ?? ''), 0, 36));
    $aviso = (int)($res['_aviso'] ?? 0);
    unset($res['_aviso']);

    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($res, JSON_UNESCAPED_UNICODE);

    if ($aviso > 0) {
        ignore_user_abort(true);
        if (function_exists('litespeed_finish_request')) {
            @litespeed_finish_request();
            @$container->get(\App\Services\OutboxService::class)->procesarIds([$aviso], 6);
        } elseif (function_exists('fastcgi_finish_request')) {
            @fastcgi_finish_request();
            @$container->get(\App\Services\OutboxService::class)->procesarIds([$aviso], 6);
        } else {
            while (ob_get_level() > 0) { @ob_end_flush(); }
            @flush();
            @$container->get(\App\Services\OutboxService::class)->procesarIds([$aviso], 6);
        }
    }
    exit;
});

$router->on('mensaje', function ($r) {
    req($r->method() === 'POST', 'Método no permitido');
    $b = body();
    req(($b['web'] ?? '') === '', 'Solicitud rechazada');
    $n = s($b['nombre'] ?? '', 100); $mail = s($b['email'] ?? '', 120);
    $msg = s($b['mensaje'] ?? '', 2000);
    req(mb_strlen($n) >= 2, 'Escribe tu nombre');
    req(filter_var($mail, FILTER_VALIDATE_EMAIL) !== false, 'Correo no válido');
    req(mb_strlen($msg) >= 5, 'Escribe tu mensaje');
    $q = db()->prepare('SELECT COUNT(*) FROM mensajes WHERE ip=? AND creado > NOW() - INTERVAL 1 HOUR');
    $q->execute([$r->ip()]);
    req((int)$q->fetchColumn() < 5, 'Demasiados mensajes seguidos. Intenta más tarde');
    db()->prepare('INSERT INTO mensajes (nombre,email,telefono,asunto,mensaje,ip) VALUES (?,?,?,?,?,?)')
        ->execute([$n, $mail, s($b['telefono'] ?? '', 20), s($b['asunto'] ?? '', 80), $msg, $r->ip()]);
    return ['ok' => true];
});

$router->on('login', function ($r) use ($container) {
    req($r->method() === 'POST', 'Método no permitido');
    return $container->get(\App\Controllers\SeguridadController::class)->login(body(), $r->ip());
});

$router->on('me', function () use ($guard) {
    $u = $guard->usuarioActual();
    return [
        'admin'    => $u !== null,
        'csrf'     => $guard->csrf(),
        'usuario'  => $u['usuario'] ?? null,
        'nombre'   => $u['nombre'] ?? null,
        'rol'      => $u['rol'] ?? null,
        'permisos' => $u ? $guard->permisos() : [],
    ];
});

$router->on('logout', function ($r) use ($container, $guard) {
    if (!$guard->usuarioActual()) return ['ok' => true];
    if ($r->method() !== 'GET') {
        $t = $_SERVER['HTTP_X_CSRF'] ?? '';
        if (!hash_equals((string)$guard->csrf(), $t)) {
            throw new \App\Core\HttpError('Token inválido, recarga la página', 403);
        }
    }
    return $container->get(\App\Controllers\SeguridadController::class)->logout();
});

$router->on('2fa_estado', function () use ($container, $guard) {
    $guard->exigir();
    return $container->get(\App\Controllers\SeguridadController::class)->estado2fa();
});
$router->on('2fa_generar', function () use ($container, $guard) {
    $guard->exigir();
    return $container->get(\App\Controllers\SeguridadController::class)->generar2fa();
});
$router->on('2fa_activar', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir();
    return $container->get(\App\Controllers\SeguridadController::class)->activar2fa(body());
});
$router->on('2fa_desactivar', function () use ($container, $guard) {
    $guard->exigir();
    return $container->get(\App\Controllers\SeguridadController::class)->desactivar2fa();
});

$router->on('kpis', function () use ($container, $guard) {
    $guard->exigir('dashboard.ver');
    return $container->get(\App\Controllers\DashboardController::class)->kpis($_GET);
});
$router->on('alertas', function () use ($container, $guard) {
    $guard->exigir('dashboard.ver');
    $a = $container->get(\App\Controllers\DashboardController::class)->alertas();
    if (!$guard->puede('productos.ver')) unset($a['stock']);
    if (!$guard->puede('pedidos.ver'))   unset($a['detenidos']);
    if (!$guard->puede('mensajes.ver'))  unset($a['mensajes']);
    return $a;
});
$router->on('notificaciones', function () use ($container, $guard) {
    $guard->exigir();
    return $container->get(\App\Controllers\DashboardController::class)->notificaciones();
});
$router->on('notificacion_leer', function ($r) use ($container, $guard) {
    $guard->exigir();
    req($r->method() === 'POST', 'Método no permitido');
    $b = body();
    $id = isset($b['id']) && (int)$b['id'] > 0 ? (int)$b['id'] : null;
    return $container->get(\App\Controllers\DashboardController::class)->notificacionLeer($id);
});
$router->on('pedidos_recientes', function () use ($container, $guard) {
    $guard->exigir('pedidos.ver');
    return $container->get(\App\Controllers\DashboardController::class)->pedidosRecientes((int)($_GET['limite'] ?? 8));
});
$router->on('buscar', function () use ($container, $guard) {
    $guard->exigir();
    return $container->get(\App\Controllers\DashboardController::class)->buscar((string)($_GET['q'] ?? ''));
});
$router->on('visita', function ($r) use ($container) {
    req($r->method() === 'POST', 'Método no permitido');
    return $container->get(\App\Controllers\DashboardController::class)->visita(body());
});

$router->on('categorias', function () use ($container, $guard) {
    $guard->exigir();
    return $container->get(\App\Controllers\CatalogoController::class)->categorias();
});
$router->on('productos', function () use ($container, $guard) {
    $guard->exigir('productos.ver');
    return $container->get(\App\Controllers\CatalogoController::class)->productos($_GET);
});
$router->on('producto_detalle', function () use ($container, $guard) {
    $guard->exigir('productos.ver');
    return $container->get(\App\Controllers\CatalogoController::class)->productoDetalle((int)($_GET['id'] ?? 0));
});
$router->on('producto_guardar', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('productos.editar');
    return $container->get(\App\Controllers\CatalogoController::class)->productoGuardar(body());
});
$router->on('producto_archivar', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('productos.borrar');
    return $container->get(\App\Controllers\CatalogoController::class)->productoArchivar((int)(body()['id'] ?? 0));
});
$router->on('variantes_generar', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('productos.editar');
    return $container->get(\App\Controllers\CatalogoController::class)->variantesGenerar(body());
});
$router->on('variante_guardar', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('productos.editar');
    return $container->get(\App\Controllers\CatalogoController::class)->varianteGuardar(body());
});
$router->on('stock_ajustar', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('inventario.ajustar');
    return $container->get(\App\Controllers\CatalogoController::class)->stockAjustar(body());
});
$router->on('inventario', function () use ($container, $guard) {
    $guard->exigir('productos.ver');
    return $container->get(\App\Controllers\CatalogoController::class)->inventario($_GET);
});
$router->on('stock_alertas', function () use ($container, $guard) {
    $guard->exigir('productos.ver');
    return $container->get(\App\Controllers\CatalogoController::class)->stockAlertas();
});
$router->on('imagen_subir', function () use ($container, $guard) {
    $guard->exigir('productos.editar');
    return $container->get(\App\Controllers\CatalogoController::class)->imagenSubir($_POST, $_FILES);
});
$router->on('imagen_orden', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('productos.editar');
    return $container->get(\App\Controllers\CatalogoController::class)->imagenOrden(body());
});
$router->on('imagen_borrar', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('productos.editar');
    return $container->get(\App\Controllers\CatalogoController::class)->imagenBorrar(body());
});
$router->on('categoria_guardar', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('categorias.editar');
    return $container->get(\App\Controllers\CatalogoController::class)->categoriaGuardar(body());
});
$router->on('categoria_borrar', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('categorias.borrar');
    return $container->get(\App\Controllers\CatalogoController::class)->categoriaBorrar((string)(body()['id'] ?? ''));
});

$router->on('pedidos', function () use ($container, $guard) {
    $guard->exigir('pedidos.ver');
    return $container->get(\App\Controllers\PedidoController::class)->pedidos($_GET);
});
$router->on('pedido_detalle', function () use ($container, $guard) {
    $guard->exigir('pedidos.ver');
    return $container->get(\App\Controllers\PedidoController::class)->pedidoDetalle((int)($_GET['id'] ?? 0));
});
$router->on('pedido_transicion', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir();
    return $container->get(\App\Controllers\PedidoController::class)->pedidoTransicion(body());
});
$router->on('pedido_pago', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('pedidos.editar');
    return $container->get(\App\Controllers\PedidoController::class)->pedidoPago(body());
});
$router->on('pedido_nota', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('pedidos.editar');
    return $container->get(\App\Controllers\PedidoController::class)->pedidoNota(body());
});
$router->on('guia_guardar', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('envios.gestionar');
    return $container->get(\App\Controllers\PedidoController::class)->guiaGuardar(body());
});
$router->on('factura_emitir', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('facturas.emitir');
    return $container->get(\App\Controllers\PedidoController::class)->facturaEmitir((int)(body()['id'] ?? 0));
});
$router->on('factura_ver', function () use ($container, $guard) {
    $guard->exigir('facturas.ver');
    return $container->get(\App\Controllers\PedidoController::class)->facturaVer((int)($_GET['id'] ?? 0));
});
$router->on('transportadoras', function ($r) use ($container, $guard) {
    $guard->exigir('envios.gestionar');
    return $container->get(\App\Controllers\PedidoController::class)->transportadoras($r->method() === 'POST' ? body() : null);
});

$router->on('clientes', function () use ($container, $guard) {
    $guard->exigir('clientes.ver');
    return $container->get(\App\Controllers\CrmController::class)->clientes($_GET);
});
$router->on('cliente_detalle', function () use ($container, $guard) {
    $guard->exigir('clientes.ver');
    return $container->get(\App\Controllers\CrmController::class)->clienteDetalle((int)($_GET['id'] ?? 0));
});
$router->on('cliente_guardar', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('clientes.editar');
    return $container->get(\App\Controllers\CrmController::class)->clienteGuardar(body());
});
$router->on('cliente_direccion', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('clientes.editar');
    return $container->get(\App\Controllers\CrmController::class)->clienteDireccion(body());
});
$router->on('cliente_fusionar', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('clientes.editar');
    return $container->get(\App\Controllers\CrmController::class)->clienteFusionar(body());
});
$router->on('devoluciones', function () use ($container, $guard) {
    $guard->exigir('devoluciones.ver');
    return $container->get(\App\Controllers\CrmController::class)->devoluciones($_GET);
});
$router->on('devolucion_crear', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('devoluciones.editar');
    return $container->get(\App\Controllers\CrmController::class)->devolucionCrear(body());
});
$router->on('devolucion_transicion', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('devoluciones.editar');
    return $container->get(\App\Controllers\CrmController::class)->devolucionTransicion(body());
});

$router->on('promociones', function ($r) use ($container, $guard) {
    $guard->exigir('promociones.ver');
    return $container->get(\App\Controllers\MarketingController::class)->promociones($r->method() === 'POST' ? body() : null);
});
$router->on('promocion_borrar', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('promociones.borrar');
    return $container->get(\App\Controllers\MarketingController::class)->promocionBorrar((int)(body()['id'] ?? 0));
});
$router->on('carritos', function () use ($container, $guard) {
    $guard->exigir('carritos.ver');
    return $container->get(\App\Controllers\MarketingController::class)->carritos($_GET);
});
$router->on('carrito_recuperar', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('carritos.ver');
    return $container->get(\App\Controllers\MarketingController::class)->carritoRecuperar(body());
});
$router->on('marketing_resumen', function () use ($container, $guard) {
    $guard->exigir('dashboard.ver');
    return $container->get(\App\Controllers\MarketingController::class)->marketingResumen();
});

$router->on('mensajes', function () use ($container, $guard) {
    $guard->exigir('mensajes.ver');
    return $container->get(\App\Controllers\AdminController::class)->mensajes($_GET);
});
$router->on('usuarios', function () use ($container, $guard) {
    $guard->exigir('usuarios.gestionar');
    return $container->get(\App\Controllers\AdminController::class)->usuarios();
});
$router->on('usuario_guardar', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('usuarios.gestionar');
    return $container->get(\App\Controllers\AdminController::class)->usuarioGuardar(body());
});
$router->on('auditoria', function () use ($container, $guard) {
    $guard->exigir('auditoria.ver');
    return $container->get(\App\Controllers\AdminController::class)->auditoria($_GET);
});
$router->on('configuracion', function () use ($container, $guard) {
    $guard->exigir('config.editar');
    return $container->get(\App\Controllers\AdminController::class)->configuracion();
});
$router->on('configuracion_guardar', function ($r) use ($container, $guard) {
    req($r->method() === 'POST', 'Método no permitido');
    $guard->exigir('config.editar');
    return $container->get(\App\Controllers\AdminController::class)->configuracionGuardar(body());
});

$router->on('clave', function ($r) use ($guard) {
    $guard->exigir();
    req($r->method() === 'POST', 'Método no permitido');
    $b = body();
    $q = db()->prepare('SELECT * FROM usuarios WHERE id=?'); $q->execute([$guard->uid()]);
    $a = $q->fetch();
    req($a && password_verify((string)($b['actual'] ?? ''), $a['clave_hash']), 'La contraseña actual no es correcta');
    req(strlen((string)($b['nueva'] ?? '')) >= 10, 'La nueva contraseña debe tener mínimo 10 caracteres');
    db()->prepare('UPDATE usuarios SET clave_hash=? WHERE id=?')->execute([password_hash((string)$b['nueva'], PASSWORD_DEFAULT), (int)$a['id']]);
    $guard->auditar('usuario.clave', 'usuarios', (int)$a['id']);
    return ['ok' => true];
});

/* -------------------------------- despacho ------------------------------- */

try {
    $router->dispatch($req);
} catch (\App\Core\HttpError $e) {
    \App\Core\JsonResponse::send(['error' => $e->getMessage()], $e->estado());
} catch (\App\Core\UserError $e) {
    \App\Core\JsonResponse::send(['error' => $e->getMessage()], 422);
} catch (\Throwable $e) {
    error_log('[MotoGear] ' . $e->getMessage());
    \App\Core\JsonResponse::send(['error' => 'Error del servidor. Intenta de nuevo.'], 500);
}
