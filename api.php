<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// CONFIGURATION
$file = 'data.json';
$webhookUrl = ''; // <-- REMETS TON LIEN WEBHOOK ICI

// Initialisation du fichier
if (!file_exists($file)) {
    file_put_contents($file, '[]');
}

// Fonction pour envoyer le Webhook
function sendWebhook($url, $title, $description, $color) {
    if (!$url) return;
    
    $embed = [
        "username" => "BurgerShot Compta",
        "embeds" => [[
            "title" => $title,
            "description" => $description,
            "color" => $color,
            "timestamp" => date("c")
        ]]
    ];
    
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($embed));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    curl_close($ch);
}

$method = $_SERVER['REQUEST_METHOD'];

// --- LECTURE (GET) ---
if ($method === 'GET') {
    echo file_get_contents($file);
    exit;
}

// --- ÉCRITURE (POST) ---
if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $currentData = json_decode(file_get_contents($file), true);
    
    // SUPPRESSION
    if (isset($input['action']) && $input['action'] === 'delete') {
        $index = $input['index'];
        
        // On récupère les infos AVANT de supprimer
        if(isset($currentData[$index])) {
            $deletedItem = $currentData[$index];
            $clientName = isset($deletedItem['client']) ? $deletedItem['client'] : 'Non spécifié';

            // Supprimer la ligne
            array_splice($currentData, $index, 1);
            
            // Notification Discord (ROUGE) - COMPLÈTE
            $desc = "**Employé:** " . $deletedItem['employe'] . "\n" .
                    "**Client:** " . $clientName . "\n" .
                    "**Raison:** " . $deletedItem['raison'] . "\n" .
                    "**Montant:** " . $deletedItem['montant'] . " $";
            
            sendWebhook($webhookUrl, "🗑️ Transaction Supprimée", $desc, 15158332);
        }
    } 
    // AJOUT
    else {
        // Ajout au début du tableau
        array_unshift($currentData, $input);
        
        // Notification Discord (VERT)
        $emoji = $input['type'] === 'in' ? '💰' : '💸';
        $typeTxt = $input['type'] === 'in' ? 'Recette' : 'Dépense';
        $clientName = isset($input['client']) ? $input['client'] : 'Non spécifié';
        
        $desc = "**Employé:** " . $input['employe'] . "\n" .
                "**Client:** " . $clientName . "\n" .
                "**Raison:** " . $input['raison'] . "\n" .
                "**Montant:** " . $input['montant'] . " $";
        
        sendWebhook($webhookUrl, "{$emoji} Nouvelle {$typeTxt}", $desc, 3066993);
    }

    file_put_contents($file, json_encode($currentData, JSON_PRETTY_PRINT));
    echo json_encode(['success' => true]);
    exit;
}
?>
