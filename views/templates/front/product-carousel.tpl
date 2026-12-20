{*
* 2007-2013 PrestaShop
*
*
*  @author Feedaty <info@feedaty.com>
*  @copyright  2012-2024 Feedaty
*  @version  Release: 8.3.12 $
*}
<div class="tabs">

<div id="navs" class="tab-content">


    {if !empty($feedaty_widget_data)}
    <div id="FdWidget_{$feedaty_widget_pos|escape:'html':'UTF-8'}" >
        {* FeedatyGenerateElements strips script blocks from trusted Feedaty HTML and validates product IDs. *}
        {$feedaty_widget_data nofilter}
    </div>
    {/if}

</div>
</div>
