{** Cart Preset instance summary shown under the cart lines. **}
<div class="cartpreset-cart-summary">
  <h3>{l s='Configured cart presets' d='Modules.Cartpreset.Shop'}</h3>
  {foreach from=$cartpreset_instances item=instance}
    <article class="cartpreset-cart-instance" data-instance-id="{$instance.id_cartpreset_cart_instance|intval}">
      <header class="cartpreset-cart-instance-header">
        <strong>{$instance.label_snapshot|escape:'html':'UTF-8'}</strong>
        <form class="cartpreset-instance-action cartpreset-instance-quantity-form" method="post" action="{$cartpreset_instance_url|escape:'html':'UTF-8'}">
          <input type="hidden" name="token" value="{$cartpreset_token|escape:'html':'UTF-8'}">
          <input type="hidden" name="instance_action" value="update_quantity">
          <input type="hidden" name="id_instance" value="{$instance.id_cartpreset_cart_instance|intval}">
          <label>
            <span>{l s='Preset qty' d='Modules.Cartpreset.Shop'}</span>
            <input type="number" name="quantity" value="{$instance.instance_quantity|intval}" min="1" step="1">
          </label>
          <button type="submit" class="btn btn-secondary btn-sm">{l s='Update' d='Shop.Theme.Actions'}</button>
        </form>
        <form class="cartpreset-instance-action cartpreset-instance-remove-form" method="post" action="{$cartpreset_instance_url|escape:'html':'UTF-8'}">
          <input type="hidden" name="token" value="{$cartpreset_token|escape:'html':'UTF-8'}">
          <input type="hidden" name="instance_action" value="remove">
          <input type="hidden" name="id_instance" value="{$instance.id_cartpreset_cart_instance|intval}">
          <button type="submit" class="btn btn-link btn-sm">{l s='Remove preset' d='Modules.Cartpreset.Shop'}</button>
        </form>
      </header>
      <ul class="cartpreset-cart-instance-items">
        {foreach from=$instance.items item=item}
          <li class="{if !$item.included}cartpreset-excluded{/if}">
            {$item.label_snapshot|escape:'html':'UTF-8'}:
            {if $item.included}
              {$item.total_quantity|intval}
            {else}
              {l s='excluded' d='Modules.Cartpreset.Shop'}
            {/if}
          </li>
        {/foreach}
      </ul>
    </article>
  {/foreach}
</div>
