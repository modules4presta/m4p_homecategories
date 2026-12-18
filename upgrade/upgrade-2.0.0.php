<?php

/**
 * m4p_homecategories
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

/**
 * Moves the settings of a 1.x installation to the current section layout and registers the stylesheet
 * hook; settings the section no longer uses are deleted.
 */
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_2_0_0($module): bool
{
    Configuration::updateValue('M4P_HC_PARENT', (int) Configuration::get('PS_HOME_CATEGORY'));
    foreach (['BIG', 'SMALL'] as $size) {
        foreach (range(1, 4) as $i) {
            Configuration::deleteByName("M4P_HC_{$size}_{$i}_ID");
            Configuration::deleteByName("M4P_HC_{$size}_{$i}_ICON");
        }
    }
    $module->registerHook('actionFrontControllerSetMedia');

    return true;
}
