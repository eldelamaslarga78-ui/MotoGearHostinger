<?php
declare(strict_types=1);
/*
 * Acceso a datos de la auditoría (PDO preparado).
 */
namespace App\Repositories;

use App\Repositories\Contracts\AuditoriaRepositoryInterface;
use PDO;

final class AuditoriaRepository implements AuditoriaRepositoryInterface
{
    public function __construct(private PDO $pdo)
    {
    }

    public function registrar(string $accion, string $entidad, ?int $entidadId, array $cambios, ?int $usuarioId, string $ip): void
    {
        try {
            $this->pdo->prepare('INSERT INTO auditoria (usuario_id, accion, entidad, entidad_id, cambios, ip) VALUES (?,?,?,?,?,?)')
                ->execute([
                    $usuarioId,
                    $accion,
                    $entidad,
                    $entidadId,
                    $cambios ? json_encode($cambios, JSON_UNESCAPED_UNICODE) : null,
                    $ip,
                ]);
        } catch (\Throwable $e) {
            error_log('[MotoGear][auditoria] ' . $e->getMessage());
        }
    }
}
