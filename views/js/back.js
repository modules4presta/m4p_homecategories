/**
 * m4p_homecategories
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

/** Department tree: the count of ticked subcategories next to each department and the state of its list. */
(function () {
  'use strict';

  function all(selector, root) {
    return Array.prototype.slice.call(root.querySelectorAll(selector));
  }

  function init(tree) {
    var template = tree.getAttribute('data-i18n-count') || '';

    function sync() {
      all('[data-m4p-hc-dept]', tree).forEach(function (dept) {
        var subs = all('[data-m4p-hc-sub-box]', dept);
        var shown = dept.querySelector('[data-m4p-hc-dept-box]').checked;
        dept.classList.toggle('is-off', !shown);
        if (!subs.length) {
          return;
        }
        var checked = subs.filter(function (box) { return box.checked; }).length;
        dept.querySelector('[data-m4p-hc-count]').textContent = template.split('%checked%').join(String(checked)).split('%total%').join(String(subs.length));
      });
    }

    tree.addEventListener('change', sync);
    var root = tree.closest('.m4p-admin');
    var discard = root && root.querySelector('[data-m4p-discard]');
    if (discard) {
      discard.addEventListener('click', function () { window.setTimeout(sync, 0); });
    }
    sync();
  }

  function boot() {
    all('[data-m4p-hc-tree]', document).forEach(init);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
