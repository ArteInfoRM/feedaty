<?php
/**
 * @author Tecnoacquisti.com
 * @copyright 2026 Tecnoacquisti.com
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0
 */
declare(strict_types=1);

// Run from a disposable PrestaShop root with Feedaty installed and network disabled.
// php -d zend.assertions=1 -d assert.exception=1 -d disable_functions=curl_init,curl_setopt,curl_exec,curl_getinfo,curl_close modules/feedaty/tests/cache.php
if (PHP_SAPI !== 'cli' || (int) ini_get('zend.assertions') !== 1 || function_exists('curl_init')) {
    exit(1);
}

if (!function_exists('curl_init')) {
    function curl_init(string $url): object
    {
        assert(str_starts_with($url, 'https://widget.feedaty.com/'));

        return (object) ['url' => $url, 'options' => []];
    }

    function curl_setopt(object $handle, int $key, $value): bool
    {
        $handle->options[$key] = $value;

        return true;
    }

    function curl_exec(object $handle): string
    {
        global $calls, $status, $fixture;
        ++$calls;
        assert($handle->options[CURLOPT_SSL_VERIFYHOST] === 2);
        assert($handle->options[CURLOPT_SSL_VERIFYPEER] === true);
        assert($handle->options[CURLOPT_FOLLOWLOCATION] === false);
        assert($handle->options[CURLOPT_TIMEOUT] === 2);
        if ($status !== 200) {
            usleep(150000);

            return 'Upstream error';
        }

        return $fixture;
    }

    function curl_getinfo(object $handle, int $key): int
    {
        global $status;

        return $status;
    }

    function curl_close(object $handle): void
    {
    }
}

