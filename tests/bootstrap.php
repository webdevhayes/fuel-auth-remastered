<?php
$core = getenv('FUEL_CORE_CHECKOUT') ?: dirname(__DIR__, 2).'/fuel-core-remastered';
$bootstrap = $core.'/tests/remaster/bootstrap.php';
if (!is_file($bootstrap)) {
    throw new RuntimeException('Set FUEL_CORE_CHECKOUT to the installed remastered core checkout.');
}
require_once $bootstrap;
require_once dirname(__DIR__).'/bootstrap.php';
// Load the facade without triggering its application-level initialization.
require_once dirname(__DIR__).'/classes/auth.php';
if (!class_exists('AuthException', false)) {
    class_alias(\Auth\AuthException::class, 'AuthException');
}
