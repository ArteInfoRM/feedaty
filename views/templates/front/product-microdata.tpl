{*
* 2007-2013 PrestaShop
*
*
*  @author Feedaty <info@feedaty.com>
*  @copyright  2012-2024 Feedaty
*  @version  Release: 8.3.12 $
*}
<!-- Zoorate Microdata Template -->

<div style="margin-top:10px;" itemprop="aggregateRating"
     itemscope itemtype="https://schema.org/AggregateRating">
     {l s='Rated' mod='feedaty'} <span itemprop="ratingValue">{$data->Product->AvgRating|escape:'html':'UTF-8'}</span>/5
     {l s='Based on' mod='feedaty'}<span itemprop="reviewCount"> {$data->Product->RatingsCount|escape:'html':'UTF-8'} </span>{l s='customer reviews' mod='feedaty'}
</div>

<!-- /Zoorate Microdata Template -->
