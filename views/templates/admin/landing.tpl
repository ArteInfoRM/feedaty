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
*  @copyright  2012-2014 Feedaty
*  @version  Release: 8.3.7 $
*}
<div class="alert alert-warning" role="alert">
    <strong>Feedaty {$edition_version|escape:'html':'UTF-8'}</strong>
    {$edition_warning|escape:'html':'UTF-8'}
</div>
<div class="ps">
    <div class="ps_content">

        <div class="lf_clm">
            <p><img alt="Feedaty" src="../modules/feedaty/img/feedaty_logo.svg">{l s='Feedaty description landing' mod='feedaty'}</p></div>
        <div class="rg_clm">
            <div class="box"><h1>{l s='Benefits' mod='feedaty'}</h1>
                <ul>
                    <li>{l s='Increase in the rate of conversion' mod='feedaty'}</li>
                    <li>{l s='Increased user confidence' mod='feedaty'}</li>
                    <li>{l s='Improved SEO ranking' mod='feedaty'}</li>
                    <li>{l s='Improved online reputation' mod='feedaty'}</li>
                    <li>{l s='Improved customer services' mod='feedaty'}</li>
                </ul>

            </div>

            <div class="box"><h1>{l s='How it works' mod='feedaty'}</h1>
                <ul>
                    <li>{l s='Certified rating for store and products' mod='feedaty'}</li>
                    <li>{l s='Seal “Certified Rating” by Feedaty' mod='feedaty'}</li>
                    <li>{l s='Widget for publishing reviews on the site' mod='feedaty'}</li>
                    <li>{l s='Integration with social networks' mod='feedaty'}</li>
                    <li>{l s='Integration with Google' mod='feedaty'}</li>
                </ul>

            </div>

        </div>
        <div class="clearfix"></div>
        <div class="claim">{l s='Enable Feedaty for your Prestashop store.' mod='feedaty'} <strong>{l s='Collect and publish for free up to 300 reviews from your consumers.' mod='feedaty'}</strong></div>
        <div class="lf_clm">
            <div class="subscribe">
                <form action="{$smarty.server.REQUEST_URI|escape:'html':'UTF-8'}" method="post">
                    <div class="line"><hr></div>
                    <p>{l s='Already have a Feedaty account?' mod='feedaty'}
                        <br>
                        {l s='Enter your Merchant Code and your Client Secret:' mod='feedaty'}<br>
                        <span class="small">({l s='which you\'ll find it in your Feedaty partners area' mod='feedaty'})</span></p>
                    <div class="label">{l s='Merchant Code:' mod='feedaty'}</div>
                    <input id="Text3" type="text" required name="code" maxlength="80" pattern="[A-Za-z0-9_\-]+"><br>
                     <div class="label">{l s='Client Secret:' mod='feedaty'}</div>
                    <input id="Text3" type="text" required name="secret" maxlength="512" pattern="[!-~]+" autocomplete="off"><br>

                    <div><input class="simple_btn" id="button1" type="submit" name="submitModule" value="{l s='Send' mod='feedaty'}"></div>
                    <div class="clearfix"></div>

                </form>
            </div>
        </div>
        <div class="rg_clm">
            <div class="instructions">
                <p><strong>{l s='Just a few simple steps to begin to collect certified reviews with Feedaty:' mod='feedaty'}</strong></p>
                <ol>
                    <li><div class="num">1</div><div>{l s='Create your Feedaty account or enter your Merchant Code' mod='feedaty'}</div></li>
                    <li class="top"><div class="num">2</div><div>{l s='Sign in Feedaty partner area at' mod='feedaty'} <a href="http://partners.feedaty.com">http://partners.feedaty.com</a> {l s='with the login data that you chose.' mod='feedaty'}</div> </li>
                    <li><div class="num">3</div><div>{l s='Complete your profile information' mod='feedaty'}</div></li>
                    <li><div class="num">4</div><div>{l s='Import previous orders in Feedaty (follow the guide)' mod='feedaty'}</div></li>
                    <li class="top"><div class="num">5</div><div>{l s='After a few days you will see the first reviews from your satisfied customers, verified and certified with the seal Feedaty!' mod='feedaty'}</div>  </li>
                </ol>
                <div class="clearfix"></div>
                <h2>{l s='Want to learn more?' mod='feedaty'}</h2> <p>{l s='Visit our website' mod='feedaty'} <a href="http://www.feedaty.com">www.feedaty.com</a><br />{l s='or contact us by' mod='feedaty'} <a href="mailto:prova{* email *}@feedaty.com">prova{* email *}@feedaty.com</a></p>
            </div>
        </div>
        <div class="clearfix"></div>
    </div>
</div>
