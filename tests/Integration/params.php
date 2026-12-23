<?php

/**
 * Turns the plugin on with the given settings, in the site's database, and prints its id.
 *
 *   php tests/Integration/params.php <joomla root> <json>
 */

if (PHP_SAPI !== 'cli' || $argc < 3 || !is_file($argv[1] . '/configuration.php')) {
    fwrite(STDERR, "Usage: php params.php <joomla root> <json>\n");
    exit(2);
}

json_decode($argv[2], true, 8, JSON_THROW_ON_ERROR);
require $argv[1] . '/configuration.php';

$config   = new JConfig();
$database = new mysqli($config->host, $config->user, $config->password, $config->db);
$query    = $database->prepare(
    "UPDATE {$config->dbprefix}extensions SET enabled = 1, params = ? WHERE type = 'plugin' AND folder = 'content' AND element = 'qrzlitegallery'"
);
$query->bind_param('s', $argv[2]);
$query->execute();

echo $database->query(
    "SELECT extension_id FROM {$config->dbprefix}extensions WHERE type = 'plugin' AND folder = 'content' AND element = 'qrzlitegallery'"
)->fetch_column(), "\n";
