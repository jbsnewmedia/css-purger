<?php

include '../src/CssPurger.php';
include '../src/Vendors/FontAwesome.php';

use JBSNewMedia\CssPurger\Vendors\FontAwesome;

// assets/css/fontawesome.css = Font Awesome Free 7.3.1 css/all.css
$file = realpath('./assets/css/fontawesome.css');
$cssService = new FontAwesome($file);
$cssService->loadContent();
$cssService->prepareContent();
$cssService->runContent();

$cssService->addSelectors([
    '.fa-solid',
    '.fa-brands',
    '.fab',
    '.fa-phone',
    '.fa-facebook',
    '.fa-instagram',
    '.fa-spin',
]);

$file_css = './assets/css/fontawesome-purged.css';
$file_min = './assets/css/fontawesome-purged.min.css';
$parsed_css = './assets/parsed/fontawesome-purged.css';
$parsed_min = './assets/parsed/fontawesome-purged.min.css';

file_put_contents($file_css, $cssService->generateOutput(false));
file_put_contents($file_min, $cssService->generateOutput());

function getHash($file) {
    return hash_file('sha256', $file);
}

foreach ([[$file_css, $parsed_css, 'CSS'], [$file_min, $parsed_min, 'Minified CSS']] as $check) {
    $current = getHash($check[0]);
    $parsed = file_exists($check[1]) ? getHash($check[1]) : '';
    echo "Checking " . $check[2] . " files:\n";
    echo "Current: " . $current . "\n";
    echo "Parsed:  " . $parsed . "\n";
    echo $current === $parsed ? $check[2] . " files match! (SHA256)\n\n" : $check[2] . " files DO NOT match!\n\n";
}

// the purged file must stay valid: balanced braces and parentheses
$min = file_get_contents($file_min);
if (substr_count($min, '{') === substr_count($min, '}') && substr_count($min, '(') === substr_count($min, ')')) {
    echo "Braces and parentheses are balanced!\n";
} else {
    echo "Braces or parentheses are NOT balanced!\n";
}
