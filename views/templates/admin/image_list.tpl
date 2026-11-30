{**
 * Slider Responsivo - back office: lista y formulario de imágenes
 *
 * @author    PrestaShop
 * @copyright 2007-2026
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 *}
<div id="sliderresponsivo-admin">

  {* ------------------------------------------------------------ lista *}
  <div class="panel" id="sr-list">
    <div class="panel-heading">
      <i class="icon-picture"></i> {l s='Imágenes del slider' mod='sliderresponsivo'}
      <span class="badge">{$sr_images|count|intval}</span>
      <span class="panel-heading-action">
        <a class="list-toolbar-btn" href="#" id="sr-add" title="{l s='Añadir nueva imagen' mod='sliderresponsivo'}">
          <span class="label-tooltip" data-toggle="tooltip" data-original-title="{l s='Añadir nueva imagen' mod='sliderresponsivo'}"><i class="process-icon-new"></i></span>
        </a>
      </span>
    </div>

    {if empty($sr_images)}
      <div class="alert alert-info">
        {l s='Todavía no hay imágenes. Pulsa «Añadir nueva imagen» para crear la primera.' mod='sliderresponsivo'}
      </div>
    {else}
      <p class="help-block">{l s='Arrastra las filas desde el icono de flechas para cambiar el orden. Se guarda solo.' mod='sliderresponsivo'}</p>
      <div class="table-responsive-row clearfix">
        <table class="table" id="sr-table">
          <thead>
            <tr class="nodrag nodrop">
              <th class="fixed-width-xs center"><span class="title_box">{l s='Orden' mod='sliderresponsivo'}</span></th>
              <th><span class="title_box">{l s='Escritorio' mod='sliderresponsivo'}</span></th>
              <th><span class="title_box">{l s='Móvil' mod='sliderresponsivo'}</span></th>
              <th><span class="title_box">{l s='Título / enlace' mod='sliderresponsivo'}</span></th>
              <th class="fixed-width-sm center"><span class="title_box">{l s='Activa' mod='sliderresponsivo'}</span></th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {foreach from=$sr_images item=image}
              <tr data-id="{$image.id_image|intval}">
                <td class="pointer dragHandle center sr-handle">
                  <div class="dragGroup">
                    <i class="icon-arrows"></i>
                    <span class="positions sr-pos">{$image.position|intval}</span>
                  </div>
                </td>
                <td class="sr-thumb">
                  {if $image.desktop_url}
                    <a href="{$image.desktop_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener"><img src="{$image.desktop_url|escape:'html':'UTF-8'}" alt="" class="img-thumbnail"></a>
                  {else}
                    <span class="label label-danger">{l s='Falta el archivo' mod='sliderresponsivo'}</span>
                  {/if}
                </td>
                <td class="sr-thumb sr-thumb--mobile">
                  {if $image.same_image}
                    <span class="text-muted">{l s='La misma de escritorio' mod='sliderresponsivo'}</span>
                  {elseif $image.mobile_url}
                    <a href="{$image.mobile_url|escape:'html':'UTF-8'}" target="_blank" rel="noopener"><img src="{$image.mobile_url|escape:'html':'UTF-8'}" alt="" class="img-thumbnail"></a>
                  {else}
                    <span class="label label-danger">{l s='Falta el archivo' mod='sliderresponsivo'}</span>
                  {/if}
                </td>
                <td>
                  <strong>{$image.title|escape:'html':'UTF-8'}</strong>
                  {if $image.url}
                    <br><a href="{$image.url|escape:'html':'UTF-8'}" target="_blank" rel="noopener" class="text-muted sr-url"><i class="icon-link"></i> {$image.url|truncate:60:'…'|escape:'html':'UTF-8'}</a>
                  {/if}
                  {if $image.lang_images}
                    <br><span class="label label-info">{l s='Con imágenes propias por idioma' mod='sliderresponsivo'}</span>
                  {/if}
                </td>
                <td class="center">
                  <a href="#" class="list-action-enable sr-toggle-status {if $image.active}action-enabled{else}action-disabled{/if}"
                     data-id="{$image.id_image|intval}"
                     title="{if $image.active}{l s='Activa' mod='sliderresponsivo'}{else}{l s='Desactivada' mod='sliderresponsivo'}{/if}">
                    <i class="{if $image.active}icon-check{else}icon-remove{/if}"></i>
                  </a>
                </td>
                <td class="text-right">
                  <div class="btn-group-action">
                    <div class="btn-group pull-right">
                      <a href="#" class="btn btn-default sr-edit" data-id="{$image.id_image|intval}">
                        <i class="icon-pencil"></i> {l s='Modificar' mod='sliderresponsivo'}
                      </a>
                      <button class="btn btn-default dropdown-toggle" data-toggle="dropdown" type="button">
                        <i class="icon-caret-down"></i>&nbsp;
                      </button>
                      <ul class="dropdown-menu">
                        <li>
                          <a href="{$sr_url|escape:'html':'UTF-8'}&amp;deleteImage=1&amp;id_image={$image.id_image|intval}" class="sr-delete">
                            <i class="icon-trash"></i> {l s='Eliminar' mod='sliderresponsivo'}
                          </a>
                        </li>
                      </ul>
                    </div>
                  </div>
                </td>
              </tr>
            {/foreach}
          </tbody>
        </table>
      </div>
    {/if}
    <div class="panel-footer">
      <a href="#" class="btn btn-default pull-right" id="sr-add-bottom">
        <i class="process-icon-new"></i> {l s='Añadir nueva imagen' mod='sliderresponsivo'}
      </a>
    </div>
  </div>

  {* ------------------------------------------------------------ formulario *}
  <form id="sr-form" class="defaultForm form-horizontal" action="{$sr_url|escape:'html':'UTF-8'}" method="post" enctype="multipart/form-data" style="display:none" novalidate>
    <input type="hidden" name="submitImage" value="1">
    <input type="hidden" name="id_image" id="sr-id" value="0">
    <input type="hidden" name="srtoken" value="{$sr_token|escape:'html':'UTF-8'}">

    <div class="panel">
      <div class="panel-heading">
        <i class="icon-picture"></i> <span id="sr-form-title">{l s='Añadir nueva imagen' mod='sliderresponsivo'}</span>
      </div>
      <div class="form-wrapper">

        {* imágenes predeterminadas *}
        {foreach from=['desktop', 'mobile'] item=type}
          <div class="form-group">
            <label class="control-label col-lg-3{if $type == 'desktop'} required{/if}">
              {if $type == 'desktop'}{l s='Imagen de escritorio' mod='sliderresponsivo'}{else}{l s='Imagen de móvil' mod='sliderresponsivo'}{/if}
            </label>
            <div class="col-lg-9">
              <div class="sr-drop" data-target="sr-file-{$type}">
                <input type="file" name="{$type}_image" id="sr-file-{$type}" class="sr-file" accept="image/jpeg,image/png,image/gif,image/webp" data-preview="sr-prev-{$type}">
                <img id="sr-prev-{$type}" class="sr-preview" src="" alt="" style="display:none">
                <span class="sr-drop__text">
                  <i class="icon-cloud-upload"></i>
                  {l s='Arrastra la imagen aquí o haz clic para elegirla' mod='sliderresponsivo'}
                </span>
              </div>
              <p class="help-block">
                {if $type == 'desktop'}
                  {l s='Tamaño recomendado:' mod='sliderresponsivo'} {$sr_size_desktop|escape:'html':'UTF-8'}.
                {else}
                  {l s='Tamaño recomendado:' mod='sliderresponsivo'} {$sr_size_mobile|escape:'html':'UTF-8'}. {l s='Opcional: si no subes ninguna, en el móvil se verá la de escritorio.' mod='sliderresponsivo'}
                {/if}
                {l s='JPG, PNG, GIF o WebP, hasta' mod='sliderresponsivo'} {$sr_max_size|escape:'html':'UTF-8'}.
                <span class="sr-edit-only">{l s='Déjalo vacío para conservar la actual.' mod='sliderresponsivo'}</span>
              </p>
            </div>
          </div>
        {/foreach}

        {* enlace *}
        <div class="form-group">
          <label class="control-label col-lg-3" for="sr-url">{l s='Enlace' mod='sliderresponsivo'}</label>
          <div class="col-lg-9">
            <input type="text" name="url" id="sr-url" class="form-control" placeholder="https://… o /categoria">
            <p class="help-block">{l s='Opcional. Una dirección completa o una ruta de la tienda que empiece por /. Las de otras webs se abren en otra pestaña.' mod='sliderresponsivo'}</p>
          </div>
        </div>

        {* textos por idioma, como los campos nativos de PrestaShop *}
        {foreach from=$sr_text_fields item=field}
          <div class="form-group">
            <label class="control-label col-lg-3{if $field.name == 'title'} required{/if}">{$field.label|escape:'html':'UTF-8'}</label>
            <div class="col-lg-9">
              <div class="form-group">
                {foreach from=$sr_languages item=language}
                  <div class="translatable-field sr-lang-field lang-{$language.id_lang|intval}" data-lang="{$language.id_lang|intval}" {if $language.id_lang != $sr_default_lang}style="display:none"{/if}>
                    <div class="col-lg-{if $sr_languages|count > 1}10{else}12{/if}">
                      {if $field.type == 'textarea'}
                        <textarea name="{$field.name|escape:'html':'UTF-8'}_{$language.id_lang|intval}" id="sr-{$field.name|escape:'html':'UTF-8'}-{$language.id_lang|intval}" class="form-control" rows="3"></textarea>
                      {else}
                        <input type="text" name="{$field.name|escape:'html':'UTF-8'}_{$language.id_lang|intval}" id="sr-{$field.name|escape:'html':'UTF-8'}-{$language.id_lang|intval}" class="form-control" maxlength="255">
                      {/if}
                    </div>
                    {if $sr_languages|count > 1}
                      <div class="col-lg-2">
                        <button type="button" class="btn btn-default dropdown-toggle" tabindex="-1" data-toggle="dropdown">
                          {$language.iso_code|escape:'html':'UTF-8'} <i class="icon-caret-down"></i>
                        </button>
                        <ul class="dropdown-menu">
                          {foreach from=$sr_languages item=l}
                            <li><a href="#" class="sr-lang-switch" data-lang="{$l.id_lang|intval}" tabindex="-1">{$l.name|escape:'html':'UTF-8'}</a></li>
                          {/foreach}
                        </ul>
                      </div>
                    {/if}
                  </div>
                {/foreach}
              </div>
              <p class="help-block">{$field.help|escape:'html':'UTF-8'}</p>
            </div>
          </div>
        {/foreach}

        {* imágenes propias por idioma *}
        {if $sr_languages|count > 1}
          <div class="form-group">
            <label class="control-label col-lg-3">{l s='Imágenes por idioma' mod='sliderresponsivo'}</label>
            <div class="col-lg-9">
              <p class="help-block sr-help-top">{l s='Opcional: por ejemplo, un banner con texto traducido. Si no subes nada, se usan las imágenes de arriba.' mod='sliderresponsivo'}</p>
              <ul class="nav nav-tabs">
                {foreach from=$sr_languages item=language name=lt}
                  <li class="{if $language.id_lang == $sr_default_lang}active{/if}">
                    <a href="#sr-langimg-{$language.id_lang|intval}" data-toggle="tab">
                      <img src="{$language.flag|escape:'html':'UTF-8'}" alt="" width="16" height="11"> {$language.name|escape:'html':'UTF-8'}
                    </a>
                  </li>
                {/foreach}
              </ul>
              <div class="tab-content panel sr-lang-panel">
                {foreach from=$sr_languages item=language}
                  <div class="tab-pane{if $language.id_lang == $sr_default_lang} active{/if}" id="sr-langimg-{$language.id_lang|intval}">
                    <div class="row">
                      {foreach from=['desktop', 'mobile'] item=type}
                        <div class="col-md-6">
                          <p><strong>{if $type == 'desktop'}{l s='Escritorio' mod='sliderresponsivo'}{else}{l s='Móvil' mod='sliderresponsivo'}{/if}</strong></p>
                          <div class="sr-drop sr-drop--small">
                            <input type="file" name="{$type}_image_{$language.id_lang|intval}" class="sr-file" accept="image/jpeg,image/png,image/gif,image/webp" data-preview="sr-prev-{$type}-{$language.id_lang|intval}">
                            <img id="sr-prev-{$type}-{$language.id_lang|intval}" class="sr-preview" src="" alt="" style="display:none">
                            <span class="sr-drop__text"><i class="icon-cloud-upload"></i> {l s='Elegir imagen' mod='sliderresponsivo'}</span>
                          </div>
                          <div class="checkbox sr-remove" id="sr-remove-{$type}-{$language.id_lang|intval}" style="display:none">
                            <label>
                              <input type="checkbox" name="remove_{$type}_image_{$language.id_lang|intval}" value="1">
                              {l s='Quitar y usar la predeterminada' mod='sliderresponsivo'}
                            </label>
                          </div>
                        </div>
                      {/foreach}
                    </div>
                  </div>
                {/foreach}
              </div>
            </div>
          </div>
        {/if}

        {* activa *}
        <div class="form-group">
          <label class="control-label col-lg-3">{l s='Activa' mod='sliderresponsivo'}</label>
          <div class="col-lg-9">
            <span class="switch prestashop-switch fixed-width-lg">
              <input type="radio" name="active" id="sr-active_on" value="1" checked="checked">
              <label for="sr-active_on">{l s='Sí' mod='sliderresponsivo'}</label>
              <input type="radio" name="active" id="sr-active_off" value="0">
              <label for="sr-active_off">{l s='No' mod='sliderresponsivo'}</label>
              <a class="slide-button btn"></a>
            </span>
          </div>
        </div>
      </div>

      <div class="panel-footer">
        <button type="submit" class="btn btn-default pull-right" id="sr-save">
          <i class="process-icon-save"></i> {l s='Guardar' mod='sliderresponsivo'}
        </button>
        <a href="#" class="btn btn-default" id="sr-cancel">
          <i class="process-icon-cancel"></i> {l s='Cancelar' mod='sliderresponsivo'}
        </a>
      </div>
    </div>
  </form>
</div>
