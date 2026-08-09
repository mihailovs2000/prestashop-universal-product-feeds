<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class UniversalFeedsProductFeedGenerator
{
    const GOOGLE_NAMESPACE = 'http://base.google.com/ns/1.0';

    private $module;
    private $context;
    private $feedKey;
    private $channel;
    private $language;
    private $currency;
    private $shopId;
    private $categoryMap;
    private $categoryCache = array();
    private $manufacturerCache = array();
    private $exported = 0;
    private $skipped = 0;

    public function __construct(UniversalFeeds $module, $feedKey)
    {
        $definition = $module->getFeedDefinition($feedKey);
        if (!is_array($definition)) {
            throw new InvalidArgumentException('Unsupported feed channel.');
        }

        $this->module = $module;
        $this->context = Context::getContext();
        $this->feedKey = $feedKey;
        $this->channel = $definition['format'];
        $this->shopId = isset($this->context->shop->id) ? (int) $this->context->shop->id : (int) Configuration::get('PS_SHOP_DEFAULT');
        $this->language = new Language((int) $module->getChannelConfig($feedKey, 'LANG', Configuration::get('PS_LANG_DEFAULT')));
        $this->currency = new Currency((int) $module->getChannelConfig($feedKey, 'CURRENCY', Configuration::get('PS_CURRENCY_DEFAULT')));
        $this->categoryMap = $module->parseCategoryMap();

        if (!Validate::isLoadedObject($this->language) || !Validate::isLoadedObject($this->currency)) {
            throw new RuntimeException('The feed language or currency is unavailable.');
        }
    }

    public function generate($targetPath)
    {
        if (!extension_loaded('xmlwriter')) {
            throw new RuntimeException('The XMLWriter PHP extension is required.');
        }

        $directory = dirname($targetPath);
        if (!is_dir($directory) && !@mkdir($directory, 0750, true)) {
            throw new RuntimeException('The feed cache directory could not be created.');
        }

        $temporaryPath = $targetPath . '.' . getmypid() . '.tmp';
        $writer = new XMLWriter();
        if (!$writer->openURI($temporaryPath)) {
            throw new RuntimeException('The temporary feed file could not be opened.');
        }

        $previousCurrency = $this->context->currency;
        $previousLanguage = $this->context->language;
        $this->context->currency = $this->currency;
        $this->context->language = $this->language;

        try {
            $writer->setIndent(true);
            $writer->setIndentString('  ');
            $writer->startDocument('1.0', 'UTF-8');

            if ($this->channel === 'google' || $this->channel === 'meta') {
                $this->writeRssFeed($writer);
            } else {
                $this->writeBalticFeed($writer);
            }

            $writer->endDocument();
            $writer->flush();

            if (!is_file($temporaryPath) || filesize($temporaryPath) < 100) {
                throw new RuntimeException('The generated feed is empty.');
            }
            $document = new DOMDocument();
            $document->preserveWhiteSpace = false;
            if (!@$document->load($temporaryPath, LIBXML_NONET | LIBXML_NOBLANKS)) {
                throw new RuntimeException('The generated feed is not valid XML.');
            }
            if (!@rename($temporaryPath, $targetPath)) {
                throw new RuntimeException('The generated feed could not replace the previous cache file.');
            }
            @chmod($targetPath, 0640);
        } catch (Throwable $exception) {
            $writer->flush();
            if (is_file($temporaryPath)) {
                @unlink($temporaryPath);
            }
            throw $exception;
        } finally {
            $this->context->currency = $previousCurrency;
            $this->context->language = $previousLanguage;
        }

        return array('exported' => $this->exported, 'skipped' => $this->skipped);
    }

    private function writeRssFeed(XMLWriter $writer)
    {
        $writer->startElement('rss');
        $writer->writeAttribute('version', '2.0');
        $writer->writeAttributeNS('xmlns', 'g', null, self::GOOGLE_NAMESPACE);
        $writer->startElement('channel');
        $writer->writeElement('title', $this->sanitize(Configuration::get('PS_SHOP_NAME')));
        $writer->writeElement('link', $this->getShopUrl());
        $writer->writeElement('description', $this->channel === 'google' ? 'Google Merchant Center product feed' : 'Meta/Facebook Catalog product feed');
        $languageCode = isset($this->language->language_code) && $this->language->language_code !== ''
            ? $this->language->language_code
            : $this->language->iso_code;
        $writer->writeElement('language', str_replace('_', '-', $languageCode));

        $this->forEachItem(function ($item) use ($writer) {
            if ($item['image_link'] === '') {
                ++$this->skipped;
                return;
            }

            $writer->startElement('item');
            $this->writeGoogleElement($writer, 'id', $item['id']);
            $this->writeGoogleElement($writer, 'title', $this->limit($item['title'], 150));
            $this->writeGoogleElement($writer, 'description', $this->limit($item['description'], 5000));
            $this->writeGoogleElement($writer, 'link', $item['link']);
            $this->writeGoogleElement($writer, 'image_link', $item['image_link']);
            foreach ($item['additional_images'] as $image) {
                $this->writeGoogleElement($writer, 'additional_image_link', $image);
            }
            $this->writeGoogleElement($writer, 'availability', $item['availability']);
            $this->writeGoogleElement($writer, 'condition', 'new');
            $this->writeGoogleElement($writer, 'price', $this->formatPrice($item['regular_price']));
            if ($item['sale_price'] < $item['regular_price'] - 0.005) {
                $this->writeGoogleElement($writer, 'sale_price', $this->formatPrice($item['sale_price']));
            }
            if ($item['brand'] !== '') {
                $this->writeGoogleElement($writer, 'brand', $item['brand']);
            }
            if ($item['gtin'] !== '') {
                $this->writeGoogleElement($writer, 'gtin', $item['gtin']);
            }
            if ($item['mpn'] !== '') {
                $this->writeGoogleElement($writer, 'mpn', $item['mpn']);
            }
            if ($item['gtin'] === '' && ($item['brand'] === '' || $item['mpn'] === '')) {
                $this->writeGoogleElement($writer, 'identifier_exists', 'no');
            }
            if ($item['item_group_id'] !== '') {
                $this->writeGoogleElement($writer, 'item_group_id', $item['item_group_id']);
            }
            if ($item['color'] !== '') {
                $this->writeGoogleElement($writer, 'color', $item['color']);
            }
            if ($item['size'] !== '') {
                $this->writeGoogleElement($writer, 'size', $item['size']);
            }
            if ($item['material'] !== '') {
                $this->writeGoogleElement($writer, 'material', $item['material']);
            }
            if ($item['category_full'] !== '') {
                $this->writeGoogleElement($writer, 'product_type', $item['category_full']);
                $this->writeGoogleElement($writer, 'custom_label_0', $item['category']);
            }
            $googleCategory = $this->getGoogleCategory($item['category_ids']);
            if ($googleCategory !== '') {
                $this->writeGoogleElement($writer, 'google_product_category', $googleCategory);
                if ($this->channel === 'meta') {
                    $this->writeGoogleElement($writer, 'fb_product_category', $googleCategory);
                }
            }
            if ($this->channel === 'meta') {
                $this->writeGoogleElement($writer, 'inventory', (string) $item['quantity']);
            }
            $this->writeShipping($writer);
            $writer->endElement();
            ++$this->exported;
        });

        $writer->endElement();
        $writer->endElement();
    }

    private function writeBalticFeed(XMLWriter $writer)
    {
        $writer->startElement('root');

        $this->forEachItem(function ($item) use ($writer) {
            $writer->startElement('item');
            $writer->writeElement('name', $this->limit($item['title'], 200));
            $writer->writeElement('link', $this->limit($item['link'], 500));
            if ($this->channel !== 'ceno') {
                $writer->writeElement('price', number_format($item['sale_price'], 2, '.', ''));
            }
            if ($item['image_link'] !== '' && $this->channel !== 'ceno') {
                $writer->writeElement('image', $this->limit($item['image_link'], 500));
            }
            if ($item['category_full'] !== '' && $this->channel !== 'ceno') {
                if ($this->channel === 'kurpirkt') {
                    $writer->writeElement('category', $this->limit($item['category'], 200));
                }
                $writer->writeElement('category_full', $this->limit($item['category_full'], 200));
                if ($item['category_link'] !== '') {
                    $writer->writeElement('category_link', $this->limit($item['category_link'], 500));
                }
            }
            if ($this->channel === 'kurpirkt') {
                if ($item['brand'] !== '') {
                    $writer->writeElement('manufacturer', $item['brand']);
                }
                $writer->writeElement('in_stock', (string) $item['quantity']);
                $this->writeOptionalElement($writer, 'delivery_cost_riga', $this->module->getChannelConfig('kurpirkt', 'DELIVERY_COST_RIGA', ''));
                $writer->writeElement('used', (int) $this->module->getChannelConfig('kurpirkt', 'USED', 0) ? '1' : '0');
            } elseif ($this->channel === 'salidzini') {
                if ($item['brand'] !== '') {
                    $writer->writeElement('brand', $item['brand']);
                }
                $this->writeOptionalElement($writer, 'model', $item['reference']);
                $this->writeOptionalElement($writer, 'mpn', $item['mpn']);
                $this->writeOptionalElement($writer, 'ean', $item['gtin']);
                $writer->writeElement('in_stock', (string) $item['quantity']);
                $this->writeOptionalElement($writer, 'delivery_latvija', $this->module->getChannelConfig('salidzini', 'DELIVERY_LATVIJA', ''));
                $this->writeOptionalElement($writer, 'delivery_days_latvija', $this->module->getChannelConfig('salidzini', 'DELIVERY_DAYS_LATVIJA', ''));
                $this->writeOptionalElement($writer, 'delivery_days_shop', $this->module->getChannelConfig('salidzini', 'DELIVERY_DAYS_SHOP', ''));
                $this->writeOptionalElement($writer, 'service_fee', $this->module->getChannelConfig('salidzini', 'SERVICE_FEE', ''));
                $writer->writeElement('used', (int) $this->module->getChannelConfig('salidzini', 'USED', 0) ? '1' : '0');
                $writer->writeElement('adult', (int) $this->module->getChannelConfig('salidzini', 'ADULT', 0) ? 'yes' : 'no');
            } else {
                // Ceno.lv requires regular and sale prices to be separate and
                // asks unsupported delivery methods to remain as empty tags.
                $category = $item['category'];
                $categoryFull = $item['category_full'];
                $categoryLink = $item['category_link'];
                if ($categoryFull === '') {
                    $categoryFull = $this->sanitize($this->module->getChannelConfig('ceno', 'DEFAULT_CATEGORY', ''));
                    $category = $categoryFull;
                    $categoryLink = '';
                }
                $writer->writeElement('price', number_format($item['regular_price'], 2, '.', ''));
                if ($item['sale_price'] < $item['regular_price'] - 0.005) {
                    $writer->writeElement('price_sale', number_format($item['sale_price'], 2, '.', ''));
                }
                $writer->writeElement('image', $this->limit($item['image_link'], 500));
                $writer->writeElement('manufacturer', $this->limit($item['brand'], 200));
                $writer->writeElement('model', $this->limit($item['reference'], 200));
                $writer->writeElement('category', $this->limit($category, 200));
                $writer->writeElement('category_full', $this->limit($categoryFull, 300));
                $writer->writeElement('category_link', $this->limit($categoryLink, 500));
                $writer->writeElement('in_stock', (string) $item['quantity']);
                $writer->writeElement('ean', $item['gtin']);
                $writer->writeElement('used', (int) $this->module->getChannelConfig('ceno', 'USED', 0) ? '1' : '0');
                foreach (array(
                    'delivery_cost_riga' => 'DELIVERY_COST_RIGA',
                    'delivery_latvija' => 'DELIVERY_LATVIJA',
                    'delivery_latvijas_pasts' => 'DELIVERY_LATVIJAS_PASTS',
                    'delivery_dpd_paku_bode' => 'DELIVERY_DPD_PAKU_BODE',
                    'delivery_pasta_stacija' => 'DELIVERY_PASTA_STACIJA',
                    'delivery_omniva' => 'DELIVERY_OMNIVA',
                    'delivery_circlek' => 'DELIVERY_CIRCLEK',
                    'delivery_venipak' => 'DELIVERY_VENIPAK',
                    'delivery_days_riga' => 'DELIVERY_DAYS_RIGA',
                    'delivery_days_latvija' => 'DELIVERY_DAYS_LATVIJA',
                ) as $tag => $setting) {
                    $writer->writeElement($tag, $this->sanitize($this->module->getChannelConfig('ceno', $setting, '')));
                }
            }
            $writer->endElement();
            ++$this->exported;
        });

        $writer->endElement();
    }

    private function forEachItem($callback)
    {
        $start = 0;
        $limit = 250;
        do {
            $rows = Product::getProducts(
                (int) $this->language->id,
                $start,
                $limit,
                'id_product',
                'ASC',
                false,
                true,
                $this->context
            );
            foreach ($rows as $row) {
                $product = new Product((int) $row['id_product'], true, (int) $this->language->id, $this->shopId);
                if (!Validate::isLoadedObject($product) || !$product->active || !$product->available_for_order) {
                    ++$this->skipped;
                    continue;
                }
                $items = $this->buildProductItems($product);
                foreach ($items as $item) {
                    if ($item['sale_price'] <= 0) {
                        ++$this->skipped;
                        continue;
                    }
                    if (!$this->module->getChannelConfig($this->feedKey, 'OUT_OF_STOCK', 1) && $item['availability'] === 'out_of_stock') {
                        ++$this->skipped;
                        continue;
                    }
                    call_user_func($callback, $item);
                }
            }
            $count = count($rows);
            $start += $limit;
        } while ($count === $limit);
    }

    private function buildProductItems(Product $product)
    {
        $variantsEnabled = (bool) $this->module->getChannelConfig($this->feedKey, 'VARIANTS', 1);
        $combinations = $variantsEnabled ? $this->groupCombinations($product) : array();
        if (!$combinations) {
            return array($this->buildItem($product, 0, array()));
        }

        $items = array();
        foreach ($combinations as $combinationId => $combination) {
            $items[] = $this->buildItem($product, (int) $combinationId, $combination);
        }

        return $items;
    }

    private function groupCombinations(Product $product)
    {
        $rows = $product->getAttributeCombinations((int) $this->language->id);
        $groups = array();
        foreach ($rows as $row) {
            $combinationId = (int) $row['id_product_attribute'];
            if (!isset($groups[$combinationId])) {
                $groups[$combinationId] = array(
                    'reference' => isset($row['reference']) ? (string) $row['reference'] : '',
                    'ean13' => isset($row['ean13']) ? (string) $row['ean13'] : '',
                    'upc' => isset($row['upc']) ? (string) $row['upc'] : '',
                    'isbn' => isset($row['isbn']) ? (string) $row['isbn'] : '',
                    'mpn' => isset($row['mpn']) ? (string) $row['mpn'] : '',
                    'attributes' => array(),
                );
            }
            $groupName = isset($row['group_name']) ? $this->sanitize($row['group_name']) : '';
            $attributeName = isset($row['attribute_name']) ? $this->sanitize($row['attribute_name']) : '';
            if ($groupName !== '' && $attributeName !== '') {
                $groups[$combinationId]['attributes'][$groupName] = $attributeName;
            }
        }

        return $groups;
    }

    private function buildItem(Product $product, $combinationId, array $combination)
    {
        $category = $this->getCategoryData((int) $product->id_category_default);
        $attributes = isset($combination['attributes']) ? $combination['attributes'] : array();
        $attributeText = $attributes ? implode(' / ', array_values($attributes)) : '';
        $title = $this->sanitize($product->name);
        if ($attributeText !== '') {
            $title .= ' - ' . $attributeText;
        }

        $specificPrice = null;
        $specificPriceSale = null;
        $regularPrice = (float) Product::getPriceStatic(
            (int) $product->id,
            true,
            (int) $combinationId,
            6,
            null,
            false,
            false,
            1,
            false,
            null,
            null,
            null,
            $specificPrice,
            true,
            true,
            $this->context
        );
        $salePrice = (float) Product::getPriceStatic(
            (int) $product->id,
            true,
            (int) $combinationId,
            6,
            null,
            false,
            true,
            1,
            false,
            null,
            null,
            null,
            $specificPriceSale,
            true,
            true,
            $this->context
        );
        if ($regularPrice <= 0 || $regularPrice < $salePrice) {
            $regularPrice = $salePrice;
        }

        $quantity = (int) StockAvailable::getQuantityAvailableByProduct((int) $product->id, (int) $combinationId, $this->shopId);
        $canBackorder = Product::isAvailableWhenOutOfStock((int) $product->out_of_stock);
        $availability = ($quantity > 0 || $canBackorder) ? 'in_stock' : 'out_of_stock';
        $exportQuantity = max(0, $quantity);
        if ($canBackorder && $exportQuantity === 0) {
            $exportQuantity = 1;
        }

        $description = $this->sanitize($product->description_short ? $product->description_short : $product->description);
        if ($description === '') {
            $description = $title;
        }
        $reference = isset($combination['reference']) && $combination['reference'] !== '' ? $combination['reference'] : (string) $product->reference;
        $mpn = isset($combination['mpn']) && $combination['mpn'] !== '' ? $combination['mpn'] : (isset($product->mpn) ? (string) $product->mpn : '');
        if ($mpn === '' && Configuration::get(UniversalFeeds::USE_REFERENCE_AS_MPN)) {
            $mpn = $reference;
        }
        $gtin = $this->findGtin($combination, $product);
        $brand = $this->getManufacturerName((int) $product->id_manufacturer);
        if ($brand === '') {
            $brand = $this->sanitize(Configuration::get(UniversalFeeds::DEFAULT_BRAND));
        }
        $images = $this->getProductImages($product, $combinationId);

        return array(
            'id' => 'p' . (int) $product->id . ($combinationId ? '-a' . (int) $combinationId : ''),
            'item_group_id' => $combinationId ? 'p' . (int) $product->id : '',
            'title' => $title,
            'description' => $description,
            'link' => $this->buildProductLink($product, $combinationId),
            'image_link' => $images ? array_shift($images) : '',
            'additional_images' => array_slice($images, 0, 10),
            'availability' => $availability,
            'quantity' => $exportQuantity,
            'regular_price' => $regularPrice,
            'sale_price' => $salePrice,
            'brand' => $brand,
            'gtin' => $gtin,
            'mpn' => $this->sanitize($mpn),
            'reference' => $this->sanitize($reference),
            'category' => $category['name'],
            'category_full' => $category['full_name'],
            'category_link' => $category['link'],
            'category_ids' => $category['ids'],
            'color' => $this->findAttribute($attributes, array('color', 'colour', 'krāsa', 'spalva', 'värv', 'цвет')),
            'size' => $this->findAttribute($attributes, array('size', 'izmērs', 'dydis', 'suurus', 'размер')),
            'material' => $this->findAttribute($attributes, array('material', 'materiāls', 'medžiaga', 'materjal', 'материал')),
        );
    }

    private function getCategoryData($categoryId)
    {
        if (isset($this->categoryCache[$categoryId])) {
            return $this->categoryCache[$categoryId];
        }

        $category = new Category($categoryId, (int) $this->language->id, $this->shopId);
        $names = array();
        $ids = array();
        if (Validate::isLoadedObject($category)) {
            $parents = $category->getParentsCategories((int) $this->language->id);
            $parents = array_reverse($parents);
            foreach ($parents as $parent) {
                $id = (int) $parent['id_category'];
                if ($id <= 2 || empty($parent['name'])) {
                    continue;
                }
                $ids[] = $id;
                $names[] = $this->sanitize($parent['name']);
            }
        }

        $name = $names ? end($names) : '';
        $link = '';
        if (Validate::isLoadedObject($category)) {
            $link = $this->context->link->getCategoryLink(
                (int) $category->id,
                $category->link_rewrite,
                (int) $this->language->id,
                null,
                $this->shopId
            );
        }
        $this->categoryCache[$categoryId] = array(
            'name' => $name,
            'full_name' => implode(' > ', $names),
            'ids' => $ids,
            'link' => $this->ensureAbsoluteUrl($link),
        );

        return $this->categoryCache[$categoryId];
    }

    private function getManufacturerName($manufacturerId)
    {
        if ($manufacturerId < 1) {
            return '';
        }
        if (!isset($this->manufacturerCache[$manufacturerId])) {
            $manufacturer = new Manufacturer($manufacturerId, (int) $this->language->id);
            $this->manufacturerCache[$manufacturerId] = Validate::isLoadedObject($manufacturer) ? $this->sanitize($manufacturer->name) : '';
        }

        return $this->manufacturerCache[$manufacturerId];
    }

    private function getProductImages(Product $product, $combinationId)
    {
        $query = new DbQuery();
        $query->select('i.id_image');
        $query->from('image', 'i');
        if ($combinationId > 0) {
            $query->innerJoin('product_attribute_image', 'pai', 'pai.id_image = i.id_image AND pai.id_product_attribute = ' . (int) $combinationId);
        }
        $query->where('i.id_product = ' . (int) $product->id);
        $query->orderBy('i.cover DESC, i.position ASC, i.id_image ASC');
        $rows = Db::getInstance(_PS_USE_SQL_SLAVE_)->executeS($query);

        if (!$rows && $combinationId > 0) {
            return $this->getProductImages($product, 0);
        }

        $images = array();
        foreach ($rows as $row) {
            $imageId = (int) $row['id_image'];
            $url = $this->context->link->getImageLink($product->link_rewrite, (int) $product->id . '-' . $imageId, null);
            $url = $this->ensureAbsoluteUrl($url);
            if ($url !== '' && !in_array($url, $images, true)) {
                $images[] = $url;
            }
            if (count($images) >= 11) {
                break;
            }
        }

        return $images;
    }

    private function buildProductLink(Product $product, $combinationId)
    {
        $category = new Category((int) $product->id_category_default, (int) $this->language->id, $this->shopId);
        $categoryRewrite = Validate::isLoadedObject($category) ? $category->link_rewrite : null;
        $url = $this->context->link->getProductLink(
            $product,
            $product->link_rewrite,
            $categoryRewrite,
            $product->ean13,
            (int) $this->language->id,
            $this->shopId,
            (int) $combinationId,
            true,
            false,
            true
        );
        $url = $this->ensureAbsoluteUrl($url);
        if (Configuration::get(UniversalFeeds::APPEND_UTM)) {
            $utm = array(
                'utm_source' => $this->channel === 'meta' ? 'facebook' : $this->channel,
                'utm_medium' => 'product_feed',
                'utm_campaign' => strpos($this->feedKey, '_') === false ? 'catalog' : 'catalog_' . substr($this->feedKey, strrpos($this->feedKey, '_') + 1),
            );
            $fragment = '';
            if (strpos($url, '#') !== false) {
                list($url, $fragmentValue) = explode('#', $url, 2);
                $fragment = '#' . $fragmentValue;
            }
            $url .= (strpos($url, '?') === false ? '?' : '&') . http_build_query($utm, '', '&');
            $url .= $fragment;
        }

        return $url;
    }

    private function findGtin(array $combination, Product $product)
    {
        $values = array(
            isset($combination['ean13']) ? $combination['ean13'] : '',
            isset($combination['upc']) ? $combination['upc'] : '',
            isset($combination['isbn']) ? $combination['isbn'] : '',
            isset($product->ean13) ? $product->ean13 : '',
            isset($product->upc) ? $product->upc : '',
            isset($product->isbn) ? $product->isbn : '',
        );
        foreach ($values as $value) {
            $value = preg_replace('/[^0-9]/', '', (string) $value);
            if ($this->isValidGtin($value)) {
                return $value;
            }
        }

        return '';
    }

    private function isValidGtin($value)
    {
        $length = strlen($value);
        if (!in_array($length, array(8, 12, 13, 14), true)) {
            return false;
        }
        $sum = 0;
        for ($index = 0; $index < $length - 1; ++$index) {
            $digit = (int) $value[$index];
            $sum += ((($length - $index) % 2) === 0) ? $digit * 3 : $digit;
        }
        $check = (10 - ($sum % 10)) % 10;

        return $check === (int) $value[$length - 1];
    }

    private function findAttribute(array $attributes, array $needles)
    {
        foreach ($attributes as $group => $value) {
            $normalized = Tools::strtolower($this->sanitize($group));
            foreach ($needles as $needle) {
                if (strpos($normalized, $needle) !== false) {
                    return $this->sanitize($value);
                }
            }
        }

        return '';
    }

    private function getGoogleCategory(array $categoryIds)
    {
        $mapped = '';
        foreach ($categoryIds as $categoryId) {
            if (isset($this->categoryMap[$categoryId])) {
                $mapped = $this->categoryMap[$categoryId];
            }
        }
        if ($mapped !== '') {
            return $mapped;
        }

        return $this->sanitize($this->module->getChannelConfig($this->feedKey, 'DEFAULT_CATEGORY', ''));
    }

    private function writeShipping(XMLWriter $writer)
    {
        $price = trim((string) $this->module->getChannelConfig($this->feedKey, 'SHIPPING_PRICE', ''));
        if ($price === '') {
            return;
        }
        $writer->startElementNS('g', 'shipping', self::GOOGLE_NAMESPACE);
        $this->writeGoogleElement($writer, 'country', strtoupper((string) $this->module->getChannelConfig($this->feedKey, 'COUNTRY', 'LV')));
        $this->writeGoogleElement($writer, 'service', 'Standard');
        $this->writeGoogleElement($writer, 'price', number_format((float) $price, 2, '.', '') . ' ' . $this->currency->iso_code);
        $writer->endElement();
    }

    private function writeGoogleElement(XMLWriter $writer, $name, $value)
    {
        $value = $this->sanitize($value);
        if ($value !== '') {
            $writer->writeElementNS('g', $name, self::GOOGLE_NAMESPACE, $value);
        }
    }

    private function writeOptionalElement(XMLWriter $writer, $name, $value)
    {
        $value = $this->sanitize($value);
        if ($value !== '') {
            $writer->writeElement($name, $value);
        }
    }

    private function formatPrice($price)
    {
        return number_format((float) $price, 2, '.', '') . ' ' . $this->currency->iso_code;
    }

    private function getShopUrl()
    {
        return $this->ensureAbsoluteUrl($this->context->link->getPageLink('index', true, (int) $this->language->id));
    }

    private function ensureAbsoluteUrl($url)
    {
        $url = trim((string) $url);
        if ($url === '') {
            return '';
        }
        if (strpos($url, '//') === 0) {
            return 'https:' . $url;
        }
        if (preg_match('#^https?://#i', $url)) {
            return preg_replace('#^http://#i', 'https://', $url);
        }

        return rtrim(Tools::getShopDomainSsl(true) . __PS_BASE_URI__, '/') . '/' . ltrim($url, '/');
    }

    private function sanitize($value)
    {
        $value = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (function_exists('iconv')) {
            $clean = @iconv('UTF-8', 'UTF-8//IGNORE', $value);
            if ($clean !== false) {
                $value = $clean;
            }
        }
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
        $value = preg_replace('/\s+/u', ' ', $value);

        return trim((string) $value);
    }

    private function limit($value, $length)
    {
        return Tools::substr($this->sanitize($value), 0, (int) $length);
    }
}
