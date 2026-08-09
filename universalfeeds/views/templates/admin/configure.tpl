<div class="panel upf-panel">
  <div class="panel-heading">
    <i class="icon-rss"></i> {l s='Universal Product Feeds' mod='universalfeeds'}
  </div>
  <p class="help-block">
    {l s='One module provides independent, token-protected product feeds for Google Merchant Center, Meta/Facebook Catalog, KurPirkt.lv, Salidzini.lv and Ceno.lv.' mod='universalfeeds'}
  </p>

  <div class="row upf-feed-grid">
    {foreach from=$upf_channels item=channel}
      <div class="col-lg-6">
        <div class="well upf-feed-card">
          <div class="upf-feed-title">
            <strong>{$channel.label|escape:'htmlall':'UTF-8'}</strong>
            {if $channel.enabled}
              <span class="label label-success">{l s='Enabled' mod='universalfeeds'}</span>
            {else}
              <span class="label label-default">{l s='Disabled' mod='universalfeeds'}</span>
            {/if}
          </div>
          <div class="input-group">
            <input type="text" class="form-control upf-feed-url" value="{$channel.url|escape:'htmlall':'UTF-8'}" readonly>
            <span class="input-group-btn">
              <button class="btn btn-default upf-copy" type="button" data-copy="{$channel.url|escape:'htmlall':'UTF-8'}">
                <i class="icon-copy"></i> {l s='Copy' mod='universalfeeds'}
              </button>
              <a class="btn btn-default" href="{$channel.url|escape:'htmlall':'UTF-8'}" target="_blank" rel="noopener">
                <i class="icon-external-link"></i> {l s='Open' mod='universalfeeds'}
              </a>
            </span>
          </div>
        </div>
      </div>
    {/foreach}
  </div>
</div>

