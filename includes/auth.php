<?php
require_once __DIR__ . '/db.php';

if (!defined('BASE_URL')) {
    $docRoot = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/'));
    $appRoot = str_replace('\\', '/', dirname(__DIR__));
    $base    = '';
    if ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) {
        $base = rtrim(substr($appRoot, strlen($docRoot)), '/');
    }
    define('BASE_URL', $base);
}

function iniciarSessao(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function usuarioLogado(): bool
{
    iniciarSessao();
    return isset($_SESSION['usuario']) && is_array($_SESSION['usuario']);
}

function dadosSessao(): array
{
    iniciarSessao();
    return $_SESSION['usuario'] ?? [];
}

function perfilUsuario(): string
{
    $usuario = dadosSessao();
    return $usuario['perfil'] ?? '';
}

function urlPainel(string $perfil): string
{
    switch ($perfil) {
        case 'admin':
            return BASE_URL . '/admin/index.php';
        case 'cliente_ativo':
            return BASE_URL . '/cliente/index.php';
        case 'visitante':
            return BASE_URL . '/catalogo/index.php';
        default:
            return BASE_URL . '/login.php';
    }
}

function exigirLogin(): void
{
    if (!usuarioLogado()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function exigirPerfil(string $perfil): void
{
    exigirLogin();
    if (perfilUsuario() !== $perfil) {
        header('Location: ' . BASE_URL . '/403.php');
        exit;
    }
}
