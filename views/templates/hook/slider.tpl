{**
 * Slider Responsivo
 *
 * @author    PrestaShop
 * @copyright 2007-2026
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 *}
{if !empty($sr_slides)}
{assign var=sr_count value=$sr_slides|count}
<section class="slider-responsivo sr-effect-{$sr_config.effect|escape:'html':'UTF-8'}{if $sr_count < 2} sr-single{/if}"
         data-sr='{ldelim}"autoplay":{$sr_config.autoplay|intval},"speed":{$sr_config.speed|intval},"pause":{$sr_config.pause|intval},"effect":"{$sr_config.effect|escape:'html':'UTF-8'}"{rdelim}'
         aria-roledescription="carousel"
         aria-label="{l s='Imágenes destacadas' mod='sliderresponsivo'}">
  <div class="sr-track">
    {foreach from=$sr_slides item=slide name=sr}
      {assign var=sr_first value=$smarty.foreach.sr.first}
      <div class="sr-slide{if $sr_first} is-active{/if}"
           role="group" aria-roledescription="slide"
           aria-label="{$smarty.foreach.sr.iteration|intval} / {$sr_count|intval}"
           {if !$sr_first}aria-hidden="true"{/if}>
        {if $slide.url}
          <a class="sr-link" href="{$slide.url|escape:'html':'UTF-8'}"
             {if $slide.external}target="_blank" rel="noopener"{/if}
             {if $slide.title && !$sr_config.caption}title="{$slide.title|escape:'html':'UTF-8'}"{/if}
             {if !$sr_first}tabindex="-1"{/if}>
        {/if}
        <picture>
          {if $slide.mobile.webp}
            <source type="image/webp" media="(max-width: {$sr_config.breakpoint|intval}px)" srcset="{$slide.mobile.webp|escape:'html':'UTF-8'}"{if $slide.mobile.width} width="{$slide.mobile.width|intval}" height="{$slide.mobile.height|intval}"{/if}>
          {/if}
          <source media="(max-width: {$sr_config.breakpoint|intval}px)" srcset="{$slide.mobile.src|escape:'html':'UTF-8'}"{if $slide.mobile.width} width="{$slide.mobile.width|intval}" height="{$slide.mobile.height|intval}"{/if}>
          {if $slide.desktop.webp}
            <source type="image/webp" srcset="{$slide.desktop.webp|escape:'html':'UTF-8'}">
          {/if}
          <img class="sr-img" src="{$slide.desktop.src|escape:'html':'UTF-8'}"
               alt="{$slide.alt|escape:'html':'UTF-8'}"
               {if $slide.desktop.width}width="{$slide.desktop.width|intval}" height="{$slide.desktop.height|intval}"{/if}
               {if $sr_first}fetchpriority="high"{else}loading="lazy"{/if}
               decoding="async">
        </picture>
        {if $sr_config.caption && ($slide.title || $slide.description)}
          <div class="sr-caption">
            {if $slide.title}<p class="sr-caption__title">{$slide.title|escape:'html':'UTF-8'}</p>{/if}
            {if $slide.description}<p class="sr-caption__text">{$slide.description_html nofilter}{* ya escapado en el módulo *}</p>{/if}
          </div>
        {/if}
        {if $slide.url}</a>{/if}
      </div>
    {/foreach}
  </div>

  {if $sr_count > 1}
    {if $sr_config.arrows}
      <button type="button" class="sr-arrow sr-prev" aria-label="{l s='Imagen anterior' mod='sliderresponsivo'}">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M15.4 5.4 14 4l-8 8 8 8 1.4-1.4L8.8 12z"/></svg>
      </button>
      <button type="button" class="sr-arrow sr-next" aria-label="{l s='Imagen siguiente' mod='sliderresponsivo'}">
        <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8.6 18.6 10 20l8-8-8-8-1.4 1.4 6.6 6.6z"/></svg>
      </button>
    {/if}
    {if $sr_config.dots}
      <div class="sr-dots">
        {foreach from=$sr_slides item=slide name=srd}
          <button type="button" class="sr-dot{if $smarty.foreach.srd.first} is-active{/if}"
                  aria-label="{l s='Ir a la imagen %d' sprintf=[$smarty.foreach.srd.iteration] mod='sliderresponsivo'}"
                  {if $smarty.foreach.srd.first}aria-current="true"{/if}></button>
        {/foreach}
      </div>
    {/if}
    {if $sr_config.autoplay}
      <button type="button" class="sr-toggle" aria-label="{l s='Pausar' mod='sliderresponsivo'}"
              data-label-pause="{l s='Pausar' mod='sliderresponsivo'}" data-label-play="{l s='Reanudar' mod='sliderresponsivo'}">
        <svg class="sr-ico-pause" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7 5h4v14H7zm6 0h4v14h-4z"/></svg>
        <svg class="sr-ico-play" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 5v14l11-7z"/></svg>
      </button>
    {/if}
  {/if}
</section>
{/if}
