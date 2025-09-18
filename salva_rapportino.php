<?php
// file: salva_rapportino.php

// 1. GESTIONE SESSIONE E AUTENTICAZIONE
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    // Se non loggato, reindirizza alla pagina di login
    header('Location: login.php');
    exit;
}

// 2. RACCOLTA DATI DAL FORM (dati attività + dati articoli)
// I dati vengono raccolti dal POST e salvati in un array associativo.

$rapportino_data = [
    'ticket_id' => isset($_POST['ticket_id']) ? $_POST['ticket_id'] : null,
    'data_attivita' => isset($_POST['data_attivita']) ? $_POST['data_attivita'] : null,
    'centro_costo' => isset($_POST['centro_costo']) ? $_POST['centro_costo'] : null,
    'km_andata_ritorno' => isset($_POST['km_andata_ritorno']) ? $_POST['km_andata_ritorno'] : 'N/A',
    'operatori' => isset($_POST['operatori']) ? $_POST['operatori'] : [],
    'ore_operatori' => isset($_POST['ore']) ? $_POST['ore'] : [],
    'articoli' => isset($_POST['articoli']) ? $_POST['articoli'] : [],
    'codice_cliente' => isset($_SESSION['rapportino_data']['codice_cliente']) ? $_SESSION['rapportino_data']['codice_cliente'] : null,
    'richiedente_cliente' => isset($_SESSION['rapportino_data']['richiedente_cliente']) ? $_SESSION['rapportino_data']['richiedente_cliente'] : null,
    'indirizzo_cliente' => isset($_SESSION['rapportino_data']['indirizzo_cliente']) ? $_SESSION['rapportino_data']['indirizzo_cliente'] : null,
    'localita_cliente' => isset($_SESSION['rapportino_data']['localita_cliente']) ? $_SESSION['rapportino_data']['localita_cliente'] : null,
    'provincia_cliente' => isset($_SESSION['rapportino_data']['provincia_cliente']) ? $_SESSION['rapportino_data']['provincia_cliente'] : null
];

// 3. SALVATAGGIO DEI DATI NELLA SESSIONE
// Salviamo l'intero array di dati nella sessione per renderlo disponibile
// nelle pagine successive (es. selezione mezzi, note finali, etc.).
$_SESSION['rapportino_data'] = $rapportino_data;

// 4. REINDIRIZZAMENTO ALLA PAGINA SUCCESSIVA
// Una volta salvati i dati in sessione, l'utente viene reindirizzato
// alla pagina per la selezione dei mezzi.
header('Location: mezzi.php');
exit;

?>
