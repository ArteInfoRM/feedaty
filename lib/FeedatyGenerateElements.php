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
*  @version  Release: 8.3.2 $
*/

if (!defined('_PS_VERSION_'))
    exit;

class FeedatyGenerateElements extends Feedaty {


    /**
    *
    * @var $feedaty_current_language
    */
    protected $feedaty_current_language;

    protected $smarty;

    /**
    * Function __construct
    *
    * @param $feedaty_language
    */
    public function __construct($feedaty_lang) {

        $feedaty_current_language = $feedaty_lang;
    }


    /**
    * Function fdGenerateStoreWidget()
    *
    * @param $position
    *
    */
    public function fdGenerateStoreWidget()
    {

        /* If plugin is enabled */
        $plugin_enabled = (int) Configuration::get('feedaty_widget_store_enabled');

        $selected_template = Configuration::get('feedaty_store_template');

        if(!$selected_template){
            $selected_template = 'v150x100_1';
        }

        if ($plugin_enabled != 0) {

            $html = '<!-- Store Widget - No data -->';

            $feedatyWebservice = new FeedatyWebservice($this->feedaty_current_language);

            /* Expire old stuff */
            $feedatyWebservice->fdRemoveExpiredCache();

            /* Get widget data */
            $data = $feedatyWebservice->fdGetData();

            if( $data && $data['merchant']['variants'] ) {

                $widget_snippet = $data['merchant']['variants'][$selected_template]['html'] ?? '';
                if (!is_string($widget_snippet) || $widget_snippet === '') {
                    return '';
                }

                $widget_snippet = str_replace( 'REV_LANG', "all", $widget_snippet );

                $widget_snippet = str_replace( 'GUI_LANG', "all", $widget_snippet );

                // Replace scripts tags

                $pattern = '/<script\b[^>]*>(.*?)<\/script>/is';

                $replacement = '';

                $widget_snippet = preg_replace($pattern, $replacement, $widget_snippet);

                $html = $widget_snippet;

            }

            return $html;

        }

    }


