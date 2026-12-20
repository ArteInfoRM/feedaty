{*
* 2007-2013 PrestaShop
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
*  @copyright  2012-2024 Feedaty
*  @version  Release: 8.3.12 $
*}
<div class="alert alert-warning" role="alert">
    <strong>Feedaty {$edition_version|escape:'html':'UTF-8'}</strong>
    {$edition_warning|escape:'html':'UTF-8'}
</div>

<div class="ps panel">
    <div class="panel-heading">
        <p><i class="icon-AdminParentPreferences"></i> Feedaty Plugin<p>
    </div>

    {if $widget_refresh_result == 'success'}
        <div class="alert alert-success" role="status">{l s='Widget list updated.' mod='feedaty'}</div>
    {elseif $widget_refresh_result == 'failed'}
        <div class="alert alert-warning" role="alert">{l s='Widget list update failed or is already running. Existing data was preserved.' mod='feedaty'}</div>
    {/if}
    {if $widget_refresh_token}
        <form id="feedaty-refresh-widgets" method="post">
            <input type="hidden" name="feedaty_refresh_widgets" value="1">
            <input type="hidden" name="feedaty_refresh_token" value="{$widget_refresh_token|escape:'html':'UTF-8'}">
        </form>
    {/if}

    <form action="{$smarty.server.REQUEST_URI|escape:'html':'UTF-8'}" method="post">

        <div class="ps_top col-xs-12 col-sm-12 col-md-12 col-lg-12">

            <!-- merchant code and merchant secret-->
            <div class="lf_clm col-lg-4">

                <label for="feedaty-media-consent">{l s='Respect external media consent' mod='feedaty'}</label>
                <select id="feedaty-media-consent" name="feedaty_media_consent" required>
                    <option value="1"{if $respect_media_consent} selected{/if}>{l s='Yes' mod='feedaty'}</option>
                    <option value="0"{if !$respect_media_consent} selected{/if}>{l s='No' mod='feedaty'}</option>
                </select>
                <p class="help-block">{l s='When Art Cookie Choices Pro is active, external widgets wait for external media consent. If the permission is unavailable, widgets stay blocked. Without an active banner module, standard loading applies.' mod='feedaty'}</p>

                <h1>{l s='Merchant Code:' mod='feedaty'}</h1>
                <input required id="Text1" type="text" name="code" maxlength="80" pattern="[A-Za-z0-9_\-]+" value="{$data.code|escape:'htmlall':'UTF-8'}" />
                <div class="clearfix"></div>

                <h1>{l s='Merchant Secret:' mod='feedaty'}</h1>
                <input class="col-md-6" id="Text2" type="text" name="secret" maxlength="512" pattern="[!-~]+" autocomplete="off" value="{$data.secret|escape:'htmlall':'UTF-8'}" />
                <div class="clearfix"></div>
                <p>{l s='Code info' mod='feedaty'}</p>
                <br>

                <div style="margin-top:21px">
                    <h1>{l s='Status to collect order:' mod='feedaty'}</h1>
                    <select id="status_request" name="status_request" required>
                        <option selected value="">{l s='Select an option' mod='feedaty'}</option>
                        {foreach from=$data.status_list item=status}
                            <option value="{$status.id_order_state|escape:'htmlall':'UTF-8'}"{if $status.id_order_state eq $data.status} selected="selected"{/if}>{$status.name|escape:'htmlall':'UTF-8'}</option>
                        {/foreach}
                    </select>
                </div>
                <br/>
                <div>
                    <h1>{l s='Debug Mode:' mod='feedaty'}</h1>
                    <input id="debug_enabled" type="checkbox" name="debug_enabled" value="1"{if $data.debug_enabled eq 1} checked="checked"{/if} />
                </div>
                <div class="clearfix"></div>
                <br>

            </div>

            <div class="center_clm col-lg-4">
              <p>
                    {l s='Alert! - Check your cURL configuration and version before change default values for protocols' mod='feedaty'}
                </p
                <br/>
                <br/>
                <h1>{l s='HTTP Version'  mod='feedaty'}</h1>
                <p class="desc">
                    {l s='HTTP Protocol version used to connect with feedaty servers to get widgets and microdata' mod='feedaty'}
                </p>
                <select id="feedaty_httpprotocol" name="feedaty_httpprotocol" required>
                    <option selected value="">{l s='Select an option' mod='feedaty'}</option>
                    {foreach from=$data.feedaty_httpprotocol_list key=k item=v}
                        <option value="{$k|escape:'htmlall':'UTF-8'}"{if $k eq $data.feedaty_httpprotocol} selected="selected"{/if}>{$v|escape:'htmlall':'UTF-8'}</option>
                    {/foreach}
                </select>
                <br/>
                <h1>{l s='TLS Version:' mod='feedaty'}</h1>
                <p class="desc">
                    {l s='TLS Protocol version used to connect with feedaty servers to get widgets and microdata' mod='feedaty'}
                </p>
                <select id="feedaty_sslprotocol" name="feedaty_sslprotocol" required>
                    <option selected value="">{l s='Select an option' mod='feedaty'}</option>
                    {foreach from=$data.feedaty_sslprotocol_list key=k item=v}
                        <option value="{$k|escape:'htmlall':'UTF-8'}"{if $k eq $data.feedaty_sslprotocol} selected="selected"{/if}>{$v|escape:'htmlall':'UTF-8'}</option>
                    {/foreach}
                </select>

            </div>

            <!-- infos and links -->
            <div class="rg_clm col-lg-4">
                <div class="col-md-6 col-lg-6" >
                    <h1>{l s='Feedaty Support:' mod='feedaty'}</h1>
                    <h4>{l s='Plugin version:' mod='feedaty'} {$edition_version|escape:'html':'UTF-8'}</h4>
                    <div>Scrivi a: <a href="mailto:support{* email *}@feedaty.com">support{* email *}@feedaty.com</a></div>
                    <div>{l s='Visit:' mod='feedaty'} <a href="http://guida.zoorate.com">http://guida.zoorate.com</a></div>
                </div>
                <div class="rg col-md-6 col-lg-6"><img class="img-responsive" alt="" src="../modules/feedaty/img/feedaty_logo.svg" /></div>

                <div class="clearfix"></div>

                <br>

                {if $widget_refresh_token}
                    <button class="btn btn-info" type="submit" form="feedaty-refresh-widgets">
                        {l s='Refresh widget list' mod='feedaty'}
                    </button>
                {/if}
                </div>

            </div>

            <div class="clearfix"></div>

        </div>

        <div class="clearfix"></div>

        <!-- save div -->
        <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12 save_settings">

            <div class="lf col-xs-12 col-sm-12 col-md-8">{l s='WARNING: every time you made changes remember to save settings.' mod='feedaty'}</div>
            <div class="rg col-xs-12 col-sm-12 col-md-2 col-md-offset-1">
                <input class="col-xs-12 col-sm-12 btn btn-success" id="button" type="submit" value="{l s='Save Settings' mod='feedaty'}" name="submitModule" />
            </div>

            <div class="clearfix"></div>

        </div>

        <div class="ps_three_clm col-sm-12 col-md-4">

            <div class="box col-md-12 fd_labels">

                <h1>{l s='Merchant Widget List' mod='feedaty'}<strong><br /></h1>

                <div class="widget">

                    <ul class='accordion'>

                        {foreach from=$data.merchant key=k item=template}

                            <li><input id="radio-{$k|escape:'htmlall':'UTF-8'}" type="radio" name="template_store" value="{$k|escape:'htmlall':'UTF-8'}"{if $data.merchant_template eq $k} checked="checked"{/if} />

                            <span class="desc">
                                <h4>{$template['name_shown_it-IT']|upper|escape:'htmlall':'UTF-8'}</h4>
                                {l s='size:' mod='feedaty'}<strong>: {$template['size_shown_it-IT']|escape:'htmlall':'UTF-8'}<br />  </strong>
                            </span>

                                <label for='cp-{$k|escape:'htmlall':'UTF-8'}'>[ {l s='example' mod='feedaty'} {$template['name_shown_it-IT']|lower|escape:'htmlall':'UTF-8'} ]</label>
                                <input type='radio' name='a' id='cp-{$k|escape:'htmlall':'UTF-8'}'>
                                <div class='content'>
                                    <a href="{$template.thumb|escape:'htmlall':'UTF-8'}" target="__blank">
                                        <img class="img-responsive" alt="" src="{$template.thumb|escape:'htmlall':'UTF-8'}" />
                                    </a>
                                </div>
                                <div class="clearfix"></div>
                            </li>
                        {/foreach}
                    </ul>
                </div>

                <div class=" label">{l s='Widget Position:' mod='feedaty'}</div>
                <select id="store_position" name="store_position">
                    {foreach from=$data.merchant_position key=k item=position}
                        <option value="{$k|escape:'htmlall':'UTF-8'}"{if $k eq $data.merchant_default_position} selected="selected"{/if}>{$position|escape:'htmlall':'UTF-8'}</option>
                    {/foreach}
                </select>
                <div class="label">{l s='Show widget:' mod='feedaty'} <input id="widget_store_enabled" type="checkbox" name="widget_store_enabled" value="1"{if $data.widget_store_enabled eq 1} checked="checked"{/if} /></div>

            </div>

        </div>

        <div class="ps_three_clm col-sm-12 col-md-4">
            <div class="box fd_labels">
                <h1>{l s='Products Widget List' mod='feedaty'}</h1>

                <div class="widget">

                    <ul class='accordion'>
                        {foreach from=$data.product key=k item=template}

                            <li><input id="radio-{$k|escape:'htmlall':'UTF-8'}" type="radio" name="product_template" value="{$k|escape:'htmlall':'UTF-8'}"{if $data.product_template eq $k} checked="checked"{/if} />

                            <span class="desc">
                            <h4>{$template['name_shown_it-IT']|upper|escape:'htmlall':'UTF-8'}</h4>
                                {l s='size:' mod='feedaty'}<strong>: {$template['size_shown_it-IT']|escape:'htmlall':'UTF-8'}<br />  </strong></span>

                                <label for='cp-{$k|escape:'htmlall':'UTF-8'}'>[ {l s='example' mod='feedaty'} {$template['name_shown_it-IT']|lower|escape:'htmlall':'UTF-8'} ]</label>
                                <input type='radio' name='a' id='cp-{$k|escape:'htmlall':'UTF-8'}'>
                                <div class='content'>
                                    <a href="{$template.thumb|escape:'htmlall':'UTF-8'}" target="__blank">
                                        <img class="img-responsive" alt="" src="{$template.thumb|escape:'htmlall':'UTF-8'}" />
                                    </a>
                                </div>
                                <div class="clearfix"></div>
                            </li>
                        {/foreach}

                    </ul>


                </div>

                <div class="label">{l s='Widget Position:' mod='feedaty'}</div>
                <select id="product_position" name="product_position">
                    {foreach from=$data.product_position key=k item=position}
                        <option value="{$k|escape:'htmlall':'UTF-8'}"{if $k eq $data.product_default_position} selected="selected"{/if}>{$position|escape:'htmlall':'UTF-8'}</option>
                    {/foreach}
                </select>
                <div class="label">{l s='Show widget:' mod='feedaty'} <input id="widget_product_enabled" type="checkbox" name="widget_product_enabled" value="1"{if $data.widget_product_enabled eq 1} checked="checked"{/if} /></div>
                <div class="label">{l s='Show widget in preview:' mod='feedaty'} <input id="widget_product_preview_enabled" type="checkbox" name="widget_product_preview_enabled" value="1"{if $data.widget_product_preview_enabled eq 1} checked="checked"{/if} /></div>


            </div>

            <div class="box other col-md-12 fd_labels">

                <h1>{l s='Other settings' mod='feedaty'}</h1>

                <div style="margin-top:21px">

                    <div class="label">
                        {l s='Show reviews in product page:' mod='feedaty'}
                        <input id="product_review_enabled" type="checkbox" name="product_review_enabled" value="1" {if $data.product_review_enabled eq 1} checked="checked"{/if} />
                    </div>

                    <div class="label col-md-6">{l s='Number of reviews:' mod='feedaty'}</div>

                    <div class="col-md-6">
                        <select id="count_review" name="count_review" >
                            <option value="1" {if $data.count_review eq 1} selected="selected"{/if}>1</option>
                            <option value="2" {if $data.count_review eq 2} selected="selected"{/if}>2</option>
                            <option value="3" {if $data.count_review eq 3} selected="selected"{/if}>3</option>
                            <option value="4" {if $data.count_review eq 4} selected="selected"{/if}>4</option>
                            <option value="5" {if $data.count_review eq 5} selected="selected"{/if}>5</option>
                            <option value="6" {if $data.count_review eq 6} selected="selected"{/if}>6</option>
                            <option value="7" {if $data.count_review eq 7} selected="selected"{/if}>7</option>
                            <option value="8" {if $data.count_review eq 8} selected="selected"{/if}>8</option>
                            <option value="9" {if $data.count_review eq 9} selected="selected"{/if}>9</option>
                            <option value="10" {if $data.count_review eq 10} selected="selected"{/if}>10</option>
                        </select>
                    </div>

                </div>


            </div>

        </div>

        <div class="ps_three_clm col-sm-12 col-md-4 col-lg-4">
            <div class="instructions col-sm-12 col-md-12 col-lg-12 ">
                <h1>{l s='INSTRUCTIONS' mod='feedaty'}</h1>
                <ol>
                    <li><div class="num">1</div><div>{l s='Insert merchant code' mod='feedaty'}</div></li>
                    <li><div class="num">2</div><div>{l s='Select the widget that you want to use.' mod='feedaty'}</div> </li>
                    <li><div class="num">3</div><div>{l s='Set widget position.' mod='feedaty'}</div></li>
                    <li><div class="num">4</div><div>{l s='Make sure your profile is active on partners area.' mod='feedaty'}</div></li>
                    <li><div class="num">5</div><div>{l s='Remember to send by email' mod='feedaty'} <a href="mailto:partners{* email *}@feedaty.com">partners{* email *}@feedaty.com</a>,
                            {l s='just first time, previous orders list.' mod='feedaty'}</div> </li>
                    <div class="clearfix"></div>
                </ol>
                <div class="clearfix"></div>
                <h2>{l s='Want to learn more?' mod='feedaty'}</h2> <p>{l s='Visit our website' mod='feedaty'} <a href="http://www.feedaty.com">www.feedaty.com</a><br />{l s='or contact us by' mod='feedaty'} <a href="mailto:prova{* email *}@feedaty.com">prova{* email *}@feedaty.com</a></p>
            </div>

            <div class="col-md-12 box brown">
                <div>{l s='To extract the list of previous orders click here' mod='feedaty'}:</div>
                <input class="btn btn-success" id="button2" type="button" value="{l s='Export previous orders' mod='feedaty'}" onclick="$('#exportcsv').submit()" />
            </div>
        </div>

        <div class="clearfix"></div>

        <!-- Carousel Widget Settings -->

        <div class="ps_three_clm col-sm-12 col-md-4">

            <div class="box col-md-12 fd_labels">

                <h1>{l s='Carousel Widget List' mod='feedaty'}<strong><br /></h1>

                <div class="widget">

                    <ul class='accordion'>

                        {foreach from=$data.carousel key=k item=template}

                            <li>
                                <input id="radio-{$k|escape:'htmlall':'UTF-8'}" type="radio" name="template_carousel" value="{$k|escape:'htmlall':'UTF-8'}"{if $data.carousel_template eq $k} checked="checked"{/if} />

                                <span class="desc">

                                <h4>{$template['name_shown_it-IT']|upper|escape:'htmlall':'UTF-8'}</h4>
                                {l s='size:' mod='feedaty'}<strong><br />
                                    {$template['size_shown_it-IT']|escape:'htmlall':'UTF-8'}<br />  </strong></span>

                                <label for='cp-{$k|escape:'htmlall':'UTF-8'}'>[ {l s='example' mod='feedaty'} {$template['name_shown_it-IT']|lower|escape:'htmlall':'UTF-8'} ]</label>
                                <input type='radio' name='a' id='cp-{$k|escape:'htmlall':'UTF-8'}'>
                                <div class='content'>
                                    <a href="{$template.thumb|escape:'htmlall':'UTF-8'}" target="__blank">
                                        <img class="img-responsive" alt="" src="{$template.thumb|escape:'htmlall':'UTF-8'}" />
                                    </a>
                                </div>
                                <div class="clearfix"></div>
                            </li>

                        {/foreach}

                    </ul>
                </div>

                <div class=" label">{l s='Widget Position:' mod='feedaty'}</div>
                <select id="carousel_position" name="carousel_position">
                    {foreach from=$data.carousel_position key=k item=position}
                        <option value="{$k|escape:'htmlall':'UTF-8'}"{if $k eq $data.carousel_default_position} selected="selected"{/if}>{$position|escape:'htmlall':'UTF-8'}</option>
                    {/foreach}
                </select>
                <div class="label">{l s='Show widget:' mod='feedaty'} <input id="widget_carousel_enabled" type="checkbox" name="widget_carousel_enabled" value="1"{if $data.widget_carousel_enabled eq 1} checked="checked"{/if} /></div>

            </div>

        </div>

        <!-- Product Carousel Widget Settings -->
        <div class="ps_three_clm col-sm-12 col-md-4">

            <div class="box col-md-12 fd_labels">

                <h1>{l s='Product Carousel Widget List' mod='feedaty'}<strong><br /></h1>

                <div class="widget">

                    <ul class='accordion'>

                        {foreach from=$data.carouselproduct key=k item=template}

                            <li><input id="radio-{$k|escape:'htmlall':'UTF-8'}" type="radio" name="template_carouselproduct" value="{$k|escape:'htmlall':'UTF-8'}"{if $data.carouselproduct_template eq $k} checked="checked"{/if} />

                            <span class="desc">
                            <h4>{$template['name_shown_it-IT']|upper|escape:'htmlall':'UTF-8'}</h4>
                                {l s='size:' mod='feedaty'}<strong><br />
                                    {$template['size_shown_it-IT']|escape:'htmlall':'UTF-8'}<br />  </strong></span>

                                <label for='cp-{$k|escape:'htmlall':'UTF-8'}'>[ {l s='example' mod='feedaty'} {$template['name_shown_it-IT']|lower|escape:'htmlall':'UTF-8'} ]</label>
                                <input type='radio' name='a' id='cp-{$k|escape:'htmlall':'UTF-8'}'>
                                <div class='content'>
                                    <a href="{$template.thumb|escape:'htmlall':'UTF-8'}" target="__blank">
                                        <img class="img-responsive" alt="" src="{$template.thumb|escape:'htmlall':'UTF-8'}" />
                                    </a>
                                </div>
                                <div class="clearfix"></div>
                            </li>
                        {/foreach}
                    </ul>
                </div>

                <div class="label">{l s='Show widget:' mod='feedaty'} <input id="widget_carouselproduct_enabled" type="checkbox" name="widget_carouselproduct_enabled" value="1"{if $data.widget_carouselproduct_enabled eq 1} checked="checked"{/if} /></div>

            </div>

        </div>

        <!-- Microdata Settings for product-->
        <div class="ps_three_clm col-sm-12 col-md-4">
            <div class="box col-md-12 fd_labels">

                <h1>{l s='Product microdata settings' mod='feedaty'}<strong><br /></h1>

                <!-- Enable microdata-->
                <div class="label">{l s='Show microdata:' mod='feedaty'} <input id="snip_product_enabled" type="checkbox" name="snip_product_enabled" value="1"{if $data.snip_product_enabled eq 1} checked="checked"{/if} /></div>

            </div>
        </div>
        <div class="col-xs-12 col-sm-12 col-md-12 save_settings">

            <div class="lf col-md-8">{l s='WARNING: every time you made changes remember to save settings.' mod='feedaty'}</div>
            <div class="rg col-md-2 col-md-offset-1">
                <input class="btn btn-success" id="button1" type="submit" value="{l s='Save settings' mod='feedaty'}" name="submitModule" />
            </div>
            <div class="clearfix"></div>

        </div>
    </form>

    <form id="exportcsv" action="{$smarty.server.REQUEST_URI|escape:'html':'UTF-8'}" method="post"{if $data.old_version eq 1} target="_blank"{/if}>
        <input type="hidden" name="export" value="csv">
    </form>

</div>
