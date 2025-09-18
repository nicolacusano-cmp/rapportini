<?php
session_start();
if (!isset($_SESSION['loggedin'])) {
    header('Location: login.php');
    exit;
}

// Array di mezzi predefiniti
$mezzi = [
    ['id' => 3, 'targa' => 'GT498ZA', 'marca' => 'Mercedes', 'modello' => 'Vito'],
    ['id' => 6, 'targa' => 'EK951EJ', 'marca' => 'Mercedes', 'modello' => 'Sprinter cesta'],
    ['id' => 12, 'targa' => 'FW772CH', 'marca' => 'Iveco', 'modello' => 'Daily cesta'],
    ['id' => 13, 'targa' => 'ET252EG', 'marca' => 'Mercedes', 'modello' => 'Sprinter furgone'],
    ['id' => 15, 'targa' => 'GR025BM', 'marca' => 'Iveco', 'modello' => 'Daily cesta'],
    ['id' => 22, 'targa' => 'FN733ZH', 'marca' => 'Iveco', 'modello' => 'Daily cesta'],
    ['id' => 23, 'targa' => 'GT920RR', 'marca' => 'Iveco', 'modello' => 'Daily cesta'],
    ['id' => 28, 'targa' => 'GD840DK', 'marca' => 'Iveco', 'modello' => 'Daily cesta'],
	['id' => 31, 'targa' => 'GD781HH', 'marca' => 'Mercedes', 'modello' => 'Sprinter furgone'],
	['id' => 32, 'targa' => 'GE522RS', 'marca' => 'Mercedes', 'modello' => 'Sprinter furgone'],
	['id' => 33, 'targa' => 'GE595RS', 'marca' => 'Mercedes', 'modello' => 'Sprinter furgone'],
	['id' => 34, 'targa' => 'GE596RS', 'marca' => 'Mercedes', 'modello' => 'Sprinter furgone'],
	['id' => 41, 'targa' => 'GL445RJ', 'marca' => 'Iveco', 'modello' => 'Daily cesta'],
	['id' => 47, 'targa' => 'GT421YW', 'marca' => 'Mercedes', 'modello' => 'Sprinter furgone'],
	['id' => 50, 'targa' => 'GX400EM', 'marca' => 'Mercedes', 'modello' => 'Sprinter furgone']
];

?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Selezione Mezzi</title>
    <link rel="stylesheet" href="styles/styles.css">
</head>
<body>
    <div class="container">
        <h1>Selezione Mezzi</h1>
        <form action="salva_mezzi.php" method="post">
            <div class="mezzi-list">
                <?php foreach ($mezzi as $mezzo): ?>
                    <div class="checkbox-group">
                        <input type="checkbox" id="mezzo_<?php echo $mezzo['id']; ?>" name="mezzi_selezionati[]" value="<?php echo $mezzo['id'] . '|' . $mezzo['targa'] . '|' . $mezzo['modello']; ?>">
                        <label for="mezzo_<?php echo $mezzo['id']; ?>"><b><?php echo " " . $mezzo['id'] . ' ' . $mezzo['targa'] . ' ' . $mezzo['marca'] . ' ' . $mezzo['modello']; ?></b></label>
                    </div>
                <?php endforeach; ?>

                <div class="checkbox-group">
                    <input type="checkbox" id="altro_checkbox" name="altro_checkbox" onchange="toggleAltroNote()">
                    <label for="altro_checkbox">Altri Mezzi/Note sui mezzi</label>
                    <textarea name="altro_note" id="altro_note" rows="3" placeholder="Specificare altri mezzi o aggiungere note sui mezzi..." disabled></textarea>
                </div>
            </div>

            <div class="form-group">
                <label for="note_finali">Note Finali di Chiusura</label>
                <textarea name="note_finali" id="note_finali" rows="4" placeholder="Aggiungi qui eventuali note conclusive sull'intervento..."></textarea>
            </div>

			<div class="form-actions">
				<button type="submit" class="button-primary">Salva e prosegui</button>
                <a href="articoli.php" class="button-secondary">Torna agli Articoli</a>
            </div>
        </form>
    </div>

    <script>
        function toggleAltroNote() {
            var checkbox = document.getElementById('altro_checkbox');
            var textarea = document.getElementById('altro_note');
            textarea.disabled = !checkbox.checked;
            if (!checkbox.checked) {
                textarea.value = '';
            }
        }
    </script>
</body>
</html>
