<?php
// file index.php - VERSIONE CON SQLITE

// 1. GESTIONE SESSIONE E AUTENTICAZIONE
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

$username = $_SESSION['username'];
$user_description = $_SESSION['user_description'];

// 2. IMPOSTAZIONE FILTRI
$date_from = isset($_GET['date_from']) && !empty($_GET['date_from']) ? $_GET['date_from'] : date('Y-m-d', strtotime('-60 days'));
$date_to = isset($_GET['date_to']) && !empty($_GET['date_to']) ? $_GET['date_to'] : date('Y-m-d');
// --- NON CI SERVE PIÙ IL FILTRO PRE-FORMATTATO ---
// $user_filter_sql = '%,' . $user_description . ',%';
$user_filter_bind = $_SESSION['user_description']; // Usiamo il valore pulito

// 3. CONNESSIONE AL DATABASE E QUERY
$db_file = 'rapportini_data.db';
$tickets_results = [];
$error_db_connection = null;

if (!file_exists($db_file)) {
    $error_db_connection = 'Errore: file del database non trovato.';
} else {
try {
    $conn = new PDO("sqlite:{$db_file}", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    $sql_ticket = "
        SELECT
            N_TICKET,
            strftime('%d/%m/%Y %H:%M', DATA_APERTURA) AS DATA_APERTURA_FORMATTATA,
			CODICE,
            RICHIEDENTE, OFPHONE, OFPHONE2, OFPHONE3, OFPHONE4,
            INDIRIZZO, LOC, PROV, LATITUDE, LONGITUDE, TESTO, KMANDRITSEDE
        FROM
            tickets
        WHERE
			DATA_ATTIVITA BETWEEN :date_from AND :date_to
			AND ',' || LOWER(REPLACE(SQUADRE_ASSEGNATE, ' ', '')) || ',' LIKE '%,' || LOWER(REPLACE(:user_filter, ' ', '')) || ',%'
        ORDER BY
            DATA_APERTURA DESC
    ";

    $stmt_tickets = $conn->prepare($sql_ticket);
    $stmt_tickets->bindParam(':date_from', $date_from, PDO::PARAM_STR);
    $stmt_tickets->bindParam(':date_to', $date_to, PDO::PARAM_STR);
    $stmt_tickets->bindParam(':user_filter', $user_filter_bind, PDO::PARAM_STR); // Bind del valore pulito
    $stmt_tickets->execute();
    $tickets_results = $stmt_tickets->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
        error_log("Errore DB Index: " . $e->getMessage()); // Logga l'errore reale
        $error_db_connection = "Errore durante il recupero dei dati. Contattare l'amministratore.";
    } finally {
        $conn = null;
    }
}
?>
<!DOCTYPE html>
<html lang='it'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Rapportini - Ticket di <?php echo htmlspecialchars($user_description); ?></title>
    
    <link rel='stylesheet' href='styles/styles.css'>
    <link rel='icon' href='https://www.cmp-impianti.it/wp-content/uploads/2024/02/cropped-cmp-icon-32x32.png' sizes='32x32' />
</head>
<body>

<div class="header-bar">
    <div class="user-info">
        Utente: <?php echo htmlspecialchars($user_description); ?> (<?php echo htmlspecialchars($username); ?>)
    </div>
    <a href="logout.php" class="logout-button">Logout</a>
</div>

<div class='container'>
    <h1 class='main-title'>Elenco Ticket Assegnati</h1>

    <div class='filter-controls'>
        <form action='' method='get'>
            <div class="date-filter-group">
                <label for='date_from'>Da:</label>
                <input type='date' id='date_from' name='date_from' value='<?php echo htmlspecialchars($date_from); ?>'>
                <label for='date_to'>A:</label>
                <input type='date' id='date_to' name='date_to' value='<?php echo htmlspecialchars($date_to); ?>'>
                <button type='submit' class='button-primary'>Filtra</button>
            </div>
        </form>
    </div>

    <?php if ($error_db_connection): ?>
        <div class='error-message'><?php echo htmlspecialchars($error_db_connection); ?></div>
    <?php elseif (!empty($tickets_results)): ?>
        <div class='table-container'>
            <table class='tickets-table'>
                <thead>
                    <tr>
                        <th>N. TICKET</th>
                        <th>COD. CLIENTE</th>
                        <th>CLIENTE</th>
						<th>TEL.</th>
                        <th>INDIRIZZO</th>
						<th>MAPS</th>
						<th>DISTANZA A/R</th>
                        <th>TESTO</th>
                        <th>AZIONI</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($tickets_results as $row): ?>
                        <tr>
                            <!-- MODIFICA: Aggiornati i nomi delle colonne per corrispondere alla nuova query -->
							<td data-label="N. TICKET"><?php echo htmlspecialchars($row['N_TICKET']); ?></td>
                            <td data-label="COD. CLIENTE"><?php echo htmlspecialchars($row['CODICE']); ?></td>
                            <td data-label="CLIENTE"><?php echo htmlspecialchars($row['RICHIEDENTE']); ?></td>
                            <td data-label="CONTATTI"><?php echo htmlspecialchars($row['OFPHONE']); ?> - <?php echo htmlspecialchars($row['OFPHONE2']); ?> - <?php echo htmlspecialchars($row['OFPHONE3']); ?> - <?php echo htmlspecialchars($row['OFPHONE4']); ?></td>
                            <td data-label="INDIRIZZO"><?php echo htmlspecialchars($row['INDIRIZZO']); ?> - <?php echo htmlspecialchars($row['LOC']); ?> - (<?php echo htmlspecialchars($row['PROV']); ?>)</td>
							<td data-label="MAPS"><a href="https://www.google.com/maps?q=<?php echo htmlspecialchars($row['LATITUDE'])?>,<?php echo htmlspecialchars($row['LONGITUDE'])?>" target="_blank">Apri Mappa</a></td>
							<td data-label="DISTANZA">KM. <?php echo htmlspecialchars($row['KMANDRITSEDE'] ?: 'N/A'); ?></td>
                            <td class="column-text"><?php echo nl2br(strip_tags($row['TESTO'])); ?></td>
                            <td data-label="AZIONI"><a href="attivita.php?id=<?php echo htmlspecialchars($row['N_TICKET']); ?>&codice_cliente=<?php echo htmlspecialchars($row['CODICE']); ?>&richiedente_cliente=<?php echo htmlspecialchars($row['RICHIEDENTE']); ?>&indirizzo_cliente=<?php echo htmlspecialchars($row['INDIRIZZO']); ?>&localita_cliente=<?php echo htmlspecialchars($row['LOC']); ?>&provincia_cliente=<?php echo htmlspecialchars($row['PROV']); ?>" class="button-action">Apri attività</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class='no-results'>Nessun ticket trovato per i filtri selezionati.</p>
    <?php endif; ?>

</div>

</body>
</html>