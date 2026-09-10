<?php
// Proxy pour compatibilité : redirige vers le vrai get_live_events.php à la racine
chdir(__DIR__ . '/../');
require_once __DIR__ . '/../get_live_events.php';
