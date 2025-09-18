<?php
// file search_articoli.php

$query = isset($_GET['query']) ? trim($_GET['query']) : '';

try {
    $pdo = new PDO('sqlite:rapportini_data.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    if (!empty($query)) {
        // Cerca per codice o descrizione
        $stmt = $pdo->prepare("SELECT arkeyart, arcodart, ardesart, arunimis FROM articoli WHERE arcodart LIKE :query OR ardesart LIKE :query LIMIT 10");
        $stmt->execute([':query' => '%' . $query . '%']);
    } else {
        // Se la ricerca è vuota, mostra i primi 3
        $stmt = $pdo->query("SELECT arkeyart, arcodart, ardesart, arunimis FROM articoli LIMIT 3");
    }

    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($results) {
        foreach ($results as $art) {
            // Memorizziamo i dati JSON in un attributo data-* per un passaggio più pulito
            $articolo_json = htmlspecialchars(json_encode($art), ENT_QUOTES, 'UTF-8');
            echo "<div class='search-result-item' data-articolo='{$articolo_json}' onclick='selectArticolo(this.dataset.articolo)'>";
            echo "<strong>" . htmlspecialchars($art['arcodart']) . "</strong> - " . htmlspecialchars($art['ardesart']);
            echo "</div>";
        }
    } else {
        echo "<div class='search-result-item'>Nessun articolo trovato.</div>";
    }

} catch (PDOException $e) {
    // Non mostrare errori dettagliati in produzione
    echo "<div class='search-result-item'>Errore nella ricerca.</div>";
}

