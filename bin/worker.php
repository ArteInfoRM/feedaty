<?php
/**
 * Local Feedaty changes by Tecnoacquisti.com.
 *
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$mode = $argv[1] ?? '';
$shopId = filter_var($argv[2] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
if ($argc !== 3 || !in_array($mode, ['--check', '--run'], true) || !$shopId) {
    fwrite(STDERR, "Usage: php modules/feedaty/bin/worker.php --check|--run SHOP_ID\n");
    exit(1);
}

$root = dirname(__DIR__, 3);
if (!is_file($root . '/config/config.inc.php') || !chdir($root)) {
    fwrite(STDERR, "PrestaShop root unavailable.\n");
    exit(1);
}
$_GET['id_shop'] = $shopId;
$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = '443';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $root . '/index.php';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';

try {
    require $root . '/config/config.inc.php';
    $context = Context::getContext();
    if ((int) $context->shop->id !== $shopId || !$context->shop->active) {
        throw new RuntimeException('Unexpected shop');
    }
    Shop::setContext(Shop::CONTEXT_SHOP, $shopId);
    $_SERVER['HTTP_HOST'] = $_SERVER['SERVER_NAME'] = $context->shop->domain_ssl;
    if (!Module::isEnabled('feedaty') || !Module::getInstanceByName('feedaty')
        || !method_exists('FeedatyWebservice', 'processFeedatyQueue')) {
        throw new RuntimeException('Module unavailable');
    }
    $service = new FeedatyWebservice($context->language->iso_code);
    $service->processFeedatyQueue($mode === '--check');
    if ($mode === '--check') {
        echo "Feedaty worker ready for shop $shopId\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Feedaty worker failed for shop ' . $shopId . ' at ' . basename($e->getFile()) . ':' . $e->getLine() . PHP_EOL);
    exit(1);
}
