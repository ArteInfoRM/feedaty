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

    <div class="img-responsive fd_logo">
        <img src="{$shop_url|escape:'html':'UTF-8'}modules/feedaty/img/feedaty_logo.svg" alt="feedaty_logo"/>
    </div>

    {if count($data_review.Feedbacks) neq 0}
        {foreach $data_review.Feedbacks as $review}
            <div class="review">
                <div class="stars">
                <img src="{$shop_url|escape:'html':'UTF-8'}modules/feedaty/img/goldstars/{$review.ProductRating|escape:'html':'UTF-8'}.svg" alt="{$review.ProductRating|escape:'html':'UTF-8'}"/>
                </div>
                <div class="review_txt">{$review.ProductReview|escape:'htmlall':'UTF-8' }</div>
            </div>
        {/foreach}
        <div class="feedaty_link"><a href="{$feedaty_link|escape:'html':'UTF-8'}">{$feedaty_link_label|escape:'html':'UTF-8'}</a></div>
    {else}
        <p>{l s='There are no reviews' mod='feedaty'}</p>
    {/if}

</div>
</div>
<style>
.tab-content .review {
    margin: 15px 0 15px 0;
}
.tab-content .review .stars img{
  width:140px;
  height:27px;
}
.tab-content .review .review_txt {
    padding-left:5px;
}
.tab-content .review .review_txt:last:child {
    margin-bottom:15px;
}
.tab-content .review .feedaty_link {
    margin: 15px 0 0 5px;
}
</style>
