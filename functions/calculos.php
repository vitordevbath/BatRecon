<?php
function calcularSubtotal(array $servicos): float
{
    $subtotal = 0.0;

    foreach ($servicos as $servico) {
        $preco      = (float) ($servico['preco'] ?? 0);
        $quantidade = (int)   ($servico['quantidade'] ?? 1);
        $subtotal  += $preco * $quantidade;
    }

    return $subtotal;
}

function calcularDesconto(float $subtotal, float $percentual): float
{
    if ($percentual <= 0 || $subtotal <= 0) {
        return 0.0;
    }

    if ($percentual > 100) {
        $percentual = 100.0;
    }

    return $subtotal * ($percentual / 100);
}

function filtrarPorCategoria(array $servicos, string $categoria): array
{
    $resultado = [];

    foreach ($servicos as $servico) {
        if (isset($servico['categoria']) && $servico['categoria'] === $categoria) {
            $resultado[] = $servico;
        }
    }

    return $resultado;
}

function validarServicos(array $servicos): bool
{
    if (empty($servicos)) {
        return false;
    }

    foreach ($servicos as $servico) {
        if (!isset($servico['preco']) || (float) $servico['preco'] < 0) {
            return false;
        }
    }

    return true;
}

function servicoMaisCaro(array $servicos): array
{
    if (empty($servicos)) {
        return [];
    }

    $maisCaro = $servicos[0];

    foreach ($servicos as $servico) {
        if ((float) ($servico['preco'] ?? 0) > (float) ($maisCaro['preco'] ?? 0)) {
            $maisCaro = $servico;
        }
    }

    return $maisCaro;
}

function formatarMoeda(float $valor): string
{
    return 'R$ ' . number_format($valor, 2, ',', '.');
}
