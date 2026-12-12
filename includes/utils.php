<?php

require_once dirname(__DIR__, 1) . '/config/config.php';


function raw_error($http_code = 400) {
    http_response_code($http_code);
    exit();
}


function check_authorization(array $allowed_roles): void {
	session_start();

	if (!isset($_SESSION["role"])) {
		raw_error(403);
	}

	$role = $_SESSION["role"];
	if (!in_array($role, $allowed_roles, true) && $role !== 'super_full_omega_admin_ultra_badass') {
		raw_error(403);
	}
}


function json_error(string $msg, int $http_code = 400): void {
    header('Content-Type: application/json; charset=utf-8');
    echo(json_encode([
        'error' => [
            'message' => $msg
        ]
    ]));
    raw_error($http_code);
}

function json_read(): mixed {
	// Check HTTP request type (must have a body)
	if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
		raw_error(405); // Method Not Allowed
	}

	// Check HTTP post request content type
	if ($_SERVER["CONTENT_TYPE"] !== 'application/json') {
		raw_error(415); // Unsupported Media Type
	}

	// Read HTTP post JSON body
	$data = json_decode(file_get_contents('php://input'), true);
	if ($data === null) {
		raw_error(400); // Bad Request
	}

	return $data;
}

function json_reply(array $data, int $http_code = 200): void {
	header('Content-Type: application/json; charset=utf-8');
    if ($data !== null) {
		echo(json_encode($data));
	}
    raw_error($http_code);
}


function addheader($content, $navid) {
	$ret = file_get_contents("header.html", true);
	$ret = str_replace($navid, "active", $ret);
	$ret = str_replace("%php%", $content, $ret);
	$ret = str_replace("%basedir%", BASEDIR, $ret);
	return $ret;
}

function add_admin_header($content) {
	$ret = file_get_contents("admin_header.html", true);
	$ret = str_replace("%php%", $content, $ret);
	$ret = str_replace("%basedir%", BASEDIR, $ret);
	return $ret;
}

/*
function dbconnect() {
	try {
		$con = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
		return $con;
	} catch (Exception $e) {
		http_response_code(500);
		exit("Failed to connect to DB");
	}
}
*/

function clearhtml($str) {
	return clearmulti($str, array("<", "&lt;", ">", "&gt;"));
}


function checkurl($str) {
	if (strlen($str) < 5) {
		return "";
	}
	return "http".substr(clearmulti($str, array("'", "%27", "\\", "%5C", '"', "%22", " ", "%20")), 4);
}


function clearmulti($str, $liste) {
	if ($str == null) {
		return '';
	}
	$sortie = "";
	foreach(str_split($str) as $lettre) {
		$replaced = false;
		for($i = 0; $i < count($liste); $i += 2) {
			if ($lettre == $liste[$i]) {
				$sortie .= $liste[$i+1];
				$replaced = true;
			}
		}
		if (!$replaced) {
			$sortie .= $lettre;
		}
	}
	return $sortie;
}

?>