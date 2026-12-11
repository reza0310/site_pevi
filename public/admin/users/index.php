<?php
$ROOT = dirname(__DIR__, 3);
require_once $ROOT.'/includes/db.php';
require_once $ROOT.'/includes/utils.php';
require_once $ROOT.'/config/config.php';
require_once $ROOT.'/config/creds.php';

check_connection(["admin", "SUPER_FULL_OMEGA_ADMIN_ULTRA_BADASS"]);

// Lire le fichier HTML
$html = file_get_contents('page.html');

// Charger le HTML dans DOMDocument
$dom = new DOMDocument();
libxml_use_internal_errors(true);
$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
libxml_clear_errors();

// Récupérer le tableau ayant l'identifiant users_list
$xpath = new DOMXPath($dom);
$table = $xpath->query('//*[@id="users_list"]')->item(0);

if ($table) {
    $db = new Database(DB_HOST, DB_NAME, DB_USER, DB_PASS);
    $sql = "SELECT * FROM accounts";
    $stmt = $db->get_pdo()->prepare($sql);
    $stmt->execute();
    $res = $stmt->fetchAll();
    foreach ($res as $compte) {
        $tr = $dom->createElement('tr');

        $tr->appendChild($dom->createElement('td', $compte['id']));
        $tr->appendChild($dom->createElement('td', $compte['login']));
        $tr->appendChild($dom->createElement('td', $compte['role']));
        $tr->appendChild($dom->createElement('td', 'TODO'));
        $tr->appendChild($dom->createElement('td', 'TODO'));
        $tr->appendChild($dom->createElement('td', 'TODO'));

        $table->appendChild($tr);
    }
}

echo(addheader($dom->saveHTML(), 'uno'));
?>