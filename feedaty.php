<?php
/*
* 2007-2013 PrestaShop
* 2013-2018 Zoorate
*
* NOTICE OF LICENSE
*f
* This source file is subject to the Academic Free License (AFL 3.0)
* that is bundled with this package in the file LICENSE.txt.
* It is also available through the world-wide-web at this URL:
* http://opensource.org/licenses/afl-3.0.php
* If you did not receive a copy of the license and are unable to
* obtain it through the world-wide-web, please send an email
* to license@prestashop.com so we can send you a copy immediately.
*
*  @author Feedaty <info@feedaty.com>
*  @copyright  2013-2018 Feedaty
*  Local modifications copyright 2026 Tecnoacquisti.com
*  @version  Release: 8.5.0 $
*/

if (!defined('_PS_VERSION_'))
    exit;

class Feedaty extends Module
{


    private const MEDIA_CONSENT = 'FEEDATY_MEDIA_CONSENT';

    /** @var string */
    protected $feedaty_current_language;

    /**
    * Function __construct - The constructor
    *
    */
    public function __construct()
    {
        $this->bootstrap = true;
        $this->name = 'feedaty';
        $this->tab = 'front_office_features';
        $this->version = '8.5.0';
        $this->ps_versions_compliancy = [
            'min' => '8.0',
            'max' => '9.2.999',
        ];
        $this->author = 'Feedaty.com';
        $this->need_instance = 0;

        parent::__construct();

        $this->displayName = $this->l('Feedaty');
        $this->description = $this->l('Feedaty reviews for PrestaShop 8.x and 9.x (9.0 to 9.2). Modified by Tecnoacquisti.com®. Do not install an official update until the custom changes have been reviewed.');
        $this->feedaty_current_language = $this->context->language->iso_code;
        // Call classes from lib

        require(_PS_MODULE_DIR_.$this->name.'/lib/FeedatyClasses.php');

    }

    /**
    * Function install() - called on module install
    *
    *
    */
    public function install()
    {

        if (Shop::isFeatureActive()) Shop::setContext(Shop::CONTEXT_ALL);

        /* Create (if not exists) the feedaty cache table */
        Db::getInstance()->execute('
        CREATE TABLE IF NOT EXISTS `'._DB_PREFIX_.'feedaty_cache` (
            `id_key` VARCHAR(190) NULL,
            `value` TEXT NULL,
            `expiration` INT NULL,
            UNIQUE INDEX `id_key` (`id_key`)
        )
        ENGINE='._MYSQL_ENGINE_.' CHARACTER SET utf8 COLLATE utf8_general_ci;');

        return $this->installDeliveryStorage() && $this->feedatyInstallerVersion();
    }

    /** Create persistent storage without replacing existing deliveries or cached data. */
    public function installDeliveryStorage(): bool
    {
        $queries = [
            "CREATE TABLE IF NOT EXISTS `" . _DB_PREFIX_ . "feedaty_responses` (
                cache_key VARCHAR(190) CHARACTER SET ascii NOT NULL PRIMARY KEY,
                payload MEDIUMTEXT CHARACTER SET ascii NOT NULL,
                saved_at INT UNSIGNED NOT NULL,
                INDEX (saved_at)
            ) ENGINE=InnoDB",
            "CREATE TABLE IF NOT EXISTS `" . _DB_PREFIX_ . "feedaty_delivery` (
                id_order INT UNSIGNED NOT NULL,
                kind ENUM('history','insert') NOT NULL,
                id_state INT UNSIGNED NOT NULL,
                status ENUM('queued','sending','done','review') NOT NULL DEFAULT 'queued',
                attempts INT UNSIGNED NOT NULL DEFAULT 0,
                next_at INT UNSIGNED NOT NULL,
                reason VARCHAR(32) NOT NULL DEFAULT '',
                created_at INT UNSIGNED NOT NULL,
                PRIMARY KEY (id_order,kind),
                INDEX (status,next_at)
            ) ENGINE=InnoDB",
        ];
        foreach ($queries as $query) {
            if (!Db::getInstance()->execute($query, false)) {
                return false;
            }
        }

