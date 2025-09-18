<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// file articoli.php

// 1. GESTIONE SESSIONE E AUTENTICAZIONE
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

$username = $_SESSION['username'];
$user_description = $_SESSION['user_description'];

// Inizializza l'array degli articoli selezionati nella sessione se non esiste
if (!isset($_SESSION['articoli_selezionati'])) {
    $_SESSION['articoli_selezionati'] = [];
}

// 2. RECUPERO E GESTIONE DATI DAL FORM PRECEDENTE (attivita.php)

// Inizializza la struttura di base per i dati iniziali del rapportino nella sessione
if (!isset($_SESSION['rapportino_initial_data'])) {
    $_SESSION['rapportino_initial_data'] = [
        'ticket_id' => 'Non specificato',
        'data_attivita' => '',
        'centro_costo' => '',
        'operatori' => [],
        'ore_operatori' => [],
        'km_andata_ritorno' => 'N/A' // Initialize KM value
    ];
}

// Se la richiesta è POST e contiene dati da attivita.php, aggiorna la sessione
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ticket_id'])) {
    $_SESSION['rapportino_initial_data']['ticket_id'] = htmlspecialchars($_POST['ticket_id']);
    $_SESSION['rapportino_initial_data']['data_attivita'] = htmlspecialchars($_POST['data_attivita']);
    $_SESSION['rapportino_initial_data']['centro_costo'] = htmlspecialchars($_POST['centro_costo']);
    $_SESSION['rapportino_initial_data']['operatori'] = $_POST['operatori'] ?? [];
    $_SESSION['rapportino_initial_data']['ore_operatori'] = $_POST['ore'] ?? [];
    $_SESSION['rapportino_initial_data']['operatori_desc'] = $_POST['operatori_desc'] ?? []; // Salva le descrizioni degli operatori
    $_SESSION['rapportino_initial_data']['km_andata_ritorno'] = htmlspecialchars($_POST['km_andata_ritorno'] ?? 'N/A');
}

// Recupera i dati iniziali dalla sessione
$ticket_id = $_SESSION['rapportino_initial_data']['ticket_id'];
$data_attivita = $_SESSION['rapportino_initial_data']['data_attivita'];
$centro_costo = $_SESSION['rapportino_initial_data']['centro_costo'];
$operatori_selezionati = $_SESSION['rapportino_initial_data']['operatori'];
$ore_operatori = $_SESSION['rapportino_initial_data']['ore_operatori'];


