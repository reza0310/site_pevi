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

        // ELEMENTS REUTILISES
        $hidden = $dom->createElement('input');
        $hidden->setAttribute('type', 'hidden');
        $hidden->setAttribute('name', 'id');
        $hidden->setAttribute('value', $compte["id"]);

        $valider = $dom->createElement('button', 'TODO');
        $valider->setAttribute('type', 'submit');
        $valider->setAttribute('class', 'btn checkout-form-submit-btn');

        // INFORMATIONS VUES
        $tr->appendChild($dom->createElement('td', $compte['id']));
        $tr->appendChild($dom->createElement('td', $compte['login']));
        $tr->appendChild($dom->createElement('td', $compte['role']));

        // CHANGER MDP
        $form = $dom->createElement('form');
        $form->setAttribute('action', 'change_pass.php');
        $form->setAttribute('method', 'post');
        $form->appendChild($hidden->cloneNode(true));

        $input = $dom->createElement('input');
        $input->setAttribute('name', 'pass');
        $input->setAttribute('type', 'password');
        $form->appendChild($input);

        $valider->textContent = "Modifier";
        $form->appendChild($valider->cloneNode(true));
        $td = $dom->createElement('td');
        $td->appendChild($form);
        $tr->appendChild($td);

        // CHANGER ROLE
        $form = $dom->createElement('form');
        $form->setAttribute('action', 'change_role.php');
        $form->setAttribute('method', 'post');
        $form->appendChild($hidden->cloneNode(true));

        $select = $dom->createElement('select');
        $select->setAttribute('name', 'role');
        $option = $dom->createElement('option');
        $option->setAttribute('value', 'ADMIN');
        $option->appendChild($dom->createTextNode('Administrateur'));
        $select->appendChild($option);
        $option = $dom->createElement('option');
        $option->setAttribute('value', 'MOD');
        $option->appendChild($dom->createTextNode('Modérateur'));
        $select->appendChild($option);
        $option = $dom->createElement('option');
        $option->setAttribute('value', 'VIEW');
        $option->appendChild($dom->createTextNode('Observateur'));
        $select->appendChild($option);
        $form->appendChild($select);

        $form->appendChild($valider->cloneNode(true));
        $td = $dom->createElement('td');
        $td->appendChild($form);
        $tr->appendChild($td);

        // SUPPRIMER COMPTE
        $form = $dom->createElement('form');
        $form->setAttribute('action', 'remove_user.php');
        $form->setAttribute('method', 'post');
        $form->appendChild($hidden->cloneNode(true));
        $valider->textContent = "Supprimer";
        $form->appendChild($valider->cloneNode(true));
        $td = $dom->createElement('td');
        $td->appendChild($form);
        $tr->appendChild($td);

        // METTRE DANS TABLEAU
        $table->appendChild($tr);
    }
}

echo(addheader($dom->saveHTML(), 'uno'));
?>