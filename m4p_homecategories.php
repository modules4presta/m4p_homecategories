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

require_once __DIR__ . '/classes/M4pHomecategoriesSeed.php';

class M4p_Homecategories extends Module
{
    private const CONFIG_PARENT = 'M4P_HC_PARENT';
    private const CONFIG_HIDDEN = 'M4P_HC_HIDDEN';
    private const TEXT_KEYS = ['M4P_HC_TITLE', 'M4P_HC_LINK_TEXT'];
    /** Thumbnails are drawn at 88 px; 160 px keeps them sharp on 2x screens. */
    private const THUMBNAIL_MIN_WIDTH = 160;
    private const PAGE_ID = 'm4p-homecategories';
    private const SUBMIT = 'submitM4pHomecategories';
    private const CORE_MODULE = 'm4p_core';

    public function __construct()
    {
        $this->name = 'm4p_homecategories';
        $this->tab = 'front_office_features';
        $this->version = '2.1.0';
        $this->author = 'Modules4Presta';
        $this->need_instance = 0;
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->trans('Home catalogue', [], 'Modules.M4phomecategories.Admin');
        $this->description = $this->trans('Shows the catalogue departments with a thumbnail, subcategories and product count on the home page.', [], 'Modules.M4phomecategories.Admin');
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => _PS_VERSION_];
    }

    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }

    public function install(): bool
    {
        return parent::install()
            && $this->registerHook(['displayHome', 'actionFrontControllerSetMedia'])
            && Configuration::updateValue(self::CONFIG_PARENT, (int) Configuration::get('PS_HOME_CATEGORY'))
            && M4pHomecategoriesSeed::run();
    }

    public function uninstall(): bool
    {
        foreach (array_merge([self::CONFIG_PARENT, self::CONFIG_HIDDEN], self::TEXT_KEYS) as $key) {
            Configuration::deleteByName($key);
        }

        return parent::uninstall();
    }

    public function getContent(): string
    {
        $alerts = [];
        if (Tools::isSubmit(self::SUBMIT)) {
            $error = $this->saveSettings();
            if ($error === '') {
                Tools::redirectAdmin($this->adminUrl(['saved' => 1]));
            }
            $alerts[] = ['type' => 'danger', 'text' => $error];
        }
        if (Tools::getValue('saved')) {
            $alerts[] = ['type' => 'success', 'text' => $this->trans('Settings saved.', [], 'Modules.M4phomecategories.Admin')];
        }

        $controller = $this->context->controller;
        $controller->addCSS($this->_path . 'views/css/m4p-admin.css?v=' . filemtime(__DIR__ . '/views/css/m4p-admin.css'), 'all');
        $controller->addCSS($this->_path . 'views/css/back.css?v=' . filemtime(__DIR__ . '/views/css/back.css'), 'all');
        $controller->addJS($this->_path . 'views/js/m4p-admin.js?v=' . filemtime(__DIR__ . '/views/js/m4p-admin.js'));
        $controller->addJS($this->_path . 'views/js/back.js?v=' . filemtime(__DIR__ . '/views/js/back.js'));
        $this->context->smarty->assign('m4p_page', $this->adminPage($alerts));

        return $this->context->smarty->fetch(__DIR__ . '/views/templates/admin/m4p-admin/page.tpl');
    }

    private function adminUrl(array $params = []): string
    {
        return $this->context->link->getAdminLink('AdminModules', true, [], array_merge(['configure' => $this->name], $params));
    }

    /** @return string the error to show, empty when everything was saved */
    private function saveSettings(): string
    {
        $parentId = (int) Tools::getValue(self::CONFIG_PARENT);
        if (!Validate::isLoadedObject(new Category($parentId))) {
            return $this->trans('Choose a category from the list.', [], 'Modules.M4phomecategories.Admin');
        }

        foreach (self::TEXT_KEYS as $key) {
            $values = [];
            foreach (Language::getIDs(false) as $idLang) {
                $values[(int) $idLang] = trim((string) Tools::getValue($key . '_' . $idLang));
            }
            Configuration::updateValue($key, $values);
        }
        // The tree belongs to the parent it was shown for: a new parent starts with everything ticked. Without the
        // marker after the tree (a cut-off post) the choice stays as it was.
        if ($parentId !== $this->parentId()) {
            Configuration::updateValue(self::CONFIG_HIDDEN, '');
        } elseif (Tools::getIsset('M4P_HC_TREE')) {
            $shown = array_map('intval', array_keys(array_filter((array) Tools::getValue('M4P_HC_SHOW', []))));
            Configuration::updateValue(self::CONFIG_HIDDEN, implode(',', array_diff($this->treeIds($parentId), $shown)));
        }
        Configuration::updateValue(self::CONFIG_PARENT, $parentId);

        return '';
    }

    private function parentId(): int
    {
        return (int) Configuration::get(self::CONFIG_PARENT) ?: (int) Configuration::get('PS_HOME_CATEGORY');
    }

    /** @return int[] */
    private function hiddenIds(): array
    {
        return array_map('intval', array_filter(explode(',', (string) Configuration::get(self::CONFIG_HIDDEN))));
    }

    /** @return int[] the departments under the parent and their subcategories */
    private function treeIds(int $parentId): array
    {
        $ids = [];
        foreach ($this->tree($parentId) as $department) {
            $ids[] = $department['id'];
            foreach ($department['children'] as $child) {
                $ids[] = $child['id'];
            }
        }

        return $ids;
    }

    /**
     * Active departments under the parent with their active subcategories, in the order of the category tree.
     *
     * @return array<int, array{id: int, name: string, link_rewrite: string, children: array<int, array{id: int, name: string, link_rewrite: string}>}>
     */
    private function tree(int $parentId): array
    {
        $langId = (int) $this->context->language->id;
        $node = static function (array $row): array {
            return ['id' => (int) $row['id_category'], 'name' => (string) $row['name'], 'link_rewrite' => (string) $row['link_rewrite']];
        };

        return array_map(static function (array $row) use ($node, $langId): array {
            return $node($row) + ['children' => array_map($node, Category::getChildren((int) $row['id_category'], $langId, true))];
        }, Category::getChildren($parentId, $langId, true));
    }

    /** @return array<int, string> */
    private function langValues(string $key): array
    {
        $values = [];
        foreach (Language::getIDs(false) as $idLang) {
            $values[(int) $idLang] = $this->text($key, (int) $idLang);
        }

        return $values;
    }

    /** The saved text; the starting one until the 2.1.0 upgrade has saved the texts. */
    private function text(string $key, int $idLang): string
    {
        if (!Configuration::hasKey($key, $idLang)) {
            return M4pHomecategoriesSeed::text($key, (string) Language::getIsoById($idLang));
        }

        return trim((string) Configuration::get($key, $idLang));
    }

    private function adminPage(array $alerts): array
    {
        $languages = [];
        foreach (Language::getLanguages(false) as $language) {
            $languages[] = ['id' => (int) $language['id_lang'], 'iso' => (string) $language['iso_code'], 'name' => (string) $language['name']];
        }
        $enabled = Module::isEnabled($this->name);
        $repository = 'https://github.com/modules4presta/' . $this->name;
        $domain = 'Modules.M4phomecategories.Admin';

        return [
            'id' => self::PAGE_ID,
            'action' => $this->adminUrl(),
            'submit_name' => self::SUBMIT,
            'lang_id' => (int) $this->context->language->id,
            'languages' => $languages,
            'header' => [
                'logo' => $this->_path . 'views/img/brand/m4p-free.svg',
                'mark' => 'HC',
                'name' => $this->displayName,
                'purpose' => $this->trans('The catalogue departments with a photo and their subcategories on the home page.', [], 'Modules.M4phomecategories.Admin'),
                'version' => $this->version,
                'enabled' => $enabled,
                'status' => $enabled ? $this->trans('Enabled', [], 'Modules.M4phomecategories.Admin') : $this->trans('Disabled', [], 'Modules.M4phomecategories.Admin'),
                'update' => $this->updateState(),
                'links' => [
                    ['label' => $this->trans('Documentation', [], 'Modules.M4phomecategories.Admin'), 'url' => $repository . '#readme'],
                    ['label' => $this->trans('Changes', [], 'Modules.M4phomecategories.Admin'), 'url' => $repository . '/blob/main/CHANGELOG.md'],
                    ['label' => $this->trans('Help', [], 'Modules.M4phomecategories.Admin'), 'url' => $repository . '/issues'],
                ],
            ],
            'tiles' => $this->stateTiles(),
            'alerts' => $alerts,
            'tabs' => [
                ['id' => 'departments', 'label' => $this->trans('Departments', [], 'Modules.M4phomecategories.Admin'), 'cards' => $this->departmentCards()],
                ['id' => 'heading', 'label' => $this->trans('Heading', [], 'Modules.M4phomecategories.Admin'), 'cards' => [[
                    'title' => $this->trans('Section heading', [], 'Modules.M4phomecategories.Admin'),
                    'fields' => [
                        [
                            'type' => 'ml_text', 'name' => 'M4P_HC_TITLE', 'value' => $this->formTexts('M4P_HC_TITLE'),
                            'label' => $this->trans('Title', [], 'Modules.M4phomecategories.Admin'),
                            'help' => $this->trans('Empty: the section has no title.', [], 'Modules.M4phomecategories.Admin'),
                        ],
                        [
                            'type' => 'ml_text', 'name' => 'M4P_HC_LINK_TEXT', 'value' => $this->formTexts('M4P_HC_LINK_TEXT'),
                            'label' => $this->trans('Text of the link to the whole catalogue', [], 'Modules.M4phomecategories.Admin'),
                            'help' => $this->trans('The link leads to the parent category. Empty: no link.', [], 'Modules.M4phomecategories.Admin'),
                        ],
                    ],
                ]]],
            ],
            'i18n' => [
                'state' => $this->trans('Module state', [], 'Modules.M4phomecategories.Admin'),
                'tasks' => $this->trans('Settings', [], 'Modules.M4phomecategories.Admin'),
                'changed' => $this->trans('Changed fields: %count%', [], 'Modules.M4phomecategories.Admin'),
                'saving' => $this->trans('Saving…', [], 'Modules.M4phomecategories.Admin'),
                'discard' => $this->trans('Discard changes', [], 'Modules.M4phomecategories.Admin'),
                'save' => $this->trans('Save changes', [], 'Modules.M4phomecategories.Admin'),
                'select_all' => $this->trans('Select all', [], 'Modules.M4phomecategories.Admin'),
                'selected' => $this->trans('Selected %checked% of %total%', [], 'Modules.M4phomecategories.Admin'),
                'field_language' => $this->trans('Field language', [], 'Modules.M4phomecategories.Admin'),
                'filled' => $this->trans('Filled in', [], 'Modules.M4phomecategories.Admin'),
                'empty' => $this->trans('Empty', [], 'Modules.M4phomecategories.Admin'),
                'empty_languages' => $this->trans('Empty languages: %count%', [], 'Modules.M4phomecategories.Admin'),
                'on' => $this->trans('Yes', [], 'Modules.M4phomecategories.Admin'),
                'off' => $this->trans('No', [], 'Modules.M4phomecategories.Admin'),
            ],
        ];
    }

    /** Posted texts after a failed save, otherwise the saved ones. */
    private function formTexts(string $key): array
    {
        if (!Tools::isSubmit(self::SUBMIT)) {
            return $this->langValues($key);
        }
        $values = [];
        foreach (Language::getIDs(false) as $idLang) {
            $values[(int) $idLang] = (string) Tools::getValue($key . '_' . $idLang);
        }

        return $values;
    }

    /** @return array<int, array<string, mixed>> */
    private function departmentCards(): array
    {
        $langId = (int) $this->context->language->id;
        $parentId = $this->parentId();
        $options = array_map(static function (array $category): array {
            return ['value' => (string) (int) $category['id_category'], 'label' => (string) $category['name']];
        }, Category::getSimpleCategories($langId));
        $tree = $this->tree($parentId);
        $departments = $tree === []
            ? [[
                'type' => 'html',
                'html' => '<p class="m4p-help">' . htmlspecialchars($this->trans('The chosen category has no active subcategories, so the section is not shown.', [], 'Modules.M4phomecategories.Admin'), ENT_QUOTES, 'UTF-8') . '</p>',
            ]]
            : [['type' => 'html', 'html' => $this->treeHtml($tree)]];

        return [
            [
                'title' => $this->trans('Where the departments come from', [], 'Modules.M4phomecategories.Admin'),
                'fields' => [[
                    'type' => 'select', 'name' => self::CONFIG_PARENT, 'value' => (string) $parentId, 'options' => $options,
                    'label' => $this->trans('Parent category', [], 'Modules.M4phomecategories.Admin'),
                    'help' => $this->trans('Its subcategories are the departments, in the order of the category tree. Usually the home category. After a change of the category the list below shows after saving.', [], 'Modules.M4phomecategories.Admin'),
                ]],
            ],
            [
                'title' => $this->trans('Departments and subcategories on the home page', [], 'Modules.M4phomecategories.Admin'),
                'fields' => $departments,
            ],
        ];
    }

    private function treeHtml(array $tree): string
    {
        $hidden = $this->hiddenIds();
        $checked = static function (array $node) use ($hidden): array {
            return ['id' => $node['id'], 'name' => $node['name'], 'checked' => !in_array($node['id'], $hidden, true)];
        };
        $this->context->smarty->assign('m4p_hc_tree', [
            'departments' => array_map(static function (array $department) use ($checked): array {
                return $checked($department) + ['children' => array_map($checked, $department['children'])];
            }, $tree),
            'i18n' => [
                'label' => $this->trans('Departments and subcategories on the home page', [], 'Modules.M4phomecategories.Admin'),
                'count' => $this->trans('Subcategories: %checked% of %total%', [], 'Modules.M4phomecategories.Admin'),
                'no_subs' => $this->trans('No subcategories', [], 'Modules.M4phomecategories.Admin'),
                'help' => $this->trans('An unticked department leaves the page with its subcategories. A new category shows on the page until it is unticked here.', [], 'Modules.M4phomecategories.Admin'),
            ],
        ]);

        return $this->context->smarty->fetch(__DIR__ . '/views/templates/admin/tree.tpl');
    }

    /**
     * Update line of the header from m4p_core's update check; null hides it when m4p_core is not there.
     *
     * @return array{type: string, label: string, url: string}|null
     */
    private function updateState(): ?array
    {
        if (!Module::isEnabled(self::CORE_MODULE)) {
            return null;
        }
        Module::getInstanceByName(self::CORE_MODULE);
        if (!class_exists('M4pCoreUpdates')) {
            return null;
        }
        foreach (M4pCoreUpdates::components() as $row) {
            if ($row['theme'] || $row['name'] !== $this->name) {
                continue;
            }
            if ($row['state'] === M4pCoreUpdates::STATE_UPDATE) {
                return ['type' => 'info', 'label' => $this->trans('Version %version% available', ['%version%' => $row['available']], 'Modules.M4phomecategories.Admin'), 'url' => (string) $row['url']];
            }
            if ($row['state'] === M4pCoreUpdates::STATE_CURRENT) {
                return ['type' => 'success', 'label' => $this->trans('Up to date', [], 'Modules.M4phomecategories.Admin'), 'url' => ''];
            }
        }

        return ['type' => 'neutral', 'label' => $this->trans('Updates: not checked', [], 'Modules.M4phomecategories.Admin'), 'url' => ''];
    }

    /** @return array<int, array<string, mixed>> */
    private function stateTiles(): array
    {
        $langId = (int) $this->context->language->id;
        $parent = new Category($this->parentId(), $langId);
        $hidden = $this->hiddenIds();
        $all = Category::getChildren($this->parentId(), $langId, true);
        $shown = array_values(array_filter($all, static function (array $row) use ($hidden): bool {
            return !in_array((int) $row['id_category'], $hidden, true);
        }));
        $withoutPhoto = count(array_filter($shown, function (array $row): bool {
            return $this->imageName((int) $row['id_category']) === '';
        }));
        $info = $this->trans('Information', [], 'Modules.M4phomecategories.Admin');
        $count = count($shown);
        $subsTotal = 0;
        $subsShown = 0;
        foreach ($this->tree($this->parentId()) as $department) {
            if (in_array($department['id'], $hidden, true)) {
                continue;
            }
            foreach ($department['children'] as $child) {
                ++$subsTotal;
                $subsShown += in_array($child['id'], $hidden, true) ? 0 : 1;
            }
        }

        return [
            [
                'label' => $this->trans('Section on the home page', [], 'Modules.M4phomecategories.Admin'),
                'value' => $count ? $this->trans('Shown', [], 'Modules.M4phomecategories.Admin') : $this->trans('Hidden', [], 'Modules.M4phomecategories.Admin'),
                'note' => Validate::isLoadedObject($parent) ? $this->trans('Category: %name%', ['%name%' => $parent->name], 'Modules.M4phomecategories.Admin') : '',
                'state' => $count ? 'ok' : 'warning',
                'state_label' => $count ? $this->trans('Fine', [], 'Modules.M4phomecategories.Admin') : $this->trans('The section is not shown', [], 'Modules.M4phomecategories.Admin'),
            ],
            [
                'label' => $this->trans('Departments', [], 'Modules.M4phomecategories.Admin'), 'value' => $count,
                'suffix' => $this->trans('of %total%', ['%total%' => count($all)], 'Modules.M4phomecategories.Admin'),
                'note' => $subsTotal ? $this->trans('Subcategories: %checked% of %total%', ['%checked%' => $subsShown, '%total%' => $subsTotal], 'Modules.M4phomecategories.Admin') : '',
                'state' => $count ? 'ok' : 'empty', 'state_label' => $info,
            ],
            [
                'label' => $this->trans('Department photos', [], 'Modules.M4phomecategories.Admin'),
                'value' => $count - $withoutPhoto,
                'suffix' => $this->trans('of %total%', ['%total%' => $count], 'Modules.M4phomecategories.Admin'),
                'note' => $withoutPhoto ? $this->trans('Add the photo in the category', [], 'Modules.M4phomecategories.Admin') : '',
                'url' => $withoutPhoto ? $this->context->link->getAdminLink('AdminCategories') : '',
                'state' => $withoutPhoto ? 'warning' : ($count ? 'ok' : 'empty'),
                'state_label' => $withoutPhoto ? $this->trans('Departments without a photo: %count%', ['%count%' => $withoutPhoto], 'Modules.M4phomecategories.Admin') : $info,
            ],
        ];
    }

    /** The category photo file shown as the thumbnail: the category thumbnail, else the category image. */
    private function imageName(int $id): string
    {
        foreach ([$id . '_thumb', (string) $id] as $name) {
            if (file_exists(_PS_CAT_IMG_DIR_ . $name . '.jpg')) {
                return $name;
            }
        }

        return '';
    }

    public function hookActionFrontControllerSetMedia(): void
    {
        if (($this->context->controller->php_self ?? '') !== 'index') {
            return;
        }
        $base = 'modules/' . $this->name . '/views/';
        $this->context->controller->registerStylesheet('m4p-homecategories', $base . 'css/front.css', [
            'media' => 'all', 'priority' => 150, 'version' => (string) filemtime(__DIR__ . '/views/css/front.css'),
        ]);
    }

    /**
     * The smallest square-ish category image type at least THUMBNAIL_MIN_WIDTH wide, else the largest one;
     * types differ between themes, so none is named here.
     */
    private function thumbnailType(): string
    {
        $types = array_filter(ImageType::getImagesTypes('categories'), static function (array $type): bool {
            return (int) $type['height'] * 2 >= (int) $type['width'];
        });
        usort($types, static function (array $a, array $b): int {
            return (int) $a['width'] <=> (int) $b['width'];
        });
        foreach ($types as $type) {
            if ((int) $type['width'] >= self::THUMBNAIL_MIN_WIDTH) {
                return (string) $type['name'];
            }
        }

        return $types === [] ? ImageType::getFormattedName('small') : (string) end($types)['name'];
    }

    public function hookDisplayHome(): string
    {
        $parentId = $this->parentId();
        $departments = $this->getDepartments($parentId);
        if ($departments === []) {
            return '';
        }
        $langId = (int) $this->context->language->id;

        $this->context->smarty->assign([
            'm4p_hc_departments' => $departments,
            'm4p_hc_title' => $this->text('M4P_HC_TITLE', $langId),
            'm4p_hc_link_text' => $this->text('M4P_HC_LINK_TEXT', $langId),
            'm4p_hc_all_link' => $this->context->link->getCategoryLink($parentId),
        ]);

        return $this->display(__FILE__, 'views/templates/hook/categories.tpl');
    }

    /**
     * Active children of the parent with their own active children, thumbnail and product count.
     *
     * @return array<int, array<string, mixed>>
     */
    private function getDepartments(int $parentId): array
    {
        $langId = (int) $this->context->language->id;
        $link = $this->context->link;
        $counts = $this->getProductCounts($parentId);
        $departments = [];
        $thumbnailType = $this->thumbnailType();
        $webp = in_array('webp', explode(',', (string) Configuration::get('PS_IMAGE_FORMAT')), true);
        $makeSizes = Module::isEnabled('m4p_core') && Module::getInstanceByName('m4p_core') && class_exists('M4pCoreCategoryImage');

        $hidden = $this->hiddenIds();

        foreach (Category::getChildren($parentId, $langId, true) as $row) {
            $id = (int) $row['id_category'];
            if (in_array($id, $hidden, true)) {
                continue;
            }
            $image = '';
            $imageWebp = '';
            $name = $this->imageName($id);
            if ($name !== '') {
                if ($makeSizes) {
                    M4pCoreCategoryImage::ensure($name, $thumbnailType);
                }
                $image = $link->getCatImageLink($row['link_rewrite'], $name, $thumbnailType);
                if ($webp && file_exists(_PS_CAT_IMG_DIR_ . $name . '-' . $thumbnailType . '.webp')) {
                    $imageWebp = $link->getCatImageLink($row['link_rewrite'], $name, $thumbnailType, 'webp');
                }
            }
            $children = array_filter(Category::getChildren($id, $langId, true), static function (array $child) use ($hidden): bool {
                return !in_array((int) $child['id_category'], $hidden, true);
            });
            $departments[] = [
                'id' => $id,
                'name' => $row['name'],
                'link' => $link->getCategoryLink($id, $row['link_rewrite']),
                'image' => $image,
                'image_webp' => $imageWebp,
                'count_label' => $this->countLabel($counts[$id] ?? 0),
                'children' => array_map(
                    fn (array $child): array => [
                        'name' => $child['name'],
                        'link' => $link->getCategoryLink((int) $child['id_category'], $child['link_rewrite']),
                    ],
                    $children,
                ),
            ];
        }

        return $departments;
    }

    /** "1 produkt", "3 produkty", "5 produktów" – the Polish plural forms; English uses the first two. */
    private function countLabel(int $count): string
    {
        $params = ['%count%' => $count];
        $domain = 'Modules.M4phomecategories.Shop';
        if ($count === 1) {
            return $this->trans('%count% product', $params, $domain);
        }
        $few = in_array($count % 10, [2, 3, 4], true) && !in_array($count % 100, [12, 13, 14], true);

        return $few
            ? $this->trans('%count% products', $params, $domain)
            : $this->trans('%count% products, many', $params, $domain);
    }

    /**
     * Active, visible products per child of the parent, counted once across its whole subtree.
     *
     * @return array<int, int>
     */
    private function getProductCounts(int $parentId): array
    {
        $shopId = (int) $this->context->shop->id;
        $rows = Db::getInstance()->executeS(
            'SELECT top.id_category, COUNT(DISTINCT ps.id_product) AS total
            FROM ' . _DB_PREFIX_ . 'category top
            JOIN ' . _DB_PREFIX_ . 'category c ON c.nleft >= top.nleft AND c.nright <= top.nright
            JOIN ' . _DB_PREFIX_ . 'category_product cp ON cp.id_category = c.id_category
            JOIN ' . _DB_PREFIX_ . 'product_shop ps ON ps.id_product = cp.id_product AND ps.id_shop = ' . $shopId . '
            WHERE top.id_parent = ' . $parentId . ' AND ps.active = 1 AND ps.visibility IN (\'both\', \'catalog\')
            GROUP BY top.id_category',
        );

        $counts = [];
        foreach ((array) $rows as $row) {
            $counts[(int) $row['id_category']] = (int) $row['total'];
        }

        return $counts;
    }
}