// 3. CONNESSIONE AL DATABASE E RECUPERO PRIMI ARTICOLI
$articoli_iniziali = [];
try {
    $pdo = new PDO('sqlite:rapportini_data.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->query("SELECT arkeyart, arcodart, ardesart, arunimis FROM articoli LIMIT 3");
    $articoli_iniziali = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    die("Errore: Impossibile connettersi al database. " . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang='it'>
<head>
<meta charset='UTF-8'>
<meta name='viewport' content='width=device-width, initial-scale=1.0'>
<title>Inserimento Articoli per Ticket <?php echo $ticket_id; ?></title>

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
    <h1 class='main-title'>Inserimento Materiali per Ticket #<?php echo $ticket_id; ?></h1>

    <div class="form-container">
        <form action="salva_rapportino.php" method="post">
            <!-- Campi nascosti per portare i dati dalla schermata precedente -->
            <input type="hidden" name="ticket_id" value="<?php echo $ticket_id; ?>">
            <input type="hidden" name="data_attivita" value="<?php echo $data_attivita; ?>">
            <input type="hidden" name="centro_costo" value="<?php echo $centro_costo; ?>">
            <input type="hidden" name="km_andata_ritorno" value="<?php echo htmlspecialchars($_SESSION['rapportino_initial_data']['km_andata_ritorno']); ?>">
            <?php foreach ($operatori_selezionati as $op):
            ?><input type="hidden" name="operatori[]" value="<?php echo htmlspecialchars($op); ?>">
            <input type="hidden" name="ore[<?php echo htmlspecialchars($op); ?>]" value="<?php echo htmlspecialchars($ore_operatori[$op]); ?>">
            <?php endforeach; ?>

            <div class="articoli-container">
                <label>Articoli Utilizzati:</label>
                <div id="lista-articoli">
                    <!-- Le righe degli articoli verranno aggiunte qui dinamicamente -->
                </div>
                <button type="button" class="button-secondary" onclick="openSearchModal()">+ Aggiungi Articolo</button>
            </div>

            <div class="form-actions">
                <button type="submit" class="button-primary">Prosegui ai mezzi</button>
                <a href="attivita.php?id=<?php echo urlencode($ticket_id); ?>" class="button-secondary">Indietro</a>
            </div>
        </form>
    </div>
</div>

<!-- Modale per la ricerca articoli -->
<div id="searchModal" class="modal">
    <div class="modal-content">
        <span class="close-button" onclick="closeSearchModal()">&times;</span>
        <h2>Cerca Articolo</h2>
        <input type="text" id="searchInput" onkeyup="searchArticoli()" placeholder="Cerca per codice o descrizione...">
        <div id="search-results">
            <?php foreach ($articoli_iniziali as $art):
            ?><div class="search-result-item" onclick="selectArticolo('<?php echo htmlspecialchars(json_encode($art), ENT_QUOTES, 'UTF-8'); ?>')">
                <strong><?php echo htmlspecialchars($art['arcodart']); ?></strong> - <?php echo htmlspecialchars($art['ardesart']); ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
const modal = document.getElementById('searchModal');
const searchInput = document.getElementById('searchInput');
const searchResults = document.getElementById('search-results');
const listaArticoli = document.getElementById('lista-articoli');
let itemCounter = 0;

// Carica gli articoli dalla sessione PHP
let articoliSalvati = <?php echo json_encode($_SESSION['articoli_selezionati']); ?>;
console.log('Articoli salvati dalla sessione PHP:', articoliSalvati); // DEBUG

// Funzione per inviare aggiornamenti alla sessione via AJAX
function updateSessionArticoli(action, articoloData = null, itemId = null) {
    console.log('Chiamata updateSessionArticoli:', action, articoloData, itemId); // DEBUG
    const formData = new FormData();
    formData.append('action', action);
    if (articoloData) {
        formData.append('articolo', JSON.stringify(articoloData.articolo));
        formData.append('quantita', articoloData.quantita);
        formData.append('note', articoloData.note);
        formData.append('itemId', articoloData.itemId);
    }
    if (itemId) {
        formData.append('itemId', itemId);
    }

    fetch('update_session_articoli.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        console.log('Risposta updateSessionArticoli:', data); // DEBUG
        if (data.status === 'error') {
            console.error('Errore nell\'aggiornamento della sessione:', data.message);
        }
    })
    .catch(error => console.error('Errore AJAX:', error));
}

// Funzione per aggiungere un articolo al DOM e alla sessione
function addArticoloToDOM(articolo, quantity = '', notes = '', existingItemId = null) {
    console.log('Chiamata addArticoloToDOM per articolo:', articolo, 'quantità:', quantity, 'note:', notes, 'existingItemId:', existingItemId); // DEBUG
    itemCounter++;
    const currentItemId = existingItemId || itemCounter; // Usa l'ID esistente o genera uno nuovo

    const newItem = document.createElement('div');
    newItem.classList.add('articolo-item');
    newItem.id = `articolo-${currentItemId}`; // Usa currentItemId per l'ID del div

    newItem.innerHTML = `
        <input type="hidden" name="articoli[${currentItemId}][arkeyart]" value="${articolo.arkeyart}">
        <input type="hidden" name="articoli[${currentItemId}][itemId]" value="${currentItemId}">
        <input type="hidden" name="articoli[${currentItemId}][arcodart]" value="${articolo.arcodart || ''}">

        <!-- Riga con Codice Chiave e Codice Articolo affiancati -->
        <div class="item-row flex-row">
            <span class="item-code-key">${articolo.arkeyart}</span>
            <span class="item-code">${articolo.arcodart || ''}</span>
        </div>

        <!-- Riga per la Descrizione a larghezza piena -->
        <div class="item-row">
            <input type="text" name="articoli[${currentItemId}][ardesart]" value="${articolo.ardesart || ''}" class="item-description" onclick="this.select()">
        </div>

        <!-- Riga con Unità di Misura e Quantità affiancati -->
        <div class="item-row flex-row">
            <span class="item-um">${articolo.arunimis || 'Q.tà'}</span>
            <input type="number" name="articoli[${currentItemId}][quantita]" placeholder="Quantità" step="any" min="0" required class="item-quantity" value="${quantity}" onchange="updateArticoloInSession(${currentItemId})">
        </div>

        <!-- Riga per le Note a larghezza piena -->
        <div class="item-row">
            <input type="text" name="articoli[${currentItemId}][note]" placeholder="Note" class="item-notes" value="${notes}" onchange="updateArticoloInSession(${currentItemId})">
        </div>

        <!-- Bottone di rimozione posizionato tramite CSS -->
        <button type="button" class="button-remove" onclick="removeArticolo(${currentItemId})">&times;</button>
    `;

    listaArticoli.appendChild(newItem);
    console.log('Articolo aggiunto al DOM con ID:', `articolo-${currentItemId}`); // DEBUG

    // Se è un nuovo articolo, salvalo nella sessione
    if (!existingItemId) {
        updateSessionArticoli('add', {
            articolo: articolo,
            quantita: quantity,
            note: notes,
            itemId: currentItemId
        });
    }

    // Focus automatico sul campo quantità del nuovo articolo
    newItem.querySelector('.item-quantity').focus();
}

// Funzione per aggiornare un articolo nella sessione quando quantità o note cambiano
function updateArticoloInSession(itemId) {
    console.log('Chiamata updateArticoloInSession per itemId:', itemId); // DEBUG
    const itemElement = document.getElementById(`articolo-${itemId}`);
    if (itemElement) {
        const arkeyart = itemElement.querySelector(`input[name="articoli[${itemId}][arkeyart]"]`).value;
        const ardesart = itemElement.querySelector(`input[name="articoli[${itemId}][ardesart]"]`).value;
        const arcodart = itemElement.querySelector('.item-code').textContent; // Recupera arcodart dal DOM
        const quantita = itemElement.querySelector('.item-quantity').value;
        const note = itemElement.querySelector('.item-notes').value;

        const articolo = {
            arkeyart: arkeyart,
            ardesart: ardesart,
            arcodart: arcodart, // Aggiungi arcodart qui
        };

        updateSessionArticoli('update', {
            articolo: articolo,
            quantita: quantita,
            note: note,
            itemId: itemId
        });
    }
}


// Al caricamento della pagina, aggiungi gli articoli salvati al DOM
window.onload = function() {
    console.log('window.onload eseguito. Articoli da caricare:', articoliSalvati.length); // DEBUG
    articoliSalvati.forEach(function(item) {
        addArticoloToDOM(item.articolo, item.quantita, item.note, item.itemId);
    });
    // Assicurati che itemCounter sia almeno il massimo itemId esistente
    if (articoliSalvati.length > 0) {
        itemCounter = Math.max(...articoliSalvati.map(item => item.itemId));
    }
    console.log('itemCounter finale dopo il caricamento:', itemCounter); // DEBUG
};


function openSearchModal() {
    modal.style.display = 'block';
    searchInput.focus();
}

function closeSearchModal() {
    modal.style.display = 'none';
    searchInput.value = '';
    // Riesegue la ricerca con campo vuoto per resettare la lista
    searchArticoli();
}

window.onclick = function(event) {
    if (event.target == modal) {
        closeSearchModal();
    }
}

function searchArticoli() {
    const query = searchInput.value;

    fetch(`search_articoli.php?query=${encodeURIComponent(query)}`)
        .then(response => response.text())
        .then(data => {
            searchResults.innerHTML = data;
        })
        .catch(error => console.error('Errore nella ricerca:', error));
}

function selectArticolo(articoloJson) {
    const articolo = JSON.parse(articoloJson);
    closeSearchModal();
    addArticoloToDOM(articolo); // Chiama la funzione aggiornata
}

function removeArticolo(itemId) {
    console.log('Chiamata removeArticolo per itemId:', itemId); // DEBUG
    const itemToRemove = document.getElementById(`articolo-${itemId}`);
    if (itemToRemove) {
        itemToRemove.remove();
        updateSessionArticoli('remove', null, itemId); // Rimuovi dalla sessione
    }
}
</script>

</body>
</html>