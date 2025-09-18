<?php
session_start();

// Se l'utente è già loggato, lo reindirizzo alla pagina principale
if (isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true) {
    header('Location: index.php');
    exit;
}

$error_message = '';

// Logica di login quando il form viene inviato
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    // --- MODIFICA: Connessione al database SQLite locale ---
    $db_file = 'rapportini_data.db';

    if (!file_exists($db_file)) {
        $error_message = 'Errore: file del database non trovato.';
    } else {
        try {
            // Il DSN per SQLite è molto più semplice
            $conn = new PDO("sqlite:{$db_file}", null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);

            // Query per verificare se l'utente esiste nella tabella 'squadre'
            $sql = "SELECT ASCODSQUADRA, ASDESCRSQUADRA FROM squadre WHERE ASCODSQUADRA = :username";
            $stmt = $conn->prepare($sql);
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Semplice controllo: username deve corrispondere alla password
            if ($user && $username === $password) {
                // Credenziali corrette, imposto la sessione
                $_SESSION['loggedin'] = true;
                $_SESSION['username'] = $user['ASCODSQUADRA'];
                $_SESSION['user_description'] = $user['ASDESCRSQUADRA'];
                header('Location: index.php');
                exit;
            } else {
                $error_message = 'Credenziali non valide. Riprova.';
            }
        } catch (PDOException $e) {
            // Mostra un errore generico per sicurezza
            error_log("Errore DB Login: " . $e->getMessage()); // Logga l'errore reale
            $error_message = "Errore durante l'autenticazione. Contattare l'amministratore.";
        } finally {
            $conn = null;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Rapportini</title>
    
    <link rel="stylesheet" href="styles/styles.css">
    
    <link rel="icon" href="https://www.cmp-impianti.it/wp-content/uploads/2024/02/cropped-cmp-icon-32x32.png" sizes="32x32" />
</head>
<body class="login-body">
    <div class="login-container">
        <h1>Accesso Rapportini</h1>
        <?php if (!empty($error_message)): ?>
            <div class="error-message"><?php echo htmlspecialchars($error_message); ?></div>
        <?php endif; ?>
        <form action="login.php" method="post">
            <div class="form-group">
                <label for="username">Nome Utente</label>
                <input type="text" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="login-button">Accedi</button>
        </form>
    </div>
</body>
</html>