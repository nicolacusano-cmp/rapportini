<?php
// Avvia la sessione per poterla distruggere
session_start();

// Rimuovi tutte le variabili di sessione
$_SESSION = array();

// Distruggi la sessione
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// Reindirizza alla pagina di login
header("Location: login.php");
exit;
?>
