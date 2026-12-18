<?php

/**
 * m4p_homecategories
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__DIR__) . '/classes/M4pHomecategoriesSeed.php';

/**
 * The section title and the link text become settings per language, starting from the texts shown so far;
 * the settings of the 1.x sections left behind are deleted.
 */
function upgrade_module_2_1_0($module): bool
{
    foreach (['BIG', 'SMALL'] as $size) {
        foreach (range(1, 4) as $i) {
            Configuration::deleteByName("M4P_HC_{$size}_{$i}_ID");
            Configuration::deleteByName("M4P_HC_{$size}_{$i}_ICON");
        }
    }

    return M4pHomecategoriesSeed::run();
}
