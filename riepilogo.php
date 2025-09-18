<?php
// file: riepilogo.php

// 1. GESTIONE SESSIONE E AUTENTICAZIONE
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

// Recupera tutti i dati del rapportino dalla sessione
$rapportino = isset($_SESSION['rapportino_data']) ? $_SESSION['rapportino_data'] : null;

// Se non ci sono dati, reindirizza all'inizio del processo
if (!$rapportino) {
    header('Location: index.php');
    echo "Dati del rapportino non trovati. Si prega di ricominciare.";
    exit;
}

// Recupero utente per visualizzazione
$user_description = $_SESSION['user_description'];
$username = $_SESSION['username'];

?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riepilogo Rapportino</title>
    <link rel="stylesheet" href="styles/styles.css">
</head>
<body>

<div class="header-bar">
    <div class="user-info">
        Utente: <?php echo htmlspecialchars($user_description); ?> (<?php echo htmlspecialchars($username); ?>)
    </div>
</div>

<div class="container">
    <h1 class="main-title">Riepilogo</h1>

    <form action="finalizza_rapportino.php" method="post">
        <!-- Sezione Dati Attività -->
        <div class="summary-section">
            <h2>Dati Ticket</h2>
            <div class="summary-item"><strong>Ticket #:</strong> <span><?php echo htmlspecialchars($rapportino['ticket_id']); ?></span></div>
            <div class="summary-item"><strong>Data:</strong> <span><?php echo htmlspecialchars($rapportino['data_attivita']); ?></span></div>
            <div class="summary-item"><strong>Centro di Costo:</strong> <span><?php echo htmlspecialchars($rapportino['centro_costo']); ?></span></div>
			<div class="summary-item"><strong>KM andata e ritorno:</strong> <span><?php echo htmlspecialchars($rapportino['km_andata_ritorno'] ?: 'N/A'); ?></span></div>
        </div>

        <!-- Sezione Dati Cliente -->
        <div class="summary-section">
            <h2>Dati Cliente</h2>
            <div class="summary-item"><strong>Codice Cliente:</strong> <span><?php echo htmlspecialchars($rapportino['codice_cliente'] ?? 'N/A'); ?></span></div>
            <div class="summary-item"><strong>Richiedente:</strong> <span><?php echo htmlspecialchars($rapportino['richiedente_cliente'] ?? 'N/A'); ?></span></div>
            <div class="summary-item"><strong>Indirizzo:</strong> <span><?php echo htmlspecialchars($rapportino['indirizzo_cliente'] ?? 'N/A'); ?> - <?php echo htmlspecialchars($rapportino['localita_cliente'] ?? ''); ?> - (<?php echo htmlspecialchars($rapportino['provincia_cliente'] ?? ''); ?>)</span></div>
        </div>

        <!-- Sezione Operatori -->
        <div class="summary-section">
            <h2>Operatori</h2>
            <?php foreach($rapportino['operatori'] as $op_id): ?>
                <div class="summary-item">
                    <strong>Operatore:</strong> 
                    <span>
					<?php 
						$operator_description = $_SESSION['rapportino_initial_data']['operatori_desc'][$op_id] ?? 'Nome non trovato';
						// Prima la descrizione (nome), poi uno spazio, la parentesi, il codice e la parentesi di chiusura.
						echo htmlspecialchars($operator_description) . ' (' . htmlspecialchars($op_id) . ')';
					?>
                        - <?php echo htmlspecialchars($rapportino['ore_operatori'][$op_id] ?? 'N/A'); ?> ore
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
		
<?php
function debug_to_console($data, $title = '') {
    $output = json_encode($data, JSON_PRETTY_PRINT);
    $title = json_encode($title); // Assicura che anche il titolo sia una stringa JS valida
    echo "<script>console.log($title, $output);</script>";
}

// Ora puoi usarla così nel tuo codice:
debug_to_console($rapportino, 'Contenuto di $rapportino:');
?>		

        <!-- Sezione Materiali -->
        <div class="summary-section">
            <h2>Materiali</h2>
            <ul>
                <?php if (empty($rapportino['articoli'])): ?>
                    <li>Nessun materiale inserito.</li>
                <?php else: ?>
                    <?php foreach($rapportino['articoli'] as $art): ?>
                        <li>
                            <strong><?php echo htmlspecialchars($art['arcodart'] ?? 'N/A'); ?></strong> - <?php echo htmlspecialchars($art['ardesart']); ?>
                            (<strong>Q.tà:</strong> <?php echo htmlspecialchars($art['quantita']); ?>)
                            <?php if(!empty($art['note'])): ?>
                                - <em>Note: <?php echo htmlspecialchars($art['note']); ?></em>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>

        <!-- Sezione Mezzi -->
        <div class="summary-section">
            <h2>Mezzi</h2>
            <ul>
                <?php if (empty($rapportino['mezzi'])): ?>
                    <li>Nessun mezzo selezionato.</li>
                <?php else: ?>
                    <?php foreach($rapportino['mezzi'] as $mezzo): ?>
                        <!-- <li>ID: <?php echo htmlspecialchars($mezzo['id']); ?>, Modello: <?php echo htmlspecialchars($mezzo['modello']); ?>, Targa: <?php echo htmlspecialchars($mezzo['targa']); ?></li> -->
                        <li><?php echo htmlspecialchars($mezzo['id']); ?> - <?php echo htmlspecialchars($mezzo['modello']); ?> - <?php echo htmlspecialchars($mezzo['targa']); ?></li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
            <?php if (!empty($rapportino['note_mezzi'])): ?>
                <div class="summary-item" style="margin-top: 15px;">
                    <strong>Altri Mezzi/Note sui mezzi:</strong>
                    <span><?php echo nl2br(htmlspecialchars($rapportino['note_mezzi'])); ?></span>
                </div>
            <?php endif; ?>
        </div>

        <!-- Sezione Note Finali -->
        <?php if (!empty($rapportino['note_finali'])): ?>
        <div class="summary-section">
            <h2>Note Finali di Chiusura</h2>
            <p><?php echo nl2br(htmlspecialchars($rapportino['note_finali'])); ?></p>
        </div>
        <?php endif; ?>

        <div class="form-actions">
            <button type="submit" class="button-primary">Salva Rapportino Definitivo</button>
            <a href="mezzi.php" class="button-secondary">Indietro</a>
        </div>
    </form>
</div>

</body>
</html>
