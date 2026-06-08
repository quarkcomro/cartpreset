{** Marker used by JS/CSS to identify cart lines managed by Cart Preset. **}
<div class="cartpreset-component-marker"
     data-cartpreset-instance-id="{$cartpreset_component_info.id_cartpreset_cart_instance|intval}"
     data-cartpreset-customization-id="{$cartpreset_component_info.id_customization|intval}">
  <small>
    {l s='Included in configured preset:' d='Modules.Cartpreset.Shop'}
    {$cartpreset_component_info.instance_label|escape:'html':'UTF-8'}
  </small>
</div>
