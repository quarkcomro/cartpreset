{*
 * Cart Preset component list displayed on the shell product page.
 *}

{if isset($cartpreset_items) && $cartpreset_items|@count > 0}
    <section class="cartpreset-details" data-cartpreset-id="{$cartpreset.id_cartpreset|intval}">
        <h3 class="cartpreset-details__title">
            {l s='This preset adds the following products to your cart' mod='cartpreset'}
        </h3>
        <ul class="cartpreset-details__list">
            {foreach from=$cartpreset_items item=item}
                <li>
                    <span class="cartpreset-details__qty">{$item.quantity|intval} ×</span>
                    <span class="cartpreset-details__name">{$item.name|escape:'html':'UTF-8'}</span>
                    {if isset($item.reference) && $item.reference}
                        <small class="cartpreset-details__reference">{$item.reference|escape:'html':'UTF-8'}</small>
                    {/if}
                </li>
            {/foreach}
        </ul>
    </section>
{/if}
