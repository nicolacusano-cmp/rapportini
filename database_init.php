<?php
// file: database_init.php
// Questo script crea il database e le tabelle necessarie per salvare i rapportini.
// Va eseguito una sola volta.

try {
    // 1. CREAZIONE E CONNESSIONE AL NUOVO DATABASE
    $pdo = new PDO('sqlite:salvati.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "Connessione a 'salvati.db' riuscita.<br>";

    // 2. DEFINIZIONE DELLA STRUTTURA DELLE TABELLE (SCHEMA)
    
    // Tabella principale dei rapportini
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS rapportini (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            ticket_id TEXT,
            data_attivita TEXT,
            centro_costo TEXT,
			kmandrit FLOAT,
            username TEXT,
            note_finali TEXT,
            firma_cliente TEXT,
            data_firma TEXT,
            codice_cliente TEXT,
            richiedente_cliente TEXT,
            indirizzo_cliente TEXT,
            localita_cliente TEXT,
            provincia_cliente TEXT
        )');
        // Add new columns if they don't exist (for existing databases)
        $this->db->exec("PRAGMA user_version = 1;"); // Set a user_version to track schema changes
        $this->db->exec("ALTER TABLE rapportini ADD COLUMN codice_cliente TEXT");
        $this->db->exec("ALTER TABLE rapportini ADD COLUMN richiedente_cliente TEXT");
        $this->db->exec("ALTER TABLE rapportini ADD COLUMN indirizzo_cliente TEXT");
        $this->db->exec("ALTER TABLE rapportini ADD COLUMN localita_cliente TEXT");
        $this->db->exec("ALTER TABLE rapportini ADD COLUMN provincia_cliente TEXT");
    echo "Tabella 'rapportini' creata o già esistente.<br>";

    // Tabella per gli operatori associati a un rapportino
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS rapportini_operatori (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            rapportino_id INTEGER,
            operatore_id TEXT,
            ore REAL,
            FOREIGN KEY (rapportino_id) REFERENCES rapportini(id)
        )
    ");
    echo "Tabella 'rapportini_operatori' creata o già esistente.<br>";

    // Tabella per gli articoli usati in un rapportino
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS rapportini_articoli (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            rapportino_id INTEGER,
            arkeyart TEXT,
            ardesart TEXT,
            quantita REAL,
            note TEXT,
            FOREIGN KEY (rapportino_id) REFERENCES rapportini(id)
        )
    ");
    echo "Tabella 'rapportini_articoli' creata o già esistente.<br>";

    // Tabella per i mezzi usati in un rapportino
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS rapportini_mezzi (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            rapportino_id INTEGER,
            targa_mezzo TEXT,
            note TEXT,
            FOREIGN KEY (rapportino_id) REFERENCES rapportini(id)
        )
    ");
    echo "Tabella 'rapportini_mezzi' creata o già esistente.<br>";

    echo "<br><strong>Setup del database completato con successo!</strong>";

} catch (PDOException $e) {
    die("Errore durante la creazione del database: " . $e->getMessage());
}
?>
