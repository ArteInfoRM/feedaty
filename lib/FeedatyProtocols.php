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

class FeedatyProtocols extends Feedaty {

    /**
    * @var $fd_position_store
    */
    protected $fd_protocols;


    public function __construct() {

    }

    /**
    * Function feedatyPositionStore() - Return array of positions for store page
    *
    * @return array fd_protocols
    */
    public function getFeedatyProtocols() {

        $this->fd_protocols["ssl"] = [
            'TLS 1.2 - Default',
            'TLS 1.1',
            'TLS 1.2',
            'TLS 1.3'
        ];

        $this->fd_protocols["http"] = [
            'HTTP 1.1',
            'HTTP 2'
        ];

        return $this->fd_protocols;

    }

    public function getHttpProtocol($config) {

        switch($config) {

            case 0 :
                $protocol = CURL_HTTP_VERSION_1_1;
                break;

            case 1 :
                $protocol = CURL_HTTP_VERSION_2_0;
                break;

            default:
                $protocol = CURL_HTTP_VERSION_1_1;
                break;

        }

        return $protocol;

    }

    public function getTlsProtocol($config) {

        switch($config) {

            case 0 :
                $protocol = 6;
                break;

            case 1 :
                $protocol = 5;
                break;

            case 2 :
                $protocol = 6;
                break;

            case 3 :
                $protocol = 7;
                break;

            default:
                $protocol = 6;

        }

        return $protocol;

    }

}