        return true;
    }

    /**
    * Function uninstall() - called on module uninstall
    *
    *
    */
    public function uninstall()
    {
        Db::getInstance()->execute('DROP TABLE IF EXISTS `'._DB_PREFIX_.'feedaty_cache`');

        if (!parent::uninstall() ||
            !Configuration::deleteByName(self::MEDIA_CONSENT) ||
            !Configuration::deleteByName('feedaty_code') ||
            !Configuration::deleteByName('feedaty_secret') ||
            !Configuration::deleteByName('feedaty_sslprotocol') ||
            !Configuration::deleteByName('feedaty_httpprotocol') ||
            !Configuration::deleteByName('feedaty_store_template') ||
            !Configuration::deleteByName('feedaty_store_position') ||
            !Configuration::deleteByName('feedaty_widget_store_enabled') ||
            !Configuration::deleteByName('feedaty_carousel_template') ||
            !Configuration::deleteByName('feedaty_carousel_position') ||
            !Configuration::deleteByName('feedaty_widget_carousel_enabled') ||
            !Configuration::deleteByName('feedaty_product_template') ||
            !Configuration::deleteByName('feedaty_product_position') ||
            !Configuration::deleteByName('feedaty_widget_product_enabled') ||
            !Configuration::deleteByName('feedaty_widget_prod_prev_en') ||
            !Configuration::deleteByName('feedaty_carouselproduct_template') ||
            !Configuration::deleteByName('feedaty_widget_carouselproduct_enabled') ||
            !Configuration::deleteByName('feedaty_snip_product_enabled') ||
            !Configuration::deleteByName('feedaty_product_review_enabled') ||
            !Configuration::deleteByName('feedaty_count_review') ||
            !Configuration::deleteByName('feedaty_status_request')
        )
            return false;

        return true;
    }

    public function hookDisplayAfterProductThumbs($params) {

        $product_id = Tools::getValue('id_product');

        $product_position = Configuration::get('feedaty_product_position') ;

        $html = "";

        if ( $product_position == 'displayAfterProductThumbs') {

            $feedatyGenerateElements = new FeedatyGenerateElements($this->feedaty_current_language);

            $feedaty_widget_data = ['product' => $feedatyGenerateElements->fdGenerateProductWidget($product_id)];

            $html .= $this->renderWidgets($feedaty_widget_data, 'displayAfterProductThumbs', 'feedaty-template-product.tpl');

        }

        return $html;
    }

    public function hookDisplayProductPriceBlock($params) {

        $product_id = Tools::getValue('id_product');

        $product_position = Configuration::get('feedaty_product_position') ;

        $html = "";

        if ( $product_position == 'displayProductPriceBlock' && ($params["type"] == 'after_price'|| $params["type"] == 'price' )) {

            $feedatyGenerateElements = new FeedatyGenerateElements($this->feedaty_current_language);

            $feedaty_widget_data = ['product' => $feedatyGenerateElements->fdGenerateProductWidget($product_id)];

            return $this->renderWidgets($feedaty_widget_data, 'displayProductPriceBlock', 'feedaty-template-product.tpl');

        }

    }

    public function hookDisplayProductListReviews($params)
    {
        $product = $params['product'];

        if (empty($product['id_product'])) {
            return '';
        }

        $preview_enabled = Configuration::get('feedaty_widget_prod_prev_en');

        if ($preview_enabled != 1) {
            return '';
        }

        $feedatyWebservice = new FeedatyWebservice($this->feedaty_current_language);
        $feedatyWebservice->fdRemoveExpiredCache();

        $data = $feedatyWebservice->getRatings("product", $product['id_product']);

        if ($data && isset($data->Product) && $data->Product !== null && $data->Product->AvgRating > 0 && $data->Product->RatingsCount > 0) {
            $this->smarty->assign('data', $data);
            $this->smarty->assign('shop_url', "//" . Tools::getShopDomain() . __PS_BASE_URI__);
            return $this->fetchTemplate('views/templates/hook/product-list-reviews.tpl');
        }

        return '';

    }

    public function hookDisplayHome($params) {

        $feedatyGenerateElements = new FeedatyGenerateElements($this->feedaty_current_language);

        $store_position = Configuration::get('feedaty_store_position');
        $carousel_position = Configuration::get('feedaty_carousel_position');

        $feedaty_widget_data = [];

        if ( $store_position === 'displayHome' ) {
            $feedaty_widget_data['merchant'] = $feedatyGenerateElements->fdGenerateStoreWidget();
        }

        if ( $carousel_position === 'displayHome' ) {
            $feedaty_widget_data['carousel'] = $feedatyGenerateElements->fdGenerateCarouselWidget();
        }

        return $this->renderWidgets($feedaty_widget_data, 'home', 'feedaty-widget-store.tpl');

    }

    public function hookDisplayFooter($params) {

        $feedatyGenerateElements = new FeedatyGenerateElements($this->feedaty_current_language);

        $store_position = Configuration::get('feedaty_store_position');
        $carousel_position = Configuration::get('feedaty_carousel_position');

        $feedaty_widget_data = [];

        if ( $store_position === 'displayFooter' ) {
            $feedaty_widget_data['merchant'] = $feedatyGenerateElements->fdGenerateStoreWidget();
        }

        if ( $carousel_position === 'displayFooter' ) {
            $feedaty_widget_data['carousel'] = $feedatyGenerateElements->fdGenerateCarouselWidget();
        }

        return $this->renderWidgets($feedaty_widget_data, 'footer', 'feedaty-widget-store.tpl');

    }

    public function hookDisplayTop($params) {

        $feedatyGenerateElements = new FeedatyGenerateElements($this->feedaty_current_language);

        $store_position = Configuration::get('feedaty_store_position');
        $carousel_position = Configuration::get('feedaty_carousel_position');

        $feedaty_widget_data = [];

        if ( $store_position === 'displayTop' ) {
            $feedaty_widget_data['merchant'] = $feedatyGenerateElements->fdGenerateStoreWidget();
        }

        if ( $carousel_position === 'displayTop' ) {
            $feedaty_widget_data['carousel'] = $feedatyGenerateElements->fdGenerateCarouselWidget();
        }

        return $this->renderWidgets($feedaty_widget_data, 'top', 'feedaty-widget-store.tpl');

    }

    public function hookDisplayLeftColumn($params) {

        $feedatyGenerateElements = new FeedatyGenerateElements($this->feedaty_current_language);

        $store_position = Configuration::get('feedaty_store_position');

        $carousel_position = Configuration::get('feedaty_carousel_position');

        $feedaty_widget_data = [];

        if ( $store_position == 'displayLeftColumn' ) {

            $feedaty_widget_data['merchant'] = $feedatyGenerateElements->fdGenerateStoreWidget();

        }

        if ( $carousel_position == 'displayLeftColumn' ) {

            $feedaty_widget_data['carousel'] = $feedatyGenerateElements->fdGenerateCarouselWidget();

        }

        return $this->renderWidgets($feedaty_widget_data, 'leftColumn', 'feedaty-widget-store.tpl');

    }

    public function hookDisplayRightColumn($params) {

        $feedatyGenerateElements = new FeedatyGenerateElements($this->feedaty_current_language);

        $store_position = Configuration::get('feedaty_store_position');

        $carousel_position = Configuration::get('feedaty_carousel_position');

        $feedaty_widget_data = [];

        if ( $store_position == 'displayRightColumn' ) {

            $feedaty_widget_data['merchant'] = $feedatyGenerateElements->fdGenerateStoreWidget();

        }

        if ( $carousel_position == 'displayRightColumn' ) {

            $feedaty_widget_data['carousel'] = $feedatyGenerateElements->fdGenerateCarouselWidget();

        }

        return $this->renderWidgets($feedaty_widget_data, 'rightColumn', 'feedaty-widget-store.tpl');

    }


    // Product
    public function hookDisplayLeftColumnProduct()
    {

        $product_id = Tools::getValue('id_product');

        $product_position = Configuration::get('feedaty_product_position');

        $feedatyGenerateElements = new FeedatyGenerateElements($this->feedaty_current_language);

        $feedaty_widget_data = [];

        if ( $product_position == 'displayLeftColumnProduct') {

            $feedaty_widget_data['product'] = $feedatyGenerateElements->fdGenerateProductWidget($product_id);



        }

        return $this->renderWidgets($feedaty_widget_data, 'leftColumnProduct', 'feedaty-template-product.tpl');

    }

    public function hookDisplayRightColumnProduct()
    {

        $product_id = Tools::getValue('id_product');

        $product_position = Configuration::get('feedaty_product_position');

        $feedatyGenerateElements = new FeedatyGenerateElements($this->feedaty_current_language);

        $feedaty_widget_data = [];

        if ( $product_position == 'displayRightColumnProduct') {

            $feedaty_widget_data['product'] = $feedatyGenerateElements->fdGenerateProductWidget($product_id);



        }

        return $this->renderWidgets($feedaty_widget_data, 'rightColumnProduct', 'feedaty-template-product.tpl');

    }

    public function hookDisplayProductButtons() {

        $product_id = Tools::getValue('id_product');

        $product_position = Configuration::get('feedaty_product_position');

        $feedatyGenerateElements = new FeedatyGenerateElements($this->feedaty_current_language);

        $feedaty_widget_data = [];

        if ( $product_position == 'displayProductButtons') {

            $feedaty_widget_data['product'] = $feedatyGenerateElements->fdGenerateProductWidget($product_id);


        }

        return $this->renderWidgets($feedaty_widget_data, 'productButtons', 'feedaty-template-product.tpl');

    }

    public function hookActionProductAttributeUpdate($params)
    {
        // Codice personalizzato da eseguire quando una combinazione viene aggiornata
        $idProduct = $params['id_product'];
        $idProductAttribute = $params['id_product_attribute'];

    }

    public function hookDisplayProductAdditionalInfo() {

        $product_id = Tools::getValue('id_product');

        $product_position = Configuration::get('feedaty_product_position');

        $microdata_enabled = Configuration::get('feedaty_snip_product_enabled');

        $feedatyGenerateElements = new FeedatyGenerateElements($this->feedaty_current_language);

        $feedaty_widget_data = [];

        if ( $product_position == 'displayProductAdditionalInfo') {

            $feedaty_widget_data['product'] = $feedatyGenerateElements->fdGenerateProductWidget($product_id);


        }

        $html = $this->renderWidgets($feedaty_widget_data, 'ProductAdditionalInfo', 'feedaty-template-product.tpl');

        // Get product microdata
        if ( $microdata_enabled == 1 && version_compare(_PS_VERSION_, '1.7.8', '<') ) {

            $feedatyWebservice = new FeedatyWebservice($this->feedaty_current_language);

            $feedatyWebservice->fdRemoveExpiredCache();

            $data =  $feedatyWebservice->getRatings("product",$product_id);

            if( $data && ($data->Product && (int) $data->Product->RatingsCount > 0) ) {

                $this->smarty->assign('data', $data);

                $html .= $this->fetchTemplate('views/templates/front/product-microdata.tpl');

            }

        }

        return $html;
    }

    public function hookDisplayFooterProduct($params) {

        $product_id = Tools::getValue('id_product');

        $review_tab_enabled = Configuration::get('feedaty_product_review_enabled') ;

        $carousel_product_enabled = Configuration::get('feedaty_widget_carouselproduct_enabled') ;

        $feedatyGenerateElements = new FeedatyGenerateElements($this->feedaty_current_language);

        $feedatyWebservice = new FeedatyWebservice($this->feedaty_current_language);

        $feedatyWebservice->fdRemoveExpiredCache();

        $html = "";

        // Get product review tab html
        if ( $review_tab_enabled == 1) {

            // Get product informations
            $data['data_review'] = $feedatyWebservice->fdGetProductData($product_id);

            //var_dump($data['data_review']);exit;

            if( $data['data_review'] ) {

                // Send n. of reviews to show to smarty
                $data['count_limit'] = $this->reviewCount();

                $data['link'] = $data['data_review']['Product']['Url'];

                // Generate stars img
                if (is_array($data['data_review']['Feedbacks'])) {

                    foreach ($data['data_review']['Feedbacks'] as $k => $v) {

                        $data['data_review']['Feedbacks'][$k]['rating'] = $v['ProductRating'];

                    }

                    $toview['data_review']['Feedbacks'] = array_slice( $data['data_review']['Feedbacks'], 0 , $data['count_limit'] );
                }

                else {

                    $toview['data_review']['Feedbacks'] = [];

                }

                // Send vars to smarty
                $this->smarty->assign('data_review', $toview['data_review']);

                $this->smarty->assign('feedaty_link', $data['link']);
                $this->smarty->assign('feedaty_link_label', $this->l('Read all reviews'));

                $shop_url = str_replace("http://","//",_PS_BASE_URL_.__PS_BASE_URI__);

                $this->smarty->assign('shop_url', $shop_url);

                $tabTitleSuffix ='('.count($toview['data_review']['Feedbacks']).')';

                $tabContent = $this->fetchTemplate('views/templates/front/product-reviews.tpl');

                $this->context->smarty->assign('tabTitleSuffix', $tabTitleSuffix);

                $this->context->smarty->assign('tabContent', $tabContent);

                // Finally retrive template
                $html = $this->fetchTemplate('product-reviews.tpl');

            }

        }

        if( $carousel_product_enabled == 1 ) {

            $html .= $this->renderWidgets(
                ['carouselproduct' => $feedatyGenerateElements->fdGenerateCarouselProductWidget($product_id)],
                'footerProduct',
                'product-carousel.tpl'
            );
        }


        return $html;

    }

    // Other Hooks
    public function hookDisplayBackOfficeHeader() {

        /* Add the css on feedaty backend page */
        $this->context->controller->addCSS(_MODULE_DIR_ . 'feedaty/css/ps_style.css');

    }

    public function hookDisplayHeader( $params ) {

        $this->context->controller->addCSS( _MODULE_DIR_ . 'feedaty/views/css/feedaty_styles.css' );

        $this->context->controller->addCSS( _MODULE_DIR_ . 'feedaty/views/css/product-list-reviews.css' );

        $merchant = Configuration::get('feedaty_code');

        if (is_string($merchant) && preg_match('/^[a-zA-Z0-9_-]{1,80}$/D', $merchant) && (
                Configuration::get('feedaty_widget_store_enabled') ||
                Configuration::get('feedaty_widget_product_enabled') ||
                Configuration::get('feedaty_widget_carousel_enabled') ||
                Configuration::get('feedaty_widget_carouselproduct_enabled')
            )
        ) {

            if ($this->requiresMediaConsent()) {
                $this->context->controller->registerJavascript(
                    'module-feedaty-consent',
                    'modules/feedaty/views/js/feedaty-consent.js',
                    ['position' => 'bottom', 'priority' => 200]
                );

                return;
            }

            $url = "https://widget.feedaty.com/v3.0.0/js/2021/" . $merchant . "/feedaty.min.js";

            $this->context->controller->registerJavascript(
                "feedaty_sdk",
                $url,
                [
                    'server' => 'remote',
                    'position' => 'bottom',
                    'priority' => 200
                ]
            );

        }


        $cssList[] = '/';

    }

    public function hookFilterProductContent(array $params)
    {

        if (empty($params['object']->id) ||
            empty(Configuration::get('feedaty_snip_product_enabled'))
        ) {
            return $params;
        }

        if (version_compare(_PS_VERSION_, '1.7.8', '>=')) {

            $feedatyWebservice = new FeedatyWebservice($this->feedaty_current_language);

            $feedatyWebservice->fdRemoveExpiredCache();

            $product_id = Tools::getValue('id_product');

            $data = $feedatyWebservice->getRatings("product", $product_id);

            if ($data && $data->Product &&
                isset($data->Product->RatingsCount) &&
                (int)$data->Product->RatingsCount > 0
            ) {
                // Modifica direttamente l'oggetto prodotto
                $params['object']->productComments = [
                    'averageRating' => $data->Product->AvgRating,
                    'nbComments' => $data->Product->RatingsCount,
                ];
            }
        }

        return $params;
    }

    /**
    * Function hookActionOrderStatusUpdate - is used to send order when status will be reach to feedaty api service
    *
    * @param $params
    *
    */

    public function hookActionOrderStatusPostUpdate($params) {

        $feedatyWebservice = new FeedatyWebservice($this->feedaty_current_language);

        $feedatyWebservice->fdSendOrder($params);

    }

    public function hookActionValidateOrder($params)
    {
        $feedatyWebservice = new FeedatyWebservice($this->feedaty_current_language);

        $feedatyWebservice->fdLogOrder($params);
    }

    //getContent regards the backend configuration page of feedaty plugin
    public function getContent() {

        $feedatyWebservice = new FeedatyWebservice($this->feedaty_current_language);

        $feedatyPositions = new FeedatyPositions();

        $feedatyProtocols = new FeedatyProtocols();

        $this->smarty->cache = false;

        $this->smarty->force_compile = true;

        $html = '';

        /* Internal cache system will be used for feedaty, this function delete expired cache */

        $feedatyWebservice->_delete_feedaty_cache();

        if (Tools::getValue('export') == 'csv') {

            /* Export of csv with last 3 months orders */
            $html .= $this->fdExportCsv();

        }

        /* Send diagnosys to feedaty platform */

        if ( Tools::getValue('send') == 'diagnosys' ) {

            $diagnostic = $feedatyWebservice->sendPluginInfo("", $this->context->language->id, false);

            if( isset( $diagnostic->SetPluginKeyValueResult->ResultCode ) ) {

                if( $diagnostic->SetPluginKeyValueResult->ResultCode == 0 ) {

                    $html .= '<p class="alert alert-success">Diagnostica inviata correttamente</p>';

                }

                else {

                    $html .= '<p class="alert alert-warning"> ' . $diagnostic->SetPluginKeyValueResult->ResultDescription . '</p>';

                }

            }

            else {

                $html .= '<p class="alert alert-danger">Unmanaged error</p>';

            }

        }

        $feedaty['msg'] = '';

        /* Update settings */
        if (Tools::isSubmit('submitModule') && Tools::getValue('export') != 'csv' && Tools::getValue('send') != "diagnosys" )
        {

            $reviewCount = Tools::getValue('count_review', null);
            if ($reviewCount !== null && (!is_string($reviewCount) || !preg_match('/^(?:[1-9]|10)$/D', $reviewCount))) {
                return $this->displayError($this->l('Select a review count from 1 to 10.'));
            }
            $consent = Tools::getValue('feedaty_media_consent', null);
            if ($consent !== null && !in_array($consent, ['0', '1'], true)) {
                return $this->displayError($this->l('Invalid external media preference.'));
            }
            $code = Tools::getValue('code', '');
            $secret = Tools::getValue('secret', '');
            $replace = is_string($secret) && $secret !== '' && strpos($secret, '********') !== 0;
            if (!is_string($code) || !preg_match('/^[a-zA-Z0-9_-]{1,80}$/D', $code)
                || !is_string($secret) || ($replace && !preg_match('/^[!-~]{1,512}$/D', $secret))
                || (!$replace && ($code !== (string) Configuration::get('feedaty_code') || !Configuration::get('feedaty_secret')))) {
                return $this->displayError($this->l('Check the merchant code and enter a new secret when changing accounts.'));
            }
            if ($consent !== null && !Configuration::updateValue(self::MEDIA_CONSENT, (int) $consent)) {
                return $this->displayError($this->l('Could not save the external media preference.'));
            }
            Configuration::updateValue('feedaty_code', $code);
            if ($replace) {
                Configuration::updateValue('feedaty_secret', $secret);
            }

            /* Save Debug Mode enabled*/
            Configuration::updateValue('feedaty_debug_enabled', Tools::getValue('debug_enabled'));

            Configuration::updateValue('feedaty_snip_product_enabled', Tools::getValue('snip_product_enabled'));

            if ( Tools::getValue('feedaty_httpprotocol') != null &&  Tools::strlen(Tools::getValue('feedaty_httpprotocol')) > 0) {

                Configuration::updateValue('feedaty_httpprotocol', Tools::getValue('feedaty_httpprotocol'));
            }

            if ( Tools::getValue('feedaty_sslprotocol') != null &&  Tools::strlen(Tools::getValue('feedaty_sslprotocol')) > 0) {
                Configuration::updateValue('feedaty_sslprotocol', Tools::getValue('feedaty_sslprotocol'));
            }

            /* Save widget store */

            if (Tools::getValue('template_store'))

                Configuration::updateValue('feedaty_store_template', Tools::getValue('template_store'));

            if (Tools::getValue('store_position')) {

                Configuration::updateValue('feedaty_store_position', Tools::getValue('store_position'));

                Configuration::updateValue('feedaty_widget_store_enabled', Tools::getValue('widget_store_enabled'));

            }

            /* Save widget product */
            if (Tools::getValue('product_template'))

                Configuration::updateValue('feedaty_product_template', Tools::getValue('product_template'));

            if (Tools::getValue('product_position')) {

                Configuration::updateValue('feedaty_product_position', Tools::getValue('product_position'));

                Configuration::updateValue('feedaty_widget_product_enabled', Tools::getValue('widget_product_enabled'));

                Configuration::updateValue('feedaty_widget_prod_prev_en', Tools::getValue('widget_product_preview_enabled'));

            }

            /* Save widget carousel */
            if (Tools::getValue('template_carousel'))

                Configuration::updateValue('feedaty_carousel_template', Tools::getValue('template_carousel'));

            if (Tools::getValue('carousel_position')) {

                Configuration::updateValue('feedaty_carousel_position', Tools::getValue('carousel_position'));

                Configuration::updateValue('feedaty_widget_carousel_enabled', Tools::getValue('widget_carousel_enabled'));

            }

            /* Save widget carouselproduct */
            if (Tools::getValue('template_carouselproduct'))

                Configuration::updateValue('feedaty_carouselproduct_template', Tools::getValue('template_carouselproduct'));

            Configuration::updateValue('feedaty_widget_carouselproduct_enabled', Tools::getValue('widget_carouselproduct_enabled'));


            /* Save n. of review on product page */
            if ($reviewCount !== null) {

                Configuration::updateValue('feedaty_product_review_enabled', Tools::getValue('product_review_enabled'));

                Configuration::updateValue('feedaty_count_review', (int) $reviewCount);

            }

            /* Save status to reach for send order to us */
            if (Tools::getValue('status_request'))

                Configuration::updateValue('feedaty_status_request', Tools::getValue('status_request'));

            $feedatyWebservice->sendPluginInfo("", $this->context->language->id, false);

            $html .= '<div class="success conf confirm">'.$this->l('Configuration updated').'</div>';

        }

        /* Some var for smarty used on template */
        $feedaty['respect_media_consent'] = $this->mediaConsentEnabled();
        $feedaty['edition_warning'] = $this->description;
        $feedaty['edition_version'] = $this->version;
        $feedaty['email_default'] = Configuration::get('PS_SHOP_EMAIL');

        $feedaty['data']['code'] = (Tools::safeOutput(Configuration::get('feedaty_code')) != '') ? Configuration::get('feedaty_code') : '';

        $storedSecret = (string) Configuration::get('feedaty_secret');
        $feedaty['data']['secret'] = $storedSecret === '' ? '' : '********' . (strlen($storedSecret) > 4 ? substr($storedSecret, -4) : '');

        /* We pass vars to smarty */
        $this->smarty->assign(
            $feedaty
        );

        /* If account is not configured we show landing page */
        if (Tools::strlen(Configuration::get('feedaty_code')) == 0) {

            /* Call template landing.tpl */
            $html .= $this->fetchTemplate('views/templates/admin/landing.tpl');

        }

        /* ... otherwise standard page with all settings for widget */
        else {

            /* Vars used on template */
            $feedaty['data']['merchant'] = $this->fdGetTemplate('merchant');

            $feedaty['data']['product'] = $this->fdGetTemplate('product');

            $feedaty['data']['carousel'] = $this->fdGetTemplate('carousel');

            $feedaty['data']['carouselproduct'] = $this->fdGetTemplate('carouselproduct');

            $feedaty['data']['debug_enabled'] = Configuration::get('feedaty_debug_enabled');

            $feedaty['data']['product_template'] = Configuration::get('feedaty_product_template');

            $feedaty['data']['merchant_template'] = Configuration::get('feedaty_store_template');

            $feedaty['data']['carousel_template'] = Configuration::get('feedaty_carousel_template');

            $feedaty['data']['carouselproduct_template'] = Configuration::get('feedaty_carouselproduct_template');

            //widgets

            foreach ($feedatyPositions->feedatyPositionStore() as $v) {

                $feedaty['data']['merchant_position'][$v] = $this->l('Position '.$v);

                $feedaty['data']['carousel_position'][$v] = $this->l('Position '.$v);

            }

            foreach ($feedatyPositions->feedatyPositionProduct() as $v) {

                $feedaty['data']['product_position'][$v] = $this->l('Position '.$v);

            }

            $feedaty['data']['feedaty_httpprotocol_list'] = $feedatyProtocols->getFeedatyProtocols()['http'];

            $feedaty['data']['feedaty_sslprotocol_list'] = $feedatyProtocols->getFeedatyProtocols()['ssl'];

            $feedaty['data']['feedaty_httpprotocol'] = Configuration::get('feedaty_httpprotocol');

            $feedaty['data']['feedaty_sslprotocol'] = Configuration::get('feedaty_sslprotocol');

            $feedaty['data']['merchant_default_position'] = Configuration::get('feedaty_store_position');

            $feedaty['data']['product_default_position'] = Configuration::get('feedaty_product_position');

            $feedaty['data']['carousel_default_position'] = Configuration::get('feedaty_carousel_position');

            $feedaty['data']['widget_store_enabled'] = Configuration::get('feedaty_widget_store_enabled');

            $feedaty['data']['widget_product_enabled'] = Configuration::get('feedaty_widget_product_enabled');

            $feedaty['data']['widget_carousel_enabled'] = Configuration::get('feedaty_widget_carousel_enabled');

            $feedaty['data']['widget_carouselproduct_enabled'] = Configuration::get('feedaty_widget_carouselproduct_enabled');

            $feedaty['data']['widget_product_preview_enabled'] = Configuration::get('feedaty_widget_prod_prev_en');

            $feedaty['data']['snip_product_enabled'] = Configuration::get('feedaty_snip_product_enabled');

            //orders status
            $feedaty['data']['status_list'] = OrderState::getOrderStates($this->context->language->id);

            $feedaty['data']['status'] = Configuration::get('feedaty_status_request');

            // se controllo per negazione vede l'indice 0 come false
            if (
                $feedaty['data']['feedaty_httpprotocol'] == '' ||
                $feedaty['data']['feedaty_httpprotocol'] == null
            ) {

                $feedaty['data']['feedaty_httpprotocol'] = '';

            }
            if (
                $feedaty['data']['feedaty_sslprotocol'] == '' ||
                $feedaty['data']['feedaty_sslprotocol'] == null
            ) {

                $feedaty['data']['feedaty_sslprotocol'] = '';

            }
            if ( !$feedaty['data']['status'] ) {

                $feedaty['data']['status'] = '';

            }

            $feedaty['data']['product_review_enabled'] = Configuration::get('feedaty_product_review_enabled');

            $feedaty['data']['count_review'] = $this->reviewCount();

                $feedaty['data']['old_version'] = 0;

            $this->smarty->assign(
                $feedaty
            );

            /* Call template backoffice.tpl */
            $html .= $this->fetchTemplate('views/templates/admin/backoffice.tpl');

        }

        return $html;

    }

    //fdGetTemplate is used to get data of a kind of widget only
    private function fdGetTemplate($what){

        $return = null;

        $feedatyWebservice = new FeedatyWebservice($this->feedaty_current_language);

        $data = $feedatyWebservice->fdGetData();

        if($data) {

            foreach ($data as $k => $v) {

                if ($k == $what) {

                    $return = $v;

                }

            }

            $return = $return['variants'];

        }

        return $return;

    }

    public function fetchTemplate($name) {

        return $this->display(__FILE__, $name);

    }

    /*
    * Function fdExportCsv - the csv export function
    *
    *
    */
    public function fdExportCsv()
    {

        global $cookie;

        $idEmployee = (int)$cookie->id_employee_logged;

        $timeGenerated = time();

        $shop_id = $this->context->shop->id;

        $cryptToken = md5($idEmployee . _COOKIE_KEY_ . $timeGenerated);

        $feedatyCsvController = new FeedatyCsvController();

        $feedatyCsvController->exportCsv($idEmployee, $timeGenerated, $cryptToken );

    }

    /** Keep legacy configuration values safe for array_slice on PHP 8. */
    private function reviewCount(): int
    {
        $count = (string) Configuration::get('feedaty_count_review');

        return preg_match('/^(?:[1-9]|10)$/D', $count) ? (int) $count : 10;
    }

    /** Default to enabled on upgrades and fresh installations. */
    private function mediaConsentEnabled(): bool
    {
        return !in_array(Configuration::get(self::MEDIA_CONSENT), ['0', 0], true);
    }

    /** Resolve the active shop integration without loading the banner module. */
    private function requiresMediaConsent(): bool
    {
        return $this->mediaConsentEnabled() && Module::isEnabled('artcokiechoicespro');
    }

    /** Keep visitor-specific consent decisions out of shared page caches. */
    private function renderWidgets(array $widgets, string $position, string $template): string
    {
        if (!array_filter($widgets)) {
            return '';
        }
        if ($this->requiresMediaConsent()) {
            $merchant = Configuration::get('feedaty_code');
            if (!is_string($merchant) || !preg_match('/^[a-zA-Z0-9_-]{1,80}$/D', $merchant)) {
                return '';
            }
            require_once __DIR__ . '/lib/FeedatyConsentWidget.php';
            $pending = [];
            foreach ($widgets as $markup) {
                if (is_string($markup)) {
                    $attributes = FeedatyConsentWidget::attributes($markup);
                    if ($attributes) {
                        $pending[] = $attributes;
                    }
                }
            }
            if (!$pending) {
                return '';
            }
            $this->smarty->assign([
                'feedaty_pending' => $pending,
                'feedaty_merchant' => $merchant,
            ]);

            return $this->fetchTemplate('views/templates/hook/feedaty-consent.tpl');
        }

        $this->smarty->assign([
            'feedaty_widget_data' => $widgets['carouselproduct'] ?? $widgets,
            'feedaty_widget_pos' => $position,
            'product_widget_js_path' => _MODULE_DIR_ . 'feedaty/views/js/feedaty-widget-product.js',
        ]);

        return $this->fetchTemplate($template);
    }

    /**
    * feedatySelectVersion() - select hooks for current prestashop version
    *
    *
    */
    private function feedatyInstallerVersion() {


        if (version_compare(_PS_VERSION_, '8.0.0', '>=')) {

            $success = $this->feedatyVersionPrestashop8();

            return $success;

        }

        else {

            $success = false;

            return $success;

        }

    }

    /**
    * Function feedatyVersionPrestashop8() - Install on Prestashop 8.0.0 and grater
    *
    *
    */
    private function feedatyVersionPrestashop8() {


        if ( !parent::install()
            || !$this->registerHook('displayProductButtons')
            || !$this->registerHook('displayProductPriceBlock')
            || !$this->registerHook('displayProductListReviews')
            || !$this->registerHook('displayAfterProductThumbs')
            || !$this->registerHook('displayProductAdditionalInfo')
            || !$this->registerHook('displayFooterProduct')
            || !$this->registerHook('displayLeftColumnProduct')
            || !$this->registerHook('displayRightColumnProduct')
            || !$this->registerHook('displayHeader')
            || !$this->registerHook('displayTop')
            || !$this->registerHook('displayLeftColumn')
            || !$this->registerHook('displayRightColumn')
            || !$this->registerHook('displayFooter')
            || !$this->registerHook('displayHome')
            || !$this->registerHook('actionOrderStatusPostUpdate')
            || !$this->registerHook('actionValidateOrder')
            || !$this->registerHook('displayBackOfficeHeader')
            || !$this->registerHook('FilterProductContent')
        ) return false;

        return true;
    }

}