    /**
    * Function fdGenerateProductWidget()
    *
    * @param $position
    *
    */
    public function fdGenerateProductWidget($pid) {
        $pid = filter_var($pid, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        if ($pid === false) {
            return '';
        }


        /* If plugin is enabled */
        $plugin_enabled = (int) Configuration::get('feedaty_widget_product_enabled');

        $selected_template = Configuration::get('feedaty_product_template');

        if(!$selected_template){
            $selected_template = 'vStriscia_slim_blk';
        }

        if ( $plugin_enabled != 0 ) {

            $html = "<!-- Product Widget - No data -->";

            $feedatyWebservice = new FeedatyWebservice($this->feedaty_current_language);

            /* Expire old stuff */
            $feedatyWebservice->fdRemoveExpiredCache();

            /* Get widget data */
            $data = $feedatyWebservice->fdGetData();

            if( $data && $data['product']['variants'] ) {

                $widget_snippet = $data['product']['variants'][ $selected_template ]['html'] ?? '';
                if (!is_string($widget_snippet) || $widget_snippet === '') {
                    return '';
                }

                $widget_snippet = str_replace( 'INSERT_SKU', $pid, $widget_snippet );

                $widget_snippet = str_replace( 'INSERT_SKU', $pid, $widget_snippet );

                $widget_snippet = str_replace( 'REV_LANG', "all", $widget_snippet );

                $widget_snippet = str_replace( 'GUI_LANG', "all", $widget_snippet );

                // if multiple widget on same page
                if(
                    Configuration::get('feedaty_product_position') == 'displayProductPriceBlock' ||
                    Configuration::get('feedaty_product_position') == 'displayAfterProductThumbs' ||
                    Configuration::get('feedaty_widget_prod_prev_en') == 1
                ) {

                    $divID = "widget_div_" . $pid;

                    $widget_snippet = preg_replace( '/id="zoorate_widget_(.*)"/', 'id="'.$divID.'"', $widget_snippet );
                }

                // Replace scripts tags

                $pattern = '/<script\b[^>]*>(.*?)<\/script>/is';

                $replacement = '';

                $widget_snippet = preg_replace($pattern, $replacement, $widget_snippet);

                $html = $widget_snippet;

            }

            return $html;

        }

    }


    /**
    * Function fdGenerateStoreWidget()
    *
    * @param $position
    *
    */
    public function fdGenerateCarouselWidget() {

        /* If plugin is enabled */
        $plugin_enabled = (int) Configuration::get('feedaty_widget_carousel_enabled');

        $selected_template = Configuration::get('feedaty_carousel_template');

        if(!$selected_template){
            $selected_template = 'vcarosello_1';
        }

        if ( $plugin_enabled != 0 ) {

            $html = "<!-- Carousel Widget - No Data -->";

            $feedatyWebservice = new FeedatyWebservice($this->feedaty_current_language);

            /* Expire old stuff */
            $feedatyWebservice->fdRemoveExpiredCache();

            /* Get widget data */
            $data = $feedatyWebservice->fdGetData();

            if( $data && $data['carousel']['variants'] ) {

                $widget_snippet = $data['carousel']['variants'][ $selected_template ]['html'] ?? '';
                if (!is_string($widget_snippet) || $widget_snippet === '') {
                    return '';
                }

                $widget_snippet = str_replace( 'REV_LANG', "all", $widget_snippet );

                $widget_snippet = str_replace( 'GUI_LANG', "all", $widget_snippet );

                // Replace scripts tags

                $pattern = '/<script\b[^>]*>(.*?)<\/script>/is';

                $replacement = '';

                $widget_snippet = preg_replace($pattern, $replacement, $widget_snippet);

                $html = $widget_snippet;

            }

            return $html;

        }

    }


    /**
    * Function fdGenerateProductWidget()
    *
    * @param $position
    *
    */
    public function fdGenerateCarouselProductWidget($pid) {
        $pid = filter_var($pid, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        if ($pid === false) {
            return '';
        }


        /* If plugin is enabled */
        $plugin_enabled = (int) Configuration::get('feedaty_widget_carouselproduct_enabled');

        $selected_template = Configuration::get('feedaty_carouselproduct_template');

        if(!$selected_template){
            $selected_template = 'vrecensioni_carosello_1';
        }


        if ( $plugin_enabled != 0 ) {

            $html = "<!-- Carousel Product Widget - No data -->";

            $feedatyWebservice = new FeedatyWebservice($this->feedaty_current_language);

            /* Expire old stuff */
            $feedatyWebservice->fdRemoveExpiredCache();

            /* Get widget data */
            $data = $feedatyWebservice->fdGetData();

            if( $data && $data['carouselproduct']['variants'] ) {

                $widget_snippet = $data['carouselproduct']['variants'][ $selected_template ]['html'] ?? '';
                if (!is_string($widget_snippet) || $widget_snippet === '') {
                    return '';
                }

                $widget_snippet = str_replace( 'INSERT_SKU', $pid, $widget_snippet );

                $widget_snippet = str_replace( 'REV_LANG', "all", $widget_snippet );

                $widget_snippet = str_replace( 'GUI_LANG', "all", $widget_snippet );

                // if multiple widget on same page
                if(
                    Configuration::get('feedaty_carouselproduct_position') == 'displayProductPriceBlock' ||
                    Configuration::get('feedaty_carouselproduct_position') == 'displayAfterProductThumbs'
                ) {

                    $divID = "widget_div_" . $pid;

                    $widget_snippet = preg_replace( '/id="zoorate_widget_(.*)"/', 'id="'.$divID.'"', $widget_snippet );
                }

                // Replace scripts tags

                $pattern = '/<script\b[^>]*>(.*?)<\/script>/is';

                $replacement = '';

                $widget_snippet = preg_replace($pattern, $replacement, $widget_snippet);


                $html = $widget_snippet;

            }

            return $html;

        }

    }

}
