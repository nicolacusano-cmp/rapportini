<?php
// file: finalizza_rapportino.php

// 1. GESTIONE SESSIONE E AUTENTICAZIONE
session_start();

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header('Location: login.php');
    exit;
}

// Recupera tutti i dati del rapportino dalla sessione
$rapportino = isset($_SESSION['rapportino_data']) ? $_SESSION['rapportino_data'] : null;

// Se non ci sono dati, reindirizza all'inizio
if (!$rapportino) {
    header('Location: index.php');
    exit;
}

// 2. CONNESSIONE E SALVATAGGIO NEL DATABASE
try {
    $db_file = 'salvati.db';
    $is_new_db = !file_exists($db_file);

    $pdo = new PDO("sqlite:{$db_file}");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if ($is_new_db) {
        // Crea le tabelle se il database è nuovo
        $pdo->exec("
            CREATE TABLE rapportini (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                ticket_id TEXT NOT NULL,
                data_attivita TEXT NOT NULL,
                centro_costo TEXT NOT NULL,
                username TEXT NOT NULL,
                note_finali TEXT,
                km_andata_ritorno REAL DEFAULT 0,
                codice_cliente TEXT,
                richiedente_cliente TEXT,
                indirizzo_cliente TEXT,
                localita_cliente TEXT,
                provincia_cliente TEXT
            );

            CREATE TABLE rapportini_operatori (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                rapportino_id INTEGER NOT NULL,
                operatore_id TEXT NOT NULL,
                ore REAL NOT NULL,
                FOREIGN KEY (rapportino_id) REFERENCES rapportini(id) ON DELETE CASCADE
            );

            CREATE TABLE rapportini_articoli (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                rapportino_id INTEGER NOT NULL,
                arkeyart TEXT NOT NULL,
                ardesart TEXT NOT NULL,
                quantita REAL NOT NULL,
                note TEXT,
                FOREIGN KEY (rapportino_id) REFERENCES rapportini(id) ON DELETE CASCADE
            );

            CREATE TABLE rapportini_mezzi (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                rapportino_id INTEGER NOT NULL,
                id_mezzo INTEGER,
                targa_mezzo TEXT NOT NULL,
                modello_mezzo TEXT,
                note TEXT,
                FOREIGN KEY (rapportino_id) REFERENCES rapportini(id) ON DELETE CASCADE
            );
        ");
    } else {
        // Se il database esiste già, verifica e aggiungi colonne mancanti
        $columns = $pdo->query("PRAGMA table_info(rapportini);")->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('km_andata_ritorno', $columns)) {
            $pdo->exec("ALTER TABLE rapportini ADD COLUMN km_andata_ritorno REAL DEFAULT 0;");
        }
        $columns_mezzi = $pdo->query("PRAGMA table_info(rapportini_mezzi);")->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('id_mezzo', $columns_mezzi)) {
            $pdo->exec("ALTER TABLE rapportini_mezzi ADD COLUMN id_mezzo INTEGER;");
        }
        if (!in_array('modello_mezzo', $columns_mezzi)) {
            $pdo->exec("ALTER TABLE rapportini_mezzi ADD COLUMN modello_mezzo TEXT;");
        }
        // Aggiungi nuove colonne per i dati del cliente se non esistono
        if (!in_array('codice_cliente', $columns)) {
            $pdo->exec("ALTER TABLE rapportini ADD COLUMN codice_cliente TEXT;");
        }
        if (!in_array('richiedente_cliente', $columns)) {
            $pdo->exec("ALTER TABLE rapportini ADD COLUMN richiedente_cliente TEXT;");
        }
        if (!in_array('indirizzo_cliente', $columns)) {
            $pdo->exec("ALTER TABLE rapportini ADD COLUMN indirizzo_cliente TEXT;");
        }
        if (!in_array('localita_cliente', $columns)) {
            $pdo->exec("ALTER TABLE rapportini ADD COLUMN localita_cliente TEXT;");
        }
        if (!in_array('provincia_cliente', $columns)) {
            $pdo->exec("ALTER TABLE rapportini ADD COLUMN provincia_cliente TEXT;");
        }
    }

    // Inizia una transazione per garantire l'integrità dei dati
    $pdo->beginTransaction();

    // Inserimento nella tabella principale del rapportino (ipotizzando una tabella 'rapportini')
    $stmt = $pdo->prepare(
        "INSERT INTO rapportini (ticket_id, data_attivita, centro_costo, username, note_finali, km_andata_ritorno, codice_cliente, richiedente_cliente, indirizzo_cliente, localita_cliente, provincia_cliente) 
         VALUES (:ticket_id, :data_attivita, :centro_costo, :username, :note_finali, :km_andata_ritorno, :codice_cliente, :richiedente_cliente, :indirizzo_cliente, :localita_cliente, :provincia_cliente)"
    );
    
    $stmt->execute([
        ':ticket_id' => $rapportino['ticket_id'],
        ':data_attivita' => $rapportino['data_attivita'],
        ':centro_costo' => $rapportino['centro_costo'],
        ':username' => $_SESSION['username'],
        ':note_finali' => $rapportino['note_finali'] ?? '',
        ':km_andata_ritorno' => $rapportino['km_andata_ritorno'] ?? 0,
        ':codice_cliente' => $rapportino['codice_cliente'] ?? '',
        ':richiedente_cliente' => $rapportino['richiedente_cliente'] ?? '',
        ':indirizzo_cliente' => $rapportino['indirizzo_cliente'] ?? '',
        ':localita_cliente' => $rapportino['localita_cliente'] ?? '',
        ':provincia_cliente' => $rapportino['provincia_cliente'] ?? ''
    ]);

    // Recupera l'ID dell'ultimo rapportino inserito
    $rapportino_id = $pdo->lastInsertId();

    // Inserimento operatori (ipotizzando una tabella 'rapportini_operatori')
    $stmt_op = $pdo->prepare(
        "INSERT INTO rapportini_operatori (rapportino_id, operatore_id, ore) 
         VALUES (:rapportino_id, :operatore_id, :ore)"
    );
    foreach ($rapportino['operatori'] as $op_id) {
        $stmt_op->execute([
            ':rapportino_id' => $rapportino_id,
            ':operatore_id' => $op_id,
            ':ore' => $rapportino['ore_operatori'][$op_id] ?? 0
        ]);
    }

    // Inserimento articoli (ipotizzando una tabella 'rapportini_articoli')
    $stmt_art = $pdo->prepare(
        "INSERT INTO rapportini_articoli (rapportino_id, arkeyart, ardesart, quantita, note) 
         VALUES (:rapportino_id, :arkeyart, :ardesart, :quantita, :note)"
    );
    foreach ($rapportino['articoli'] as $art) {
        $stmt_art->execute([
            ':rapportino_id' => $rapportino_id,
            ':arkeyart' => $art['arkeyart'],
            ':ardesart' => $art['ardesart'],
            ':quantita' => $art['quantita'],
            ':note' => $art['note']
        ]);
    }

    // Inserimento mezzi (ipotizzando una tabella 'rapportini_mezzi')
    $stmt_mezzi = $pdo->prepare(
        "INSERT INTO rapportini_mezzi (rapportino_id, id_mezzo, targa_mezzo, modello_mezzo, note) 
         VALUES (:rapportino_id, :id_mezzo, :targa_mezzo, :modello_mezzo, :note)"
    );
    // Salva i mezzi selezionati
    foreach ($rapportino['mezzi'] as $mezzo) {
        $stmt_mezzi->execute([
            ':rapportino_id' => $rapportino_id,
            ':id_mezzo' => $mezzo['id'] ?? null,
            ':targa_mezzo' => $mezzo['targa'] ?? '',
            ':modello_mezzo' => $mezzo['modello'] ?? '',
            ':note' => '' // Nota vuota per i mezzi specifici
        ]);
    }
    // Salva le note aggiuntive
    if (!empty($rapportino['note_mezzi'])) {
        $stmt_mezzi->execute([
            ':rapportino_id' => $rapportino_id,
            ':id_mezzo' => null, // Nessun ID specifico per le note
            ':targa_mezzo' => 'NOTE', // Valore speciale per identificare le note
            ':modello_mezzo' => null, // Nessun modello specifico per le note
            ':note' => $rapportino['note_mezzi']
        ]);
    }

    // Se tutto è andato a buon fine, conferma la transazione
    $pdo->commit();

    // 3. PULIZIA DELLA SESSIONE E REINDIRIZZAMENTO
    // Rimuovi i dati del rapportino dalla sessione per evitare reinvii
    unset($_SESSION['rapportino_data']);

    // Reindirizza a una pagina di successo
    header('Location: index.php?status=success');
    exit;

} catch (PDOException $e) {
    // In caso di errore, annulla la transazione
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Mostra un messaggio di errore generico
    die("Errore: Impossibile salvare il rapportino nel database. " . $e->getMessage());
}

?>
