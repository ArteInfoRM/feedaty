
<!-- Block Feedaty store widget -->

{if !empty( $feedaty_widget_data['merchant'] )}
    <div id="feedatyBlock_{$feedaty_widget_pos|escape:'html':'UTF-8'}" class="block col-lg-12 col-xs-12">
        {* FeedatyGenerateElements strips script blocks from trusted Feedaty HTML and validates product IDs. *}
        {$feedaty_widget_data['merchant'] nofilter}
    </div>
{/if}

{if !empty( $feedaty_widget_data['carousel'] )}
    <div id="feedatyBlock_{$feedaty_widget_pos|escape:'html':'UTF-8'}" class="block col-lg-12 col-xs-12">
        {* FeedatyGenerateElements strips script blocks from trusted Feedaty HTML and validates product IDs. *}
        {$feedaty_widget_data['carousel'] nofilter}
    </div>
{/if}
<style>
.fdt_carousel__controls label{
    text-align:unset;
}
</style>
<!-- END Block Feedaty store widget -->
