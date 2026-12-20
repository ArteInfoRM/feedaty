{*
 * Copyright 2026 Tecnoacquisti.com
 * @license https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0
 *}
{foreach from=$feedaty_pending item=attributes}
  <template data-feedaty-pending="{$feedaty_merchant|escape:'html':'UTF-8'}">
    <div class="feedaty_widget"{foreach from=$attributes key=name item=value} {$name|escape:'html':'UTF-8'}="{$value|escape:'html':'UTF-8'}"{/foreach}></div>
  </template>
{/foreach}
