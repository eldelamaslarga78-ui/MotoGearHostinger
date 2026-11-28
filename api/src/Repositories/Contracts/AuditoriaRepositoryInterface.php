<?php
declare(strict_types=1);
/*
 * Contrato de acceso a la auditoría.
 */
namespace App\Repositories\Contracts;

interface AuditoriaRepositoryInterface
{
    public function registrar(string $accion, string $entidad, ?int $entidadId, array $cambios, ?int $usuarioId, string $ip): void;
}
