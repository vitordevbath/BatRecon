<?php
define('DB_HOST', '100.72.104.123');
define('DB_PORT', '3306');
define('DB_NAME', 'redscope_db');
define('DB_USER', 'batrecon_remote');
define('DB_PASS', 'bat@remote123');
define('DB_CHARSET', 'utf8mb4');

function getConnection(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            die(
                '<div style="font-family:sans-serif;padding:2rem;background:#1a1a1a;color:#ff5252;">'
                . '<h2>Erro de conexão com o banco de dados</h2>'
                . '<p>Verifique se o MySQL do XAMPP está ativo e se o banco <code>'
                . DB_NAME . '</code> foi importado (banco.sql).</p>'
                . '<p><small>' . htmlspecialchars($e->getMessage()) . '</small></p>'
                . '</div>'
            );
        }
    }

    return $pdo;
}