<form method="post" action="{$upf_action|escape:'htmlall':'UTF-8'}" class="form-horizontal" id="upf-config-form">
  <input type="hidden" name="upf_form_token" value="{$upf_form_token|escape:'htmlall':'UTF-8'}">

  <div class="panel">
    <div class="panel-heading"><i class="icon-cogs"></i> {l s='Shared settings' mod='universalfeeds'}</div>

    <div class="form-group">
      <label class="control-label col-lg-3" for="{$upf_cache_ttl_key|escape:'htmlall':'UTF-8'}">{l s='Cache lifetime' mod='universalfeeds'}</label>
      <div class="col-lg-3">
        <div class="input-group">
          <input type="number" min="60" max="86400" step="1" id="{$upf_cache_ttl_key|escape:'htmlall':'UTF-8'}" name="{$upf_cache_ttl_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_cache_ttl_key]|intval}">
          <span class="input-group-addon">{l s='seconds' mod='universalfeeds'}</span>
        </div>
        <p class="help-block">{l s='Feeds are generated atomically and a stale valid feed is kept if regeneration fails.' mod='universalfeeds'}</p>
      </div>
    </div>

    <div class="form-group">
      <label class="control-label col-lg-3" for="{$upf_default_brand_key|escape:'htmlall':'UTF-8'}">{l s='Fallback brand' mod='universalfeeds'}</label>
      <div class="col-lg-5">
        <input type="text" maxlength="128" id="{$upf_default_brand_key|escape:'htmlall':'UTF-8'}" name="{$upf_default_brand_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_default_brand_key]|escape:'htmlall':'UTF-8'}">
        <p class="help-block">{l s='Used only when the product has no manufacturer. Leave blank to avoid inventing a brand.' mod='universalfeeds'}</p>
      </div>
    </div>

    <div class="form-group">
      <label class="control-label col-lg-3">{l s='Link and identifier options' mod='universalfeeds'}</label>
      <div class="col-lg-6">
        <label class="checkbox-inline">
          <input type="checkbox" name="{$upf_append_utm_key|escape:'htmlall':'UTF-8'}" value="1" {if $upf_values[$upf_append_utm_key]}checked{/if}>
          {l s='Append channel UTM parameters to product links' mod='universalfeeds'}
        </label>
        <br>
        <label class="checkbox-inline">
          <input type="checkbox" name="{$upf_reference_mpn_key|escape:'htmlall':'UTF-8'}" value="1" {if $upf_values[$upf_reference_mpn_key]}checked{/if}>
          {l s='Use product reference as MPN when the MPN field is empty' mod='universalfeeds'}
        </label>
      </div>
    </div>

    <div class="form-group">
      <label class="control-label col-lg-3" for="{$upf_category_map_key|escape:'htmlall':'UTF-8'}">{l s='Google category mapping' mod='universalfeeds'}</label>
      <div class="col-lg-6">
        <textarea rows="8" id="{$upf_category_map_key|escape:'htmlall':'UTF-8'}" name="{$upf_category_map_key|escape:'htmlall':'UTF-8'}" placeholder="12=1234&#10;27=Vehicle Parts &amp; Accessories">{$upf_values[$upf_category_map_key]|escape:'htmlall':'UTF-8'}</textarea>
        <p class="help-block">{l s='One PrestaShop category ID and Google taxonomy ID or path per line. The deepest mapped parent wins. Lines starting with # are comments.' mod='universalfeeds'}</p>
      </div>
    </div>
  </div>

  {foreach from=$upf_channels item=channel}
    <div class="panel">
      <div class="panel-heading"><i class="icon-rss"></i> {$channel.label|escape:'htmlall':'UTF-8'}</div>

      <div class="form-group">
        <label class="control-label col-lg-3">{l s='Status' mod='universalfeeds'}</label>
        <div class="col-lg-6">
          <label class="checkbox-inline">
            <input type="checkbox" name="{$channel.enabled_key|escape:'htmlall':'UTF-8'}" value="1" {if $upf_values[$channel.enabled_key]}checked{/if}>
            {l s='Enable this public feed URL' mod='universalfeeds'}
          </label>
        </div>
      </div>

      <div class="form-group">
        <label class="control-label col-lg-3">{l s='Language and currency' mod='universalfeeds'}</label>
        <div class="col-lg-3">
          <select name="{$channel.language_key|escape:'htmlall':'UTF-8'}">
            {foreach from=$upf_languages item=language}
              <option value="{$language.id_lang|intval}" {if $upf_values[$channel.language_key] == $language.id_lang}selected{/if}>
                {$language.name|escape:'htmlall':'UTF-8'} ({$language.iso_code|escape:'htmlall':'UTF-8'})
              </option>
            {/foreach}
          </select>
        </div>
        <div class="col-lg-3">
          <select name="{$channel.currency_key|escape:'htmlall':'UTF-8'}">
            {foreach from=$upf_currencies item=currency}
              <option value="{$currency.id_currency|intval}" {if $upf_values[$channel.currency_key] == $currency.id_currency}selected{/if}>
                {$currency.name|escape:'htmlall':'UTF-8'} ({$currency.iso_code|escape:'htmlall':'UTF-8'})
              </option>
            {/foreach}
          </select>
        </div>
      </div>

      <div class="form-group">
        <label class="control-label col-lg-3">{l s='Catalog scope' mod='universalfeeds'}</label>
        <div class="col-lg-7">
          <label class="checkbox-inline">
            <input type="checkbox" name="{$channel.out_of_stock_key|escape:'htmlall':'UTF-8'}" value="1" {if $upf_values[$channel.out_of_stock_key]}checked{/if}>
            {l s='Include out-of-stock products' mod='universalfeeds'}
          </label>
          <label class="checkbox-inline">
            <input type="checkbox" name="{$channel.variants_key|escape:'htmlall':'UTF-8'}" value="1" {if $upf_values[$channel.variants_key]}checked{/if}>
            {l s='Export combinations as separate variants' mod='universalfeeds'}
          </label>
        </div>
      </div>

      {if $channel.format == 'google'}
        <div class="form-group">
          <label class="control-label col-lg-3">{l s='Target and shipping' mod='universalfeeds'}</label>
          <div class="col-lg-2">
            <input type="text" maxlength="2" name="{$channel.country_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$channel.country_key]|escape:'htmlall':'UTF-8'}" placeholder="{$channel.market|escape:'htmlall':'UTF-8'}">
            <p class="help-block">{l s='Country ISO' mod='universalfeeds'}</p>
          </div>
          <div class="col-lg-2">
            <input type="text" name="{$channel.shipping_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$channel.shipping_key]|escape:'htmlall':'UTF-8'}" placeholder="3.50">
            <p class="help-block">{l s='Optional shipping price' mod='universalfeeds'}</p>
          </div>
          <div class="col-lg-4">
            <input type="text" maxlength="255" name="{$channel.category_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$channel.category_key]|escape:'htmlall':'UTF-8'}" placeholder="888">
            <p class="help-block">{l s='Fallback Google product category' mod='universalfeeds'}</p>
          </div>
        </div>
      {elseif $channel.format == 'meta'}
        <div class="form-group">
          <label class="control-label col-lg-3">{l s='Target and shipping' mod='universalfeeds'}</label>
          <div class="col-lg-2">
            <input type="text" maxlength="2" name="{$channel.country_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$channel.country_key]|escape:'htmlall':'UTF-8'}" placeholder="{$channel.market|escape:'htmlall':'UTF-8'}">
            <p class="help-block">{l s='Country ISO' mod='universalfeeds'}</p>
          </div>
          <div class="col-lg-2">
            <input type="text" name="{$channel.shipping_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$channel.shipping_key]|escape:'htmlall':'UTF-8'}" placeholder="3.50">
            <p class="help-block">{l s='Optional shipping price' mod='universalfeeds'}</p>
          </div>
          <div class="col-lg-4">
            <input type="text" maxlength="255" name="{$channel.category_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$channel.category_key]|escape:'htmlall':'UTF-8'}" placeholder="888">
            <p class="help-block">{l s='Fallback Google/Meta product category' mod='universalfeeds'}</p>
          </div>
        </div>
      {elseif $channel.key == 'kurpirkt'}
        <div class="form-group">
          <label class="control-label col-lg-3">{l s='KurPirkt fields' mod='universalfeeds'}</label>
          <div class="col-lg-3">
            <input type="text" name="{$upf_kurpirkt_delivery_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_kurpirkt_delivery_key]|escape:'htmlall':'UTF-8'}" placeholder="3.50">
            <p class="help-block">{l s='Optional delivery cost in Riga' mod='universalfeeds'}</p>
          </div>
          <div class="col-lg-3">
            <label class="checkbox-inline">
              <input type="checkbox" name="{$upf_kurpirkt_used_key|escape:'htmlall':'UTF-8'}" value="1" {if $upf_values[$upf_kurpirkt_used_key]}checked{/if}>
              {l s='Products are used or samples' mod='universalfeeds'}
            </label>
          </div>
        </div>
      {elseif $channel.key == 'salidzini'}
        <div class="form-group">
          <label class="control-label col-lg-3">{l s='Salidzini delivery fields' mod='universalfeeds'}</label>
          <div class="col-lg-2">
            <input type="text" name="{$upf_salidzini_delivery_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_salidzini_delivery_key]|escape:'htmlall':'UTF-8'}" placeholder="3.50">
            <p class="help-block">{l s='Lowest Latvia delivery price' mod='universalfeeds'}</p>
          </div>
          <div class="col-lg-2">
            <input type="number" min="0" max="90" name="{$upf_salidzini_delivery_days_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_salidzini_delivery_days_key]|escape:'htmlall':'UTF-8'}">
            <p class="help-block">{l s='Guaranteed delivery days' mod='universalfeeds'}</p>
          </div>
          <div class="col-lg-2">
            <input type="number" min="0" max="90" name="{$upf_salidzini_shop_days_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_salidzini_shop_days_key]|escape:'htmlall':'UTF-8'}">
            <p class="help-block">{l s='Store pickup days' mod='universalfeeds'}</p>
          </div>
          <div class="col-lg-2">
            <input type="text" name="{$upf_salidzini_service_fee_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_salidzini_service_fee_key]|escape:'htmlall':'UTF-8'}" placeholder="0.00">
            <p class="help-block">{l s='Optional service fee' mod='universalfeeds'}</p>
          </div>
        </div>
        <div class="form-group">
          <label class="control-label col-lg-3">{l s='Product flags' mod='universalfeeds'}</label>
          <div class="col-lg-6">
            <label class="checkbox-inline">
              <input type="checkbox" name="{$upf_salidzini_used_key|escape:'htmlall':'UTF-8'}" value="1" {if $upf_values[$upf_salidzini_used_key]}checked{/if}>
              {l s='Used products' mod='universalfeeds'}
            </label>
            <label class="checkbox-inline">
              <input type="checkbox" name="{$upf_salidzini_adult_key|escape:'htmlall':'UTF-8'}" value="1" {if $upf_values[$upf_salidzini_adult_key]}checked{/if}>
              {l s='Adult products' mod='universalfeeds'}
            </label>
          </div>
        </div>
      {elseif $channel.key == 'ceno'}
        <div class="form-group">
          <label class="control-label col-lg-3">{l s='Fallback category' mod='universalfeeds'}</label>
          <div class="col-lg-6">
            <input type="text" name="{$upf_ceno_default_category_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_ceno_default_category_key]|escape:'htmlall':'UTF-8'}" maxlength="255">
            <p class="help-block">{l s='Used only for products that are not assigned to a public catalog category.' mod='universalfeeds'}</p>
          </div>
        </div>
        <div class="form-group">
          <label class="control-label col-lg-3">{l s='Ceno.lv delivery prices' mod='universalfeeds'}</label>
          <div class="col-lg-2">
            <input type="text" name="{$upf_ceno_delivery_cost_riga_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_ceno_delivery_cost_riga_key]|escape:'htmlall':'UTF-8'}" placeholder="3.50">
            <p class="help-block">{l s='Maximum delivery price in Riga' mod='universalfeeds'}</p>
          </div>
          <div class="col-lg-2">
            <input type="text" name="{$upf_ceno_delivery_latvija_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_ceno_delivery_latvija_key]|escape:'htmlall':'UTF-8'}" placeholder="6.05">
            <p class="help-block">{l s='Maximum delivery price in Latvia' mod='universalfeeds'}</p>
          </div>
          <div class="col-lg-2">
            <input type="text" name="{$upf_ceno_delivery_latvijas_pasts_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_ceno_delivery_latvijas_pasts_key]|escape:'htmlall':'UTF-8'}" placeholder="6.05">
            <p class="help-block">{l s='Latvijas Pasts delivery' mod='universalfeeds'}</p>
          </div>
          <div class="col-lg-2">
            <input type="text" name="{$upf_ceno_delivery_omniva_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_ceno_delivery_omniva_key]|escape:'htmlall':'UTF-8'}" placeholder="3.50">
            <p class="help-block">{l s='Omniva delivery' mod='universalfeeds'}</p>
          </div>
        </div>
        <div class="form-group">
          <label class="control-label col-lg-3">{l s='Other Ceno.lv delivery methods' mod='universalfeeds'}</label>
          <div class="col-lg-2">
            <input type="text" name="{$upf_ceno_delivery_dpd_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_ceno_delivery_dpd_key]|escape:'htmlall':'UTF-8'}">
            <p class="help-block">DPD Pickup</p>
          </div>
          <div class="col-lg-2">
            <input type="text" name="{$upf_ceno_delivery_pasta_stacija_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_ceno_delivery_pasta_stacija_key]|escape:'htmlall':'UTF-8'}">
            <p class="help-block">Pasta Stacija</p>
          </div>
          <div class="col-lg-2">
            <input type="text" name="{$upf_ceno_delivery_circlek_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_ceno_delivery_circlek_key]|escape:'htmlall':'UTF-8'}">
            <p class="help-block">Circle K</p>
          </div>
          <div class="col-lg-2">
            <input type="text" name="{$upf_ceno_delivery_venipak_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_ceno_delivery_venipak_key]|escape:'htmlall':'UTF-8'}">
            <p class="help-block">Venipak</p>
          </div>
        </div>
        <div class="form-group">
          <label class="control-label col-lg-3">{l s='Ceno.lv delivery time and flags' mod='universalfeeds'}</label>
          <div class="col-lg-2">
            <input type="number" min="0" max="90" name="{$upf_ceno_delivery_days_riga_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_ceno_delivery_days_riga_key]|escape:'htmlall':'UTF-8'}">
            <p class="help-block">{l s='Business days in Riga' mod='universalfeeds'}</p>
          </div>
          <div class="col-lg-2">
            <input type="number" min="0" max="90" name="{$upf_ceno_delivery_days_latvija_key|escape:'htmlall':'UTF-8'}" value="{$upf_values[$upf_ceno_delivery_days_latvija_key]|escape:'htmlall':'UTF-8'}">
            <p class="help-block">{l s='Business days in Latvia' mod='universalfeeds'}</p>
          </div>
          <div class="col-lg-4">
            <label class="checkbox-inline">
              <input type="checkbox" name="{$upf_ceno_used_key|escape:'htmlall':'UTF-8'}" value="1" {if $upf_values[$upf_ceno_used_key]}checked{/if}>
              {l s='Products are used' mod='universalfeeds'}
            </label>
            <p class="help-block">{l s='Ceno.lv accepts prices only in EUR including VAT. Unsupported delivery methods are exported as empty tags.' mod='universalfeeds'}</p>
          </div>
        </div>
      {/if}
    </div>
  {/foreach}

  <div class="panel-footer upf-actions">
    <button type="submit" name="submitUniversalFeeds" class="btn btn-default pull-right">
      <i class="process-icon-save"></i> {l s='Save' mod='universalfeeds'}
    </button>
    <button type="submit" name="submitUniversalFeedsCache" class="btn btn-default">
      <i class="icon-refresh"></i> {l s='Clear generated feeds' mod='universalfeeds'}
    </button>
    <button type="submit" name="submitUniversalFeedsToken" class="btn btn-warning" onclick="return confirm('{l s='All current feed URLs will stop working. Continue?' mod='universalfeeds' js=1}');">
      <i class="icon-key"></i> {l s='Regenerate access token' mod='universalfeeds'}
    </button>
  </div>
</form>

<style>
.upf-feed-grid .well { min-height: 112px; }
.upf-feed-title { display:flex; align-items:center; justify-content:space-between; margin-bottom:10px; }
.upf-feed-url { font-family:monospace; font-size:12px; }
.upf-actions { min-height:72px; }
#upf-config-form textarea { width:100%; font-family:monospace; }
</style>

<script>
(function () {
  var buttons = document.querySelectorAll('.upf-copy');
  for (var i = 0; i < buttons.length; i++) {
    buttons[i].addEventListener('click', function () {
      var value = this.getAttribute('data-copy');
      var button = this;
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(value).then(function () {
          button.classList.add('btn-success');
          window.setTimeout(function () { button.classList.remove('btn-success'); }, 1000);
        });
      }
    });
  }
})();
</script>
