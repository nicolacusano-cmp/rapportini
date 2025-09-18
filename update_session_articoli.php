<?php
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    echo json_encode(['status' => 'error', 'message' => 'Non autenticato']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add' || $action === 'update') {
        $articolo = json_decode($_POST['articolo'], true);
        $quantita = $_POST['quantita'] ?? '';
        $note = $_POST['note'] ?? '';
        $itemId = $_POST['itemId'] ?? null; // Usato per identificare l'articolo da aggiornare

        if ($articolo) {
            // Se è un aggiornamento, cerca l'articolo per itemId e aggiornalo
            $found = false;
            foreach ($_SESSION['articoli_selezionati'] as $key => $item) {
                if (isset($item['itemId']) && $item['itemId'] == $itemId) {
                    $_SESSION['articoli_selezionati'][$key] = [
                        'articolo' => $articolo,
                        'quantita' => $quantita,
                        'note' => $note,
                        'itemId' => $itemId // Mantiene l'itemId per futuri aggiornamenti
                    ];
                    $found = true;
                    break;
                }
            }
            // Se non trovato o è una nuova aggiunta, aggiungi
            if (!$found) {
                $_SESSION['articoli_selezionati'][] = [
                    'articolo' => $articolo,
                    'quantita' => $quantita,
                    'note' => $note,
                    'itemId' => $itemId // Aggiunge l'itemId per identificazione
                ];
            }
            echo json_encode(['status' => 'success', 'message' => 'Articolo aggiunto/aggiornato nella sessione.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Dati articolo mancanti.']);
        }
    } elseif ($action === 'remove') {
        $itemIdToRemove = $_POST['itemId'] ?? null;
        if ($itemIdToRemove !== null) {
            $_SESSION['articoli_selezionati'] = array_filter($_SESSION['articoli_selezionati'], function($item) use ($itemIdToRemove) {
                return !isset($item['itemId']) || $item['itemId'] != $itemIdToRemove;
            });
            // Re-indicizza l'array dopo la rimozione
            $_SESSION['articoli_selezionati'] = array_values($_SESSION['articoli_selezionati']);
            echo json_encode(['status' => 'success', 'message' => 'Articolo rimosso dalla sessione.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'ID articolo da rimuovere mancante.']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Azione non valida.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Metodo di richiesta non valido.']);
}
?>