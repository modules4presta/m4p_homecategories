{**
 * m4p_homecategories
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}
<div class="m4p-field m4p-field--wide m4p-hc-tree" data-m4p-field data-m4p-hc-tree
  data-i18n-count="{$m4p_hc_tree.i18n.count|escape:'html':'UTF-8'}">
  <span class="m4p-sr" id="m4p-hc-tree-label">{$m4p_hc_tree.i18n.label|escape:'html':'UTF-8'}</span>
  <ul class="m4p-hc-tree__list" aria-labelledby="m4p-hc-tree-label">
    {foreach $m4p_hc_tree.departments as $dept}
      <li class="m4p-hc-tree__dept" data-m4p-hc-dept>
        <div class="m4p-hc-tree__head">
          <label class="m4p-check m4p-hc-tree__name"><input class="m4p-check__input" type="checkbox" name="M4P_HC_SHOW[{$dept.id|intval}]" value="1"{if $dept.checked} checked{/if} data-m4p-hc-dept-box><span>{$dept.name|escape:'html':'UTF-8'}</span></label>
          <span class="m4p-hc-tree__count" data-m4p-hc-count>{if !$dept.children}{$m4p_hc_tree.i18n.no_subs|escape:'html':'UTF-8'}{/if}</span>
        </div>
        {if $dept.children}
          <ul class="m4p-hc-tree__subs" role="group" aria-label="{$dept.name|escape:'html':'UTF-8'}">
            {foreach $dept.children as $child}
              <li><label class="m4p-check"><input class="m4p-check__input" type="checkbox" name="M4P_HC_SHOW[{$child.id|intval}]" value="1"{if $child.checked} checked{/if} data-m4p-hc-sub-box><span>{$child.name|escape:'html':'UTF-8'}</span></label></li>
            {/foreach}
          </ul>
        {/if}
      </li>
    {/foreach}
  </ul>
  <input type="hidden" name="M4P_HC_TREE" value="1">
  <p class="m4p-help">{$m4p_hc_tree.i18n.help|escape:'html':'UTF-8'}</p>
</div>
