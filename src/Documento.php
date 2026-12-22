<?php

declare(strict_types=1);

namespace SysVelox\Fiscal;

/**
 * Representa a resposta de um documento fiscal (NF-e, NFC-e ou NFS-e), com um atalho
 * de polling para quem não quiser lidar com webhook.
 */
final class Documento
{
    /** @param array<string,mixed> $dados */
    public function __construct(
        private readonly Resource $resource,
        private array $dados,
    ) {
    }

    public function __get(string $name): mixed
    {
        return $this->dados[$name] ?? null;
    }

    public function status(): ?string
    {
        return $this->dados['status'] ?? null;
    }

    public function paraArray(): array
    {
        return $this->dados;
    }

    /**
     * Consulta o status a cada $intervaloSegundos até o documento saber do que deu —
     * autorizado, rejeitado, cancelado ou contingência — ou até $timeoutSegundos esgotar.
     * Útil pra quem não quiser configurar webhook; em produção, prefira webhook.
     */
    public function aguardarAutorizacao(int $timeoutSegundos = 30, float $intervaloSegundos = 1.5): self
    {
        $id = $this->dados['id'] ?? null;
        if ($id === null) {
            return $this;
        }

        $terminais = ['autorizado', 'rejeitado', 'cancelado', 'contingencia', 'erro', 'authorized', 'rejected', 'cancelled', 'contingency', 'error'];
        $inicio = microtime(true);

        while (!in_array($this->status(), $terminais, true)) {
            if (microtime(true) - $inicio >= $timeoutSegundos) {
                break;
            }
            usleep((int) ($intervaloSegundos * 1_000_000));
            $this->dados = $this->resource->consultar((string) $id)->paraArray();
        }

        return $this;
    }
}