$_GET['id_shop'] = 1;
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REQUEST_METHOD'] = 'GET';
require 'config/config.inc.php';
$module = Module::getInstanceByName('feedaty');
assert($module && $module->active);
$db = Db::getInstance();
$table = _DB_PREFIX_ . 'feedaty_responses';
foreach ([$table, _DB_PREFIX_ . 'feedaty_delivery'] as $name) {
    if (!$db->execute("CREATE TEMPORARY TABLE `copy_$name` LIKE `$name`")
        || !$db->execute("CREATE TEMPORARY TABLE `$name` LIKE `copy_$name`")) {
        throw new RuntimeException('Cannot isolate tables.');
    }
}
Configuration::set('feedaty_code', 'Demo');
Configuration::set('feedaty_secret', 'fixture');
$service = new FeedatyWebservice('it');
$memo = new ReflectionProperty(FeedatyWebservice::class, 'widgetLists');
$nextRequest = static function () use ($memo): void {
    $memo->setValue(null, []);
};
$jobs = static function () use ($table, $db): int {
    return (int) $db->getValue("SELECT COUNT(*) FROM `$table` WHERE cache_key LIKE 'refresh:%'", false);
};
$fixture = json_encode(array_fill_keys(['merchant', 'product', 'carousel', 'carouselproduct'], [
    'variants' => ['sample' => ['html' => 'sample', 'name_shown_it-IT' => 'Sample', 'size_shown_it-IT' => '100', 'thumb' => 'sample.png']],
]));
$calls = 0;
$status = 200;
$first = $service->fdGetData();
assert($first && $calls === 1);
$db->execute("UPDATE `$table` SET saved_at=UNIX_TIMESTAMP()-129500");
$nextRequest();
assert($service->fdGetData() === $first && $jobs() === 0 && $calls === 1);
$db->execute("UPDATE `$table` SET saved_at=UNIX_TIMESTAMP()-129601");
assert((new FeedatyWebservice('it'))->fdGetData() === $first && $jobs() === 0);
$nextRequest();
$status = 502;
assert($service->fdGetData() === $first && $jobs() === 1 && $calls === 1);
$nextRequest();
assert($service->fdGetData() === $first && $jobs() === 1);
$service->processFeedatyQueue(true);
assert($calls === 1 && $jobs() === 1);
$service->processFeedatyQueue();
assert($calls === 2 && $jobs() === 0);
$nextRequest();
assert($service->fdGetData() === $first && $calls === 2 && $jobs() === 0);
foreach ([503, 504, 429] as $status) {
    assert(!$service->refreshWidgets() && $service->fdGetData() === $first);
}
$status = 200;
$fixture = 'Bad Gateway';
assert(!$service->refreshWidgets());
$fixture = str_replace('sample', 'updated', json_encode($first));
$other = new PDO('mysql:host=' . _DB_SERVER_ . ';dbname=' . _DB_NAME_, _DB_USER_, _DB_PASSWD_);
$lock = 'feedaty_' . sha1(_DB_NAME_ . ':Demo:widgets');
assert((int) $other->query("SELECT GET_LOCK('$lock',0)")->fetchColumn() === 1);
$before = $calls;
assert(!$service->refreshWidgets() && $before === $calls);
$other->query("SELECT RELEASE_LOCK('$lock')");
assert($service->refreshWidgets() && $service->fdGetData() !== $first);
$nextRequest();
assert($service->fdGetData() === json_decode($fixture, true));
$original = $fixture;
$fixture = json_encode(array_fill_keys(['merchant', 'product', 'carousel', 'carouselproduct'], ['variants' => []]));
assert(!$service->refreshWidgets());
$nextRequest();
assert($service->fdGetData() === json_decode($original, true));
$fixture = $original;
Context::getContext()->employee = new Employee(1);
assert((int) Context::getContext()->employee->id > 0);
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ['feedaty_refresh_widgets' => '1', 'feedaty_refresh_token' => 'invalid'];
$before = $calls;
$module->getContent();
assert($calls === $before);
$_POST['feedaty_refresh_token'] = Tools::getAdminTokenLite('AdminModules');
$settings = $module->getContent();
assert($calls === $before + 1 && str_contains($settings, 'id="feedaty-refresh-widgets"'));
assert(str_contains($settings, 'alert alert-success'));
$fixture = '{"data":{"Product":{"RatingsCount":2}}}';
assert($service->getRatings('product', 10)->Product->RatingsCount === 2);
$db->execute("UPDATE `$table` SET saved_at=UNIX_TIMESTAMP()-129601 WHERE cache_key='Demo:product:10'");
$fixture = '{"data":{"Product":{"RatingsCount":3}}}';
$before = $calls;
assert($service->getRatings('product', 10)->Product->RatingsCount === 2 && $jobs() === 1);
assert($calls === $before);
Configuration::set('feedaty_code', 'Other');
$service->processFeedatyQueue();
assert($jobs() === 1 && $calls === $before);
Configuration::set('feedaty_code', 'Demo');
$service->processFeedatyQueue();
assert($service->getRatings('product', 10)->Product->RatingsCount === 3 && $jobs() === 0);
$db->execute("UPDATE `$table` SET saved_at=UNIX_TIMESTAMP()-129601 WHERE cache_key='Demo:product:10'");
assert($service->getRatings('product', 10)->Product->RatingsCount === 3);
$db->execute("UPDATE `$table` SET saved_at=UNIX_TIMESTAMP()-301 WHERE cache_key LIKE 'refresh:%'");
$fixture = '{"data":{"Product":{"RatingsCount":4}}}';
assert($service->getRatings('product', 10)->Product->RatingsCount === 4);
$db->execute("UPDATE `$table` SET saved_at=UNIX_TIMESTAMP()-604801 WHERE cache_key='Demo:product:10'");
$status = 504;
assert($service->getRatings('product', 10) === null);
$status = 200;
Configuration::set('feedaty_code', 'Batch');
for ($id = 1; $id <= 6; ++$id) {
    assert($service->getRatings('product', $id)->Product->RatingsCount === 4);
}
$db->execute("UPDATE `$table` SET saved_at=UNIX_TIMESTAMP()-129601 WHERE cache_key LIKE 'Batch:product:%'");
$before = $calls;
for ($id = 1; $id <= 6; ++$id) {
    assert($service->getRatings('product', $id)->Product->RatingsCount === 4);
}
assert($calls === $before);
$db->execute("INSERT INTO `$table` VALUES ('pause:orders:1','',UNIX_TIMESTAMP())");
$service->processFeedatyQueue();
assert($calls === $before + 5);
$service->processFeedatyQueue();
assert($calls === $before + 6);
echo "Cache checks passed on ", _PS_VERSION_, PHP_EOL;
