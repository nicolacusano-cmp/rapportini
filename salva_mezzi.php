<?php
// file: salva_mezzi.php

// 1. GESTIONE SESSIONE E AUTENTICAZIONE
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

// Controlla se i dati del rapportino esistono in sessione
if (!isset($_SESSION['rapportino_data'])) {
    // Se non ci sono dati, qualcosa è andato storto. Reindirizza all'inizio.
    header('Location: index.php');
    exit;
}

// 2. RACCOLTA DATI DAL FORM DEI MEZZI
$mezzi_selezionati = isset($_POST['mezzi_selezionati']) ? $_POST['mezzi_selezionati'] : [];
$note_mezzi = '';

// Se la checkbox "Altro/Note" è stata spuntata e il campo non è vuoto
if (isset($_POST['altro_checkbox']) && !empty($_POST['altro_note'])) {
    $note_mezzi = trim($_POST['altro_note']);
}

// Recupera le note finali
$note_finali = isset($_POST['note_finali']) ? trim($_POST['note_finali']) : '';

// 3. AGGIUNTA DEI DATI DEI MEZZI ALLA SESSIONE
// Aggiungiamo i nuovi dati all'array 'rapportino_data' già presente in sessione.
$mezzi_selezionati_parsed = [];
foreach ($mezzi_selezionati as $mezzo_str) {
    $parts = explode('|', $mezzo_str);
    if (count($parts) === 3) {
        $mezzi_selezionati_parsed[] = [
            'id' => $parts[0],
            'targa' => $parts[1],
            'modello' => $parts[2]
        ];
    }
}

// Aggiungiamo i nuovi dati all'array 'rapportino_data' già presente in sessione.
$_SESSION['rapportino_data']['mezzi'] = $mezzi_selezionati_parsed;
$_SESSION['rapportino_data']['note_mezzi'] = $note_mezzi;
$_SESSION['rapportino_data']['note_finali'] = $note_finali;


// 4. REINDIRIZZAMENTO ALLA PAGINA DI RIEPILOGO (da creare)
// L'utente viene reindirizzato a una pagina di riepilogo finale
// dove potrà vedere tutti i dati inseriti prima del salvataggio definitivo.
// Creeremo questa pagina nel prossimo step.
header('Location: riepilogo.php');
exit;

?>
