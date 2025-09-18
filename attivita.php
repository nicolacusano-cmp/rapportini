<?php
// file attivita.php

// 1. GESTIONE SESSIONE E AUTENTICAZIONE
session_start();

// Svuota gli articoli selezionati dalla sessione all'inizio di un nuovo rapportino
unset($_SESSION['articoli_selezionati']);

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

$username = $_SESSION['username'];
$user_description = $_SESSION['user_description'];

// 2. RECUPERO ID TICKET DALL'URL
$ticket_id = isset($_GET['id']) ? htmlspecialchars($_GET['id']) : 'Non specificato';

// 3. CONNESSIONE AL DATABASE E RECUPERO DATI
$operatori = [];
$km_andata_ritorno = 'N/A'; // Default value

try {
    $pdo = new PDO('sqlite:rapportini_data.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Query per recuperare solo gli operatori (codice che inizia per 'S')
    $stmt_operatori = $pdo->query("SELECT ASCODSQUADRA, ASDESCRSQUADRA FROM squadre WHERE ASCODSQUADRA LIKE 'S%' ORDER BY ASDESCRSQUADRA");
    $operatori = $stmt_operatori->fetchAll(PDO::FETCH_ASSOC);

    // Crea una mappatura codice SXX -> descrizione per un facile accesso
    $operatori_map = [];
    foreach ($operatori as $op) {
        $operatori_map[$op['ASCODSQUADRA']] = $op['ASDESCRSQUADRA'];
    }

    // Query per recuperare KMANDRITSEDE per il ticket corrente
    if ($ticket_id !== 'Non specificato') {
        $stmt_km = $pdo->prepare("SELECT KMANDRITSEDE FROM tickets WHERE N_TICKET = :ticket_id");
        $stmt_km->bindParam(':ticket_id', $ticket_id, PDO::PARAM_STR);
        $stmt_km->execute();
        $km_result = $stmt_km->fetch(PDO::FETCH_ASSOC);
        if ($km_result && isset($km_result['KMANDRITSEDE'])) {
            $km_andata_ritorno = $km_result['KMANDRITSEDE'];
        }
    }

} catch (PDOException $e) {
    // Gestione dell'errore di connessione o query
    die("Errore: Impossibile connettersi al database o recuperare i dati. " . $e->getMessage());
}

error_log("KMANDRITSEDE fetched: " . $km_andata_ritorno); // DEBUG
// Store KMANDRITSEDE in session for later use in riepilogo.php
if (!isset($_SESSION['rapportino_data'])) {
    $_SESSION['rapportino_data'] = [];
}
$_SESSION['rapportino_data']['km_andata_ritorno'] = $km_andata_ritorno;

// Recupera e salva i dati del cliente dalla URL nella sessione
$_SESSION['rapportino_data']['codice_cliente'] = isset($_GET['codice_cliente']) ? htmlspecialchars($_GET['codice_cliente']) : '';
$_SESSION['rapportino_data']['richiedente_cliente'] = isset($_GET['richiedente_cliente']) ? htmlspecialchars($_GET['richiedente_cliente']) : '';
$_SESSION['rapportino_data']['indirizzo_cliente'] = isset($_GET['indirizzo_cliente']) ? htmlspecialchars($_GET['indirizzo_cliente']) : '';
$_SESSION['rapportino_data']['localita_cliente'] = isset($_GET['localita_cliente']) ? htmlspecialchars($_GET['localita_cliente']) : '';
$_SESSION['rapportino_data']['provincia_cliente'] = isset($_GET['provincia_cliente']) ? htmlspecialchars($_GET['provincia_cliente']) : '';

// 4. DEFINIZIONE CENTRI DI COSTO
$centri_di_costo = [
    'IDRAULICI', 'ILLUMINAZIONE', 'RAFFRESCAMENTO', 'SERVICE', 
    'SERVICE-ELE', 'SERVICE-IDR', 'TENDE', 'VENTILAZIONE'
];

?>
<!DOCTYPE html>
<html lang='it'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Attività Ticket <?php echo $ticket_id; ?></title>
    
    <link rel='stylesheet' href='styles/styles.css'>
    <link rel='icon' href='https://www.cmp-impianti.it/wp-content/uploads/2024/02/cropped-cmp-icon-32x32.png' sizes='32x32' />
</head>
<body>

<div class="header-bar">
    <div class="user-info">
        Utente: <?php echo htmlspecialchars($user_description); ?> (<?php echo htmlspecialchars($username); ?>)
    </div>
</div>

<div class='container'>
    <h1 class='main-title'>Attività Ticket #<?php echo $ticket_id; ?></h1>

    <div class="form-container">
        <form action="articoli.php" method="post">
            <input type="hidden" name="ticket_id" value="<?php echo $ticket_id; ?>">
            <input type="hidden" name="km_andata_ritorno" value="<?php echo htmlspecialchars($km_andata_ritorno); ?>">
            
            <div class="form-group">
                <label for="data_attivita">Data Attività:</label>
                <input type="date" id="data_attivita" name="data_attivita" value="<?php echo date('Y-m-d'); ?>" required>
            </div>

            <div class="form-group">
                <label for="centro_costo">Centro di Costo:</label>
                <select id="centro_costo" name="centro_costo" required>
                    <option value="" disabled selected>Seleziona un centro di costo...</option>
                    <?php foreach ($centri_di_costo as $cdc): ?>
                        <option value="<?php echo htmlspecialchars($cdc); ?>"><?php echo htmlspecialchars($cdc); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label>Operatori e Ore:</label>
                <div class="operatori-grid">
                    <?php foreach ($operatori as $operatore): 
                        $codice_op = htmlspecialchars($operatore['ASCODSQUADRA']);
                        $desc_op = htmlspecialchars($operatore['ASDESCRSQUADRA']);
                        $is_checked = ($codice_op === $username) ? 'checked' : '';
                    ?>
                        <div class="operatore-row" id="row_<?php echo $codice_op; ?>">
                            <input 
                                type="checkbox" 
                                id="op_<?php echo $codice_op; ?>" 
                                name="operatori[]" 
                                value="<?php echo $codice_op; ?>"
                                onchange="toggleOreInput('<?php echo $codice_op; ?>')"
                                <?php echo $is_checked; ?>>
                            <label for="op_<?php echo $codice_op; ?>" class="operatore-name"><?php echo $desc_op; ?></label>
                            <div class="ore-slider-container">
                                <input 
                                    type="range" 
                                    class="ore-slider"
                                    id="ore_<?php echo $codice_op; ?>" 
                                    name="ore[<?php echo $codice_op; ?>]" 
                                    step="0.5" 
                                    min="0"
                                    max="16"
                                    value="0"
                                    oninput="updateOreValue('<?php echo $codice_op; ?>')"
                                    disabled>
                                <span id="ore_value_<?php echo $codice_op; ?>" class="ore-value">0.0</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="button-primary">Prosegui agli articoli</button>
                <a href="index.php" class="button-secondary">Annulla e torna alla lista</a>
            </div>
            
        </form>
    </div>
    
    <div class="info-message">
        <p><strong>Nota:</strong> Al momento, il salvataggio dei dati non è ancora attivo. Questa è una schermata di anteprima.</p>
    </div>

</div>

<script>
    function toggleOreInput(codiceOperatore) {
        const checkbox = document.getElementById('op_' + codiceOperatore);
        const oreSlider = document.getElementById('ore_' + codiceOperatore);
        const oreValueSpan = document.getElementById('ore_value_' + codiceOperatore);
        const rowContainer = document.getElementById('row_' + codiceOperatore);

        if (checkbox.checked) {
            rowContainer.classList.add('selected');
            oreSlider.disabled = false;
            oreSlider.required = true;
        } else {
            rowContainer.classList.remove('selected');
            oreSlider.disabled = true;
            oreSlider.required = false;
            oreSlider.value = '0'; // Resetta il valore
            oreValueSpan.textContent = '0.0'; // Resetta il testo
        }
    }

    function updateOreValue(codiceOperatore) {
        const oreSlider = document.getElementById('ore_' + codiceOperatore);
        const oreValueSpan = document.getElementById('ore_value_' + codiceOperatore);
        // Formatta il valore con un decimale
        oreValueSpan.textContent = parseFloat(oreSlider.value).toFixed(1);
    }

    // All'avvio della pagina, controlla lo stato di tutte le checkbox
    document.addEventListener('DOMContentLoaded', function() {
        const checkboxes = document.querySelectorAll('input[type="checkbox"][name="operatori[]"]');
        checkboxes.forEach(function(checkbox) {
            // Imposta lo stato iniziale corretto (abilitato/disabilitato)
            toggleOreInput(checkbox.value);
            // Aggiorna il display del valore iniziale
            updateOreValue(checkbox.value);
        });

        // Gestione dell'invio del form per includere le descrizioni degli operatori
        const form = document.querySelector('form');
        form.addEventListener('submit', function(event) {
            const operatoriSelezionati = document.querySelectorAll('input[name="operatori[]"]:checked');
            operatoriSelezionati.forEach(function(checkbox) {
                const codiceOperatore = checkbox.value;
                const label = document.querySelector(`label[for="op_${codiceOperatore}"]`);
                if (label) {
                    const descrizioneOperatore = label.textContent.trim();
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = `operatori_desc[${codiceOperatore}]`;
                    hiddenInput.value = descrizioneOperatore;
                    form.appendChild(hiddenInput);
                }
            });
        });
    });
</script>

</body>
</html>
