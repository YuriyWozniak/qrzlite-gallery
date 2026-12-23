<?php

/**
 * Saves a published article through Joomla's own article model and prints its id.
 *
 *   php tests/Integration/article.php <joomla root> <title> <html>
 */

if (PHP_SAPI !== 'cli' || $argc < 4 || !is_file($argv[1] . '/configuration.php')) {
    fwrite(STDERR, "Usage: php article.php <joomla root> <title> <html>\n");
    exit(2);
}

const _JEXEC = 1;

// The model builds the site's router, whose application reads the request URL.
$_SERVER['HTTP_HOST']   = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';

\define('JPATH_BASE', realpath($argv[1]));
require JPATH_BASE . '/includes/defines.php';
require JPATH_BASE . '/includes/framework.php';
\define('JPATH_COMPONENT', JPATH_ADMINISTRATOR . '/components/com_content');

use Joomla\CMS\Application\AdministratorApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Joomla\Session\SessionInterface;

$container = Factory::getContainer();
$container->alias('session', 'session.cli')->alias(SessionInterface::class, 'session.cli');
// The administrator application, as the model expects it; it is not run.
Factory::$application = $app = $container->get(AdministratorApplication::class);
$app->createExtensionNamespaceMap();

$db = $container->get(DatabaseInterface::class);
$app->loadIdentity(new User((int) $db->setQuery('SELECT MIN(id) FROM #__users')->loadResult()));

$model = $app->bootComponent('com_content')->getMVCFactory()->createModel('Article', 'Administrator', ['ignore_request' => true]);
$saved = $model->save([
    'id' => 0, 'title' => $argv[2], 'alias' => '', 'catid' => 2, 'state' => 1, 'language' => '*', 'access' => 1, 'articletext' => $argv[3],
]);

if (!$saved) {
    fwrite(STDERR, 'Save failed: ' . $model->getError() . "\n");
    exit(1);
}

echo (int) $model->getState('article.id'), "\n";
