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
*  @version  Release: 2.3.7 $
*/

if (!defined('_PS_VERSION_'))
    exit;

class FeedatyCsvController extends Feedaty {


    public function __construct()
    {
        $this->context = Context::getContext();
    }

    public function exportCsv($idEmployee, $timeGenerated, $requestToken) {

        /* We made internal security checks */

        $max_time = 60*10;

        $shop_id = (int)$this->context->shop->id;

        $idEmployee = (int)$idEmployee;

        $timeGenerated = (int)$timeGenerated;

        $cryptToken = md5($idEmployee . _COOKIE_KEY_ . $timeGenerated);


        if ($requestToken == $cryptToken AND ((time()-$timeGenerated) < $max_time) ) {
            /* Retrive all orders up to 3 months */


            // Sql queries for Orders if multishop
            if (Shop::isFeatureActive()) {

                if (Shop::getContext() == Shop::CONTEXT_SHOP) {
                    $sql = 'SELECT *
                    FROM '._DB_PREFIX_.'orders
                    WHERE date_upd > "'.date('c', strtotime('-3 months')).'"'. "AND id_shop='".$shop_id ."'";

                } elseif (Shop::getContext() == Shop::CONTEXT_GROUP) {
                    $shop_group = new ShopGroup((int)Shop::getContextShopGroupID());
                    $sql = 'SELECT *
                    FROM '._DB_PREFIX_.'orders
                    WHERE date_upd > "'.date('c', strtotime('-3 months')).'"'. "AND id_shop_group='".$shop_group->id ."'";

                } else /* All Shops */{
                    $sql = 'SELECT *
                    FROM '._DB_PREFIX_.'orders
                    WHERE date_upd > "'.date('c', strtotime('-3 months')).'"';
                }
            }
            else {
                $sql = 'SELECT *
                    FROM '._DB_PREFIX_.'orders
                    WHERE date_upd > "'.date('Y-m-d H:i:s', strtotime('-3 months')).'"';
            }


            $order_details  = Db::getInstance(_PS_USE_SQL_SLAVE_)->ExecuteS($sql);

            $fp = fopen('php://temp', 'w+b');
            if ($fp === false) {
                return;
            }

            if (is_array($order_details) && count($order_details) > 0)
                foreach ($order_details as $ar_order)
                {
                    $order = new Order($ar_order['id_order']);

                    $feedaty_status = Configuration::get('feedaty_status_request');

                    if ( $order->getCurrentState() == $feedaty_status )
                    {
                        /* For each order we get id, date, customer email, prestashop version and some product infos */


                        $products = $order->getProducts();

                        $tmp_order['OrderId'] = $ar_order['id_order'];
                        $tmp_order['OrderDate'] = $ar_order['date_add'];
                        $customer = new Customer((int)$order->id_customer);
                        $tmp_order['CustomerEmail'] = $customer->email;
                        $tmp_order['CustomerId'] = $customer->email;
                        $tmp_order['Platform'] = 'PrestaShop '._PS_VERSION_.' CSV';

                        if (is_array($products)) {

                            foreach ($products as $product)
                            {

                                // Check if the product is a combination
                                if ($product['product_attribute_id'] > 0) {

                                    $parent_product = new Product($product['product_id'], false, null, $product['id_shop']);
                                    // Use parent product details
                                    $product_id = $parent_product->id;
                                    $id_image = Product::getCover($product_id);
                                    $product_name = $parent_product->getProductName($parent_product->id);
                                    $product_ean = $parent_product->ean13;
                                    $product_url = $parent_product->getLink();

                                } else {
                                    // Use the current product details
                                    $product_id = $product['product_id'];
                                    $id_image = Product::getCover($product_id);
                                    $product_name = $product['product_name'];
                                    $product_ean = $product['ean13'];
                                    $link = new Link();
                                    $product_url = $link->getProductLink((int)$product_id);
                                }

                                if (is_array($id_image) && count($id_image) > 0) {
                                    $image = new Image($id_image['id_image']);
                                    $tmp['ImageUrl'] = _PS_BASE_URL_._THEME_PROD_DIR_.$image->getExistingImgPath().'.jpg';
                                } else {
                                    $tmp['ImageUrl'] = "";
                                }

                                unset($tmp);

                                $tmp = $tmp_order;

                                $tmp['Id'] = $product_id;

                                $tmp['Name'] = $product_name;

                                $tmp['EAN'] = $product_ean;

                                $tmp['Brand'] = '';

                                $tmp['Url'] = $product_url;

                                $final_products[] = $tmp;

                            }

                        }
                    }
                }

            /* CSV Header */
            $csvheader = ["Order ID","UserID","E-mail","Date","Product ID","Ean","Extra","Product Url","Product Image","Platform"];


            fputcsv($fp, $csvheader);

            if (isset($final_products) && is_array($final_products))

                foreach ($final_products as $p)
                {
                    /* Every row it's a product on order */
                    $row = [
                        $p['OrderId'],
                        $p['CustomerId'],
                        $p['CustomerEmail'],
                        $p['OrderDate'],
                        $p['Id'],
                        $p['EAN'],
                        str_replace('"', '""', $p['Name']),
                        str_replace('"', '""', $p['Url']),
                        str_replace('"', '""', $p['ImageUrl']),
                        "PrestaShop"
                    ];

                    fputcsv($fp, $row);

                }

            rewind($fp);
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="FeedatyOrderExport_' . date('Ymd_His') . '.csv"');
            header('Cache-Control: private, no-store');
            if (ob_get_length()) {
                ob_clean();
            }
            fpassthru($fp);
            fclose($fp);
            exit;
        }
    }
}
