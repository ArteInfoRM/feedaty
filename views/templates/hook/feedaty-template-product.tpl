{*
* 2007-2013 PrestaShop
*
*
*  @author Feedaty <info@feedaty.com>
*  @copyright  2012-2024 Feedaty
*  @version  Release: 8.3.12 $
*}
<!-- Block FeedatyProductWidget -->

<div id="feedatyBlock_{$feedaty_widget_pos|escape:'html':'UTF-8'}" class="block col-lg-12">

{if !empty( $feedaty_widget_data['product'] )}
    <div id="FdWidget_{$feedaty_widget_pos|escape:'html':'UTF-8'}" class="col-lg-12 col-xs-12">
        {* FeedatyGenerateElements strips script blocks from trusted Feedaty HTML and validates product IDs. *}
        {$feedaty_widget_data['product'] nofilter}
    </div>
{/if}

</div>
<script src="{$product_widget_js_path|escape:'html':'UTF-8'}"></script>

<!-- END Block FeedatyProductWidget -->
