{**
 * Cart Preset configurable product form.
 *}
<div class="cartpreset-configurator" data-cartpreset-id="{$cartpreset.id_cartpreset|intval}">
  <h3>{l s='Configure this preset' d='Modules.Cartpreset.Shop'}</h3>
  <form class="cartpreset-config-form" method="post" action="{$cartpreset_add_url|escape:'html':'UTF-8'}">
    <input type="hidden" name="token" value="{$cartpreset_token|escape:'html':'UTF-8'}">
    <input type="hidden" name="id_cartpreset" value="{$cartpreset.id_cartpreset|intval}">
    <input type="hidden" name="request_uuid" value="">

    {foreach from=$cartpreset_groups item=group}
      <fieldset class="cartpreset-group cartpreset-group-{$group.type|escape:'html':'UTF-8'}" data-group-key="{$group.group_key|escape:'html':'UTF-8'}">
        <legend>{$group.label|escape:'html':'UTF-8'}</legend>
        {if !empty($group.description)}<p class="cartpreset-help">{$group.description|escape:'html':'UTF-8'}</p>{/if}

        {if $group.type == 'quantity_input'}
          <label>
            <span>{$group.label|escape:'html':'UTF-8'}</span>
            <input type="number"
                   name="cartpreset_config[inputs][{$group.quantity_key|escape:'html':'UTF-8'}]"
                   value="{$group.default_value|intval}"
                   min="{$group.min_quantity|intval}"
                   max="{$group.max_quantity|intval}"
                   step="{$group.step_quantity|intval}">
          </label>
        {elseif $group.type == 'category_selector'}
          <label>
            <span>{l s='Choose product' d='Modules.Cartpreset.Shop'}</span>
            <select name="cartpreset_config[category][{$group.group_key|escape:'html':'UTF-8'}][id_product]" required>
              <option value="">{l s='Choose...' d='Modules.Cartpreset.Shop'}</option>
              {foreach from=$group.category_products item=cat_product}
                <option value="{$cat_product.id_product|intval}" data-default-attribute="{$cat_product.id_product_attribute|intval}">
                  {$cat_product.name|escape:'html':'UTF-8'}{if $cat_product.reference} ({$cat_product.reference|escape:'html':'UTF-8'}){/if}
                </option>
              {/foreach}
            </select>
          </label>
          <input type="hidden" name="cartpreset_config[category][{$group.group_key|escape:'html':'UTF-8'}][id_product_attribute]" value="0">
          <label class="cartpreset-quantity-label">
            <span>{l s='Quantity' d='Modules.Cartpreset.Shop'}</span>
            <input type="number" name="cartpreset_config[category][{$group.group_key|escape:'html':'UTF-8'}][quantity]" value="1" min="1" max="{$group.max_quantity|intval}" step="1">
          </label>
        {elseif $group.type == 'single_choice'}
          <div class="cartpreset-choice-list">
            {foreach from=$group.items item=item name=choiceLoop}
              <label class="cartpreset-choice">
                <input type="radio"
                       name="cartpreset_config[choice][{$group.group_key|escape:'html':'UTF-8'}]"
                       value="{$item.item_key|escape:'html':'UTF-8'}"
                       {if $smarty.foreach.choiceLoop.first}checked{/if}>
                <span>{$item.label|escape:'html':'UTF-8'}</span>
              </label>
            {/foreach}
          </div>
        {else}
          <div class="cartpreset-component-list">
            {foreach from=$group.items item=item}
              <div class="cartpreset-component-row" data-item-key="{$item.item_key|escape:'html':'UTF-8'}">
                <span class="cartpreset-component-name">{$item.label|escape:'html':'UTF-8'}</span>
                <input type="number"
                       name="cartpreset_config[items][{$item.item_key|escape:'html':'UTF-8'}]"
                       value="{$item.default_quantity|intval}"
                       min="{$item.min_quantity|intval}"
                       max="{$item.max_quantity|intval}"
                       step="{$item.step_quantity|intval}"
                       {if !$item.editable_quantity}readonly{/if}>
              </div>
            {/foreach}
          </div>
        {/if}
      </fieldset>
    {/foreach}

    <label class="cartpreset-instance-quantity">
      <span>{l s='Preset quantity' d='Modules.Cartpreset.Shop'}</span>
      <input type="number" name="instance_quantity" value="1" min="1" step="1">
    </label>

    <button type="submit" class="btn btn-primary cartpreset-submit">
      {l s='Add configured preset to cart' d='Modules.Cartpreset.Shop'}
    </button>
    <div class="cartpreset-errors" aria-live="polite"></div>
  </form>
</div>
