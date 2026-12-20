<?php
/*
* 2007-2017 PrestaShop
*
* NOTICE OF LICENSE
*
* This source file is subject to the Academic Free License (AFL 3.0)
* that is bundled with this package in the file LICENSE.txt.
* It is also available through the world-wide-web at this URL:
* http://opensource.org/licenses/afl-3.0.php
* If you did not receive a copy of the license and are unable to
* obtain it through the world-wide-web, please send an email
* to license@prestashop.com so we can send you a copy immediately.
*
*  @author Feedaty <info@feedaty.com>
*  @copyright  2017 Feedaty
*  @version  Release: 8.3.10 $
*/

if (!defined('_PS_VERSION_'))
    exit;
/**
*
*
*
*/

class FeedatyWebservice extends Feedaty
{
    private const FRESH_SECONDS = 129600;
    private const MAX_AGE = 604800;
    private const RETRY_SECONDS = 900;
    private const REFRESH_WAIT = 300;

    /** @var array<string, array|null> Shared across hooks in this PHP request. */
    private static array $widgetLists = [];

    public function __construct($feedaty_lang)
    {
        $this->feedaty_current_language = $feedaty_lang;
    }

    /**
     * Keep OAuth and order requests on the original HTTPS endpoint.
     *
     * @param resource|CurlHandle $ch
     */
    private function secureApiTransport($ch)
    {
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 3);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
    }

    /**
    * Function getReqToken - get the request token
    *
    * @return $response
    *
    */
    private function getReqToken(){

        $header = [ 'Content-Type: application/x-www-form-urlencoded'];
        $url = "https://api.feedaty.com/OAuth/RequestToken";

        $ch = curl_init($url);

        curl_setopt($ch, CURLOPT_HTTPGET, 1);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        $this->secureApiTransport($ch);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER , 1);

        $body = curl_exec($ch);
        $response = is_string($body) && curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200
            ? json_decode($body)
            : null;

        curl_close($ch);

        return $response;
    }


    /**
    * Function serializeData - serialize data to send
    *
    * @param $fields
    *
    * @return $dati
    */
    private function serializeData($fields){
        $data = '';
        foreach($fields as $k => $v){
            $data .= $k . '=' . urlencode($v) . '&';
        }
        rtrim($data, '&');
        return $data;
    }


    /**
    * Function getAccessToken - get the access token
    *
    * @param $token
    *
    * @return $response - the access token
    */
    private function getAccessToken($token){

        $merchant = Configuration::get('feedaty_code');
        $secret = Configuration::get('feedaty_secret');

        if (empty($token->RequestToken) || !is_string($token->RequestToken)) {
            return null;
        }

        $encripted_code = $this->encryptToken($token,$merchant,$secret);

        $fields = [ 'oauth_token' => $token->RequestToken,'grant_type'=>'authorization' ];

        $header = [ 'Content-Type: application/x-www-form-urlencoded','Authorization: Basic '.$encripted_code,'User-Agent: Prestahop' ];
        $dati = $this->serializeData($fields);
        $url = "https://api.feedaty.com/OAuth/AccessToken";

        $ch = curl_init($url);

        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $dati);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
        $this->secureApiTransport($ch);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER , 1);

        $body = curl_exec($ch);
        $response = is_string($body) && curl_getinfo($ch, CURLINFO_HTTP_CODE) === 200
            ? json_decode($body)
            : null;

        curl_close($ch);

        return $response;
    }


    /**
    * Function encryptToken
    *
    * @param $token
    * @param $merchant
    * @param $secret
    *
    * @return $base64_sha_token - the encrypted token
    */
    private function encryptToken($token,$merchant,$secret){

        $sha_token = sha1($token->RequestToken.$secret);
        $base64_sha_token = base64_encode($merchant.":".$sha_token);
        return $base64_sha_token;
    }


    /** Group refresh jobs by shop and merchant without wildcard characters. */
    private function refreshPrefix(string $merchant): string
    {
        return 'refresh:' . sha1((int) Context::getContext()->shop->id . ':' . $merchant) . ':';
    }

    /** Let the existing worker refresh a stale entry. Never postpone it indefinitely. */
    private function deferRefresh(string $merchant, string $kind, int $id): bool
    {
        $table = _DB_PREFIX_ . 'feedaty_responses';
        $db = Db::getInstance();
        $key = pSQL($this->refreshPrefix($merchant) . $kind . ':' . $id);
        $pending = $db->getValue("SELECT saved_at FROM `$table` WHERE cache_key='$key'", false);
        if ($pending !== false) {
            return (int) $pending > time() - self::REFRESH_WAIT;
        }

        return $db->execute("INSERT IGNORE INTO `$table` (cache_key,payload,saved_at) VALUES ('$key','',UNIX_TIMESTAMP())", false);
    }

    /** Only process known request types and identifiers from this shop's queue. */
    private function refreshPending(): void
    {
        $merchant = (string) Configuration::get('feedaty_code');
        if (!preg_match('/^[a-zA-Z0-9_-]{1,80}$/D', $merchant)) {
            return;
        }
        $prefix = $this->refreshPrefix($merchant);
        $db = Db::getInstance();
        $table = _DB_PREFIX_ . 'feedaty_responses';
        $rows = $db->executeS("SELECT cache_key,saved_at FROM `$table` WHERE cache_key LIKE '$prefix%'
            ORDER BY saved_at,cache_key LIMIT 5", true, false);
        foreach ($rows ?: [] as $row) {
            $key = $row['cache_key'];
            if (preg_match('/^' . $prefix . '(widgets|merchant|product|reviews):([0-9]{1,10})$/D', $key, $parts)) {
                $id = (int) $parts[2];
                $product = in_array($parts[1], ['product', 'reviews'], true);
                if ($product ? $id > 0 && $id <= 2147483647 : $id === 0) {
                    $this->readFeedaty($parts[1], $id, true);
                }
            }
            $db->execute("DELETE FROM `$table` WHERE cache_key='" . pSQL($key) . "' AND saved_at=" . (int) $row['saved_at'], false);
        }
    }

    /** Read presentation data with bounded latency and a retained fallback. */
    private function readFeedaty(string $kind, int $id = 0, bool $worker = false, bool $force = false): ?array
    {
        $merchant = (string) Configuration::get('feedaty_code');
        if (!preg_match('/^[a-zA-Z0-9_-]{1,80}$/D', $merchant)) {
            return null;
        }
        $key = $merchant . ':' . $kind . ':' . $id;
        $table = _DB_PREFIX_ . 'feedaty_responses';
        $db = Db::getInstance();
        $fallback = null;
        $lock = 'feedaty_' . sha1(_DB_NAME_ . ':' . $merchant . ':' . $kind);
        $held = false;
        try {
            for ($pass = 0; $pass < 2; ++$pass) {
                $fallback = null;
                $row = $db->getRow("SELECT payload,saved_at FROM `$table` WHERE cache_key='" . pSQL($key) . "'", false);
                if ($row && (int) $row['saved_at'] > time() - self::MAX_AGE) {
                    $fallback = $this->decodeFeedaty($kind, base64_decode($row['payload'], true) ?: '');
                    if (!$force && $fallback !== null && (int) $row['saved_at'] > time() - self::FRESH_SECONDS) {
                        return $fallback;
                    }
                }
                if (!$force && $db->getValue("SELECT 1 FROM `$table` WHERE cache_key IN ('pause:$merchant:$kind','pause:" . pSQL($key) . "') AND saved_at > " . (time() - self::RETRY_SECONDS), false)) {
                    return $fallback;
                }
                if (!$held && !$worker && !$force && $fallback !== null && $this->deferRefresh($merchant, $kind, $id)) {
                    return $fallback;
                }
                if (!$held) {
                    $held = (int) $db->getValue("SELECT GET_LOCK('$lock',0)", false) === 1;
                    if (!$held) {
                        return $force ? null : $fallback;
                    }
                }
            }

            $paths = [
                'widgets' => 'widget_list/2021/' . $merchant,
                'reviews' => 'ratings/' . $merchant . '/product/all/' . $id . '/ws',
                'product' => 'ratings/' . $merchant . '/product/all/' . $id,
                'merchant' => 'ratings/' . $merchant . '/merchant/all/',
            ];
            $ch = curl_init('https://widget.feedaty.com/v3.0.0/' . $paths[$kind]);
            $this->secureApiTransport($ch);
            curl_setopt($ch, CURLOPT_TIMEOUT, 2);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $value = $code === 200 && is_string($body) ? $this->decodeFeedaty($kind, $body) : null;
            if ($value === null) {
                $pause = $code === 0 || $code >= 500 || $code === 429 ? $merchant . ':' . $kind : $key;
                $this->saveFeedaty('pause:' . $pause, '');
                return $force ? null : $fallback;
            }
            $saved = $this->saveFeedaty($key, $body);
            if ($force && !$saved) {
                return null;
            }

            return $value;
        } catch (Throwable $e) {
            return $force ? null : $fallback;
        } finally {
            if ($held) {
                $db->getValue("SELECT RELEASE_LOCK('$lock')", false);
            }
        }
    }

    /** Reject invalid API responses before replacing a usable cache entry. */
    private function decodeFeedaty(string $kind, string $body): ?array
    {
        if (strlen($body) > 2097152) {
            return null;
        }
        $data = json_decode($body, true, 64);
        if (!is_array($data) || isset($data['error']) || isset($data['Error']) || ($data['Success'] ?? true) === false) {
            return null;
        }
        if ($kind === 'widgets') {
            $hasMarkup = false;
            foreach (['merchant', 'product', 'carousel', 'carouselproduct'] as $widget) {
                if (!is_array($data[$widget]['variants'] ?? null)) {
                    return null;
                }
                foreach ($data[$widget]['variants'] as $variant) {
                    if (!is_string($variant['html'] ?? null) || trim($variant['html']) === '') {
                        return null;
                    }
                    $hasMarkup = true;
                }
            }

            return $hasMarkup ? $data : null;
        }
        if ($kind === 'reviews') {
            if (!is_array($data['Feedbacks'] ?? null) || !array_key_exists('Product', $data)) {
                return null;
            }
            if ($data['Product'] === null && !$data['Feedbacks']) {
                return [];
            }
            $url = $data['Product']['Url'] ?? $data['Url'] ?? '';
            if (!is_string($url) || !filter_var($url, FILTER_VALIDATE_URL)
                || !in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)
                || strpbrk($url, "\"'<>") !== false || !is_array($data['Product'])) {
                return null;
            }
            foreach ($data['Feedbacks'] as $feedback) {
                if (!is_numeric($feedback['ProductRating'] ?? null)) {
                    return null;
                }
            }
            $data['Product']['Url'] = $url;

            return $data;
        }

        return is_array($data['data'] ?? null) && is_numeric($data['data']['RatingsCount'] ?? $data['data']['Product']['RatingsCount'] ?? null)
            ? $data['data'] : null;
    }

    /** Store only validated JSON or an empty retry marker. */
    private function saveFeedaty(string $key, string $body): bool
    {
        $table = _DB_PREFIX_ . 'feedaty_responses';
        return Db::getInstance()->execute("INSERT INTO `$table` (cache_key,payload,saved_at) VALUES ('"
            . pSQL($key) . "','" . pSQL(base64_encode($body)) . "'," . time()
            . ') ON DUPLICATE KEY UPDATE payload=VALUES(payload),saved_at=VALUES(saved_at)', false);
    }

    /** Return ratings in the original object format. */
    public function getRatings($scope = 'merchant', $sku = null, $lang = null)
    {
        if (!in_array($scope, ['merchant', 'product'], true)
            || ($scope === 'product' && !filter_var($sku, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]))) {
            return null;
        }

        return json_decode(json_encode($this->readFeedaty($scope, (int) $sku)));
    }

    /** Return widget definitions. */
    public function fdGetData()
    {
        $key = $this->refreshPrefix((string) Configuration::get('feedaty_code'));
        if (!array_key_exists($key, self::$widgetLists)) {
            self::$widgetLists[$key] = $this->readFeedaty('widgets');
        }

        return self::$widgetLists[$key];
    }

    /** Only an explicit admin request can bypass the widget TTL and cooldown. */
    public function refreshWidgets(): bool
    {
        $widgets = $this->readFeedaty('widgets', 0, false, true);
        if ($widgets === null) {
            return false;
        }
        self::$widgetLists[$this->refreshPrefix((string) Configuration::get('feedaty_code'))] = $widgets;

        return true;
    }

    /** Return reviews for one product. */
    public function fdGetProductData($id)
    {
        return filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            ? $this->readFeedaty('reviews', (int) $id) : null;
    }

    /** Cleanup runs outside page requests. */
    public function fdRemoveExpiredCache()
    {
    }

    /** Opening module settings must not discard the fallback. */
    public function _delete_feedaty_cache()
    {
    }

    /**
     * Disable outbound diagnostics and report the local policy to the admin form.
     *
     * @param string $error Optional diagnostic message
     * @param int $lang Language identifier
     *
     * @return object|null
     */
    public function sendPluginInfo($error = '', $lang = 1)
    {
        if (func_num_args() < 3) {
            return null;
        }

        return (object) [
            'SetPluginKeyValueResult' => (object) [
                'ResultCode' => 1,
                'ResultDescription' => 'Feedaty diagnostics are disabled on this shop.',
            ],
        ];
    }
    /** Queue the configured order status once. */
    public function fdSendOrder($params)
    {
        $state = (int) ($params['newOrderStatus']->id ?? 0);
        if ($state > 0 && $state === (int) Configuration::get('feedaty_status_request')) {
            $this->enqueueFeedaty((int) ($params['id_order'] ?? 0), 'insert', $state);
        }
    }

    /** Queue the initial history event separately. */
    public function fdLogOrder($params)
    {
        $this->enqueueFeedaty((int) ($params['order']->id ?? 0), 'history', (int) ($params['orderStatus']->id ?? 0));
    }

    /** Retain identifiers only. The primary key prevents duplicate hook deliveries. */
    private function enqueueFeedaty(int $id, string $kind, int $state): void
    {
        if ($id < 1 || $state < 1 || !in_array($kind, ['history', 'insert'], true)) {
            return;
        }
        try {
            $table = _DB_PREFIX_ . 'feedaty_delivery';
            if (Db::getInstance()->execute("INSERT INTO `$table` (id_order,kind,id_state,next_at,created_at)
                VALUES ($id,'$kind',$state,UNIX_TIMESTAMP()+30,UNIX_TIMESTAMP())
                ON DUPLICATE KEY UPDATE id_order=VALUES(id_order)", false)) {
                return;
            }
        } catch (Throwable $e) {
            // Checkout must stay available if the queue is unavailable.
        }
        error_log('Feedaty queue write failed.');
    }

    /** Dispatch a small batch under a single database lock. */
    public function processFeedatyQueue(bool $checkOnly = false): void
    {
        if (PHP_SAPI !== 'cli') {
            return;
        }
        $db = Db::getInstance();
        $table = _DB_PREFIX_ . 'feedaty_delivery';
        $cache = _DB_PREFIX_ . 'feedaty_responses';
        $orders = _DB_PREFIX_ . 'orders';
        $shopId = (int) Context::getContext()->shop->id;
        if ($shopId < 1) {
            throw new RuntimeException('Missing shop context');
        }
        $lock = 'feedaty_delivery_' . sha1(_DB_NAME_ . ':' . _DB_PREFIX_ . ':' . $shopId);
        if ((int) $db->getValue("SELECT GET_LOCK('$lock',0)", false) !== 1) {
            if ($checkOnly) {
                throw new RuntimeException('Worker lock unavailable');
            }
            return;
        }
        try {
            if ($checkOnly) {
                if ($db->getValue("SELECT COUNT(*) FROM `$table`", false) === false
                    || $db->getValue("SELECT COUNT(*) FROM `$cache`", false) === false) {
                    throw new RuntimeException('Queue unavailable');
                }
                return;
            }
            $db->execute("DELETE FROM `$cache` WHERE saved_at <= UNIX_TIMESTAMP()-604800
                OR (cache_key LIKE 'pause:%' AND saved_at <= UNIX_TIMESTAMP()-900) LIMIT 500", false);
            $db->execute("UPDATE `$table` d INNER JOIN `$orders` o ON o.id_order=d.id_order
                SET d.status='review',d.reason='interrupted' WHERE d.status='sending' AND o.id_shop=$shopId", false);
            $paused = $db->getValue("SELECT 1 FROM `$cache` WHERE cache_key='pause:orders:$shopId' AND saved_at>UNIX_TIMESTAMP()-900", false);
            $jobs = $paused ? [] : $db->executeS("SELECT d.* FROM `$table` d INNER JOIN `$orders` o ON o.id_order=d.id_order
                WHERE o.id_shop=$shopId AND d.status='queued' AND d.next_at<=UNIX_TIMESTAMP()
                ORDER BY d.next_at,d.id_order,d.kind LIMIT 5", true, false);
            foreach ($jobs ?: [] as $job) {
                $id = (int) $job['id_order'];
                $kind = $job['kind'];
                if (!in_array($kind, ['history', 'insert'], true)) {
                    continue;
                }
                $where = "id_order=$id AND kind='$kind'";
                $result = 'invalid_order';
                try {
                    $payload = $this->feedatyPayload($id, $kind, (int) $job['id_state']);
                    if ($payload !== null) {
                        $result = 'oauth';
                        $token = $this->getAccessToken($this->getReqToken());
                        if (is_string($token->AccessToken ?? null) && strlen($token->AccessToken) <= 4096
                            && preg_match('/^[!-~]+$/D', $token->AccessToken)) {
                            if (!$db->execute("UPDATE `$table` SET status='sending' WHERE $where AND status='queued'", false)
                                || $db->Affected_Rows() !== 1) {
                                return;
                            }
                            $result = 'uncertain';
                            $result = $this->deliverFeedaty($kind, $id, $payload, $token->AccessToken);
                        }
                    }
                } catch (Throwable $e) {
                    // Preserve the last known phase without recording sensitive data.
                }
                $retry = in_array($result, ['oauth', 'not_connected'], true);
                $status = $result === 'accepted' ? 'done' : ($retry ? 'queued' : 'review');
                $db->execute("UPDATE `$table` SET status='$status',reason='" . pSQL($result) . "',
                    attempts=attempts+1,next_at=UNIX_TIMESTAMP()+900 WHERE $where", false);
                if ($status === 'review') {
                    syslog(LOG_WARNING, 'Feedaty delivery requires review: ' . $result);
                }
                if ($retry || $result === 'uncertain') {
                    $this->saveFeedaty('pause:orders:' . $shopId, '');
                    break;
                }
            }

            // Cache refresh must not affect order delivery or the worker exit status.
            try {
                $this->refreshPending();
            } catch (Throwable $e) {
                error_log('Feedaty cache refresh unavailable.');
            }
        } finally {
            $db->getValue("SELECT RELEASE_LOCK('$lock')", false);
        }
    }

    /** Rebuild the original order data only at delivery time. */
    private function feedatyPayload(int $id, string $kind, int $stateId): ?string
    {
        $order = new Order($id);
        if (!Validate::isLoadedObject($order) || (int) $order->id_shop !== (int) Context::getContext()->shop->id) {
            return null;
        }
        $customer = new Customer((int) $order->id_customer);
        if (!Validate::isLoadedObject($customer) || !Validate::isEmail($customer->email) || $customer->deleted) {
            return null;
        }
        $entry = [
            'ID' => $id,
            'Date' => $order->date_add,
            'CustomerEmail' => $customer->email,
            'CustomerID' => $customer->email,
            'Platform' => 'PrestaShop ' . _PS_VERSION_,
        ];
        if ($kind === 'history') {
            $state = new OrderState($stateId, (int) $order->id_lang);
            if (!Validate::isLoadedObject($state) || !is_string($state->name) || !Validate::isGenericName($state->name)) {
                return null;
            }
            $entry['Status'] = $state->name;
        } else {
            $address = new Address((int) $order->id_address_delivery);
            $country = new Country((int) $address->id_country);
            $entry['Culture'] = in_array($country->iso_code, ['IT', 'FR', 'DE', 'ES'], true) ? strtolower($country->iso_code) : 'en';
            $entry['Products'] = [];
            foreach ($order->getProducts() as $item) {
                $pid = (int) $item['product_id'];
                if ($pid < 1) {
                    return null;
                }
                $product = new Product($pid, false, (int) $order->id_lang, (int) $order->id_shop);
                if (!Validate::isLoadedObject($product)) {
                    return null;
                }
                $name = $item['product_attribute_id'] ? $product->name : $item['product_name'];
                $ean = (string) ($item['product_attribute_id'] ? $product->ean13 : ($item['ean13'] ?? $item['product_ean13'] ?? ''));
                if (!is_string($name) || !Validate::isCatalogName($name) || Tools::strlen($name) > 512) {
                    return null;
                }
                $url = Context::getContext()->link->getProductLink($product);
                if (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
                    return null;
                }
                $cover = Product::getCover($pid);
                $thumbnail = '';
                if (!empty($cover['id_image'])) {
                    $image = new Image((int) $cover['id_image']);
                    $thumbnail = rtrim(Context::getContext()->shop->getBaseURL(true), '/') . '/img/p/' . $image->getExistingImgPath() . '.jpg';
                    if (!filter_var($thumbnail, FILTER_VALIDATE_URL)) {
                        return null;
                    }
                }
                $entry['Products'][] = [
                    'SKU' => $pid,
                    'Name' => $name,
                    'EAN' => preg_match('/^[0-9]{8,14}$/D', $ean) ? $ean : '',
                    'Brand' => '',
                    'URL' => $url,
                    'ThumbnailURL' => $thumbnail,
                ];
            }
            if (!$entry['Products']) {
                return null;
            }
        }
        $json = json_encode(['orders' => [$entry]]);

        return is_string($json) && strlen($json) <= 2097152 ? $json : null;
    }

    /** Do not replay a POST when receipt is uncertain. */
    private function deliverFeedaty(string $kind, int $id, string $payload, string $token): string
    {
        $path = $kind === 'insert' ? 'Insert' : 'RecordOrdersDataHistory';
        $ch = curl_init('https://api.feedaty.com/Orders/' . $path);
        $this->secureApiTransport($ch);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Authorization: Oauth ' . $token]);
        $body = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_errno($ch);
        curl_close($ch);
        if ($body === false && in_array($error, [CURLE_COULDNT_RESOLVE_HOST, CURLE_COULDNT_CONNECT], true)) {
            return 'not_connected';
        }
        if ($code !== 200 || !is_string($body)) {
            return 'uncertain';
        }
        $reply = json_decode($body, true);
        if (($reply['Success'] ?? null) !== true) {
            return 'rejected';
        }
        if ($kind === 'insert') {
            if (empty($reply['Data']) || !is_array($reply['Data'])) {
                return 'uncertain';
            }
            foreach ($reply['Data'] as $line) {
                if ((string) ($line['OrderID'] ?? '') !== (string) $id
                    || !in_array($line['Status'] ?? null, [1, 201, '1', '201'], true)) {
                    return 'check_result';
                }
            }
        }

        return 'accepted';
    }

    protected function getConfiguredOrdersStatesIds(): array
    {
        $ids = [
            1, // In attesa di assegno
            2, // pagamento accettato
            9, // in attesa di rifornimento
            10, // In attesa di pagamento con bonifico bancario
            11, // pagamento remoto accettato
            13 // in attesa verifica contrassegno
        ];

        return $ids;
    }


}
