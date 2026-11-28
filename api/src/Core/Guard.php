<?php
declare(strict_types=1);
/*
 * Autenticación, autorización (RBAC) y auditoría. Reemplaza a los helpers
 * globales usuario_actual/permisos/puede/admin/auditar de db.php.
 */
namespace App\Core;

use App\Repositories\Contracts\AuditoriaRepositoryInterface;
use App\Repositories\Contracts\UsuarioRepositoryInterface;

final class Guard
{
    /** @var array<string,mixed>|false|null */
    private array|false|null $usuario = false;
    /** @var array<int,string>|null */
    private ?array $permisos = null;

    public function __construct(
        private UsuarioRepositoryInterface $usuarios,
        private AuditoriaRepositoryInterface $auditoria,
        private Sesion $sesion,
    ) {
    }

    public function usuarioActual(): ?array
    {
        if ($this->usuario !== false) {
            return $this->usuario;
        }
        $id = (int)$this->sesion->get('uid', 0);
        if (!$id && $this->sesion->get('admin')) {
            $id = (int)$this->sesion->get('admin');
        }
        if (!$id) {
            return $this->usuario = null;
        }
        $fila = $this->usuarios->porIdConRol($id);
        if (!$fila) {
            return $this->usuario = null;
        }
        $this->sesion->set('uid', (int)$fila['id']);
        $this->sesion->remove('admin');
        $this->sesion->set('rol', $fila['rol']);
        return $this->usuario = $fila;
    }

    public function permisos(): array
    {
        if ($this->permisos !== null) {
            return $this->permisos;
        }
        $u = $this->usuarioActual();
        if (!$u) {
            return $this->permisos = [];
        }
        if ($u['rol'] === 'admin') {
            return $this->permisos = ['*'];
        }
        return $this->permisos = $this->usuarios->permisosDeRol((int)$u['rol_id']);
    }

    public function puede(string $permiso): bool
    {
        $p = $this->permisos();
        return in_array('*', $p, true) || in_array($permiso, $p, true);
    }

    /** Exige sesión (y, en POST, token CSRF) y opcionalmente un permiso. */
    public function exigir(?string $permiso = null): void
    {
        if (!$this->usuarioActual()) {
            throw new HttpError('No autorizado', 401);
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            $t = $_SERVER['HTTP_X_CSRF'] ?? '';
            if (!hash_equals((string)$this->sesion->get('csrf', ''), $t)) {
                throw new HttpError('Token inválido, recarga la página', 403);
            }
        }
        if ($permiso !== null && !$this->puede($permiso)) {
            throw new HttpError('No tienes permiso para esta acción', 403);
        }
    }

    public function uid(): int
    {
        return (int)$this->sesion->get('uid', 0);
    }

    public function csrf(): ?string
    {
        return $this->sesion->get('csrf');
    }

    /** Registro de auditoría. Nunca interrumpe la operación principal. */
    public function auditar(string $accion, string $entidad, ?int $entidadId = null, array $cambios = []): void
    {
        $this->auditoria->registrar(
            $accion,
            $entidad,
            $entidadId,
            $cambios,
            $this->uid() ?: null,
            substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45)
        );
    }
}
