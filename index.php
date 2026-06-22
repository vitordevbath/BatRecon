<?php
require_once __DIR__ . '/includes/auth.php';
iniciarSessao();

if (usuarioLogado()) {
    header('Location: ' . urlPainel(perfilUsuario()));
} else {
    header('Location: ' . BASE_URL . '/login.php');
}
exit;
