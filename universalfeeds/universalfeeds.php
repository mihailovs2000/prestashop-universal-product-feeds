<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class UniversalFeeds extends Module
{
    const TOKEN = 'UPF_TOKEN';
    const CACHE_TTL = 'UPF_CACHE_TTL';
    const DEFAULT_BRAND = 'UPF_DEFAULT_BRAND';
    const APPEND_UTM = 'UPF_APPEND_UTM';
    const USE_REFERENCE_AS_MPN = 'UPF_REFERENCE_AS_MPN';
    const GOOGLE_CATEGORY_MAP = 'UPF_GOOGLE_CATEGORY_MAP';

    private $feedDefinitions = array(
        'google' => array('format' => 'google', 'country' => 'LV', 'language' => 'lv', 'label' => 'Google Merchant Center — Latvia'),
        'google_lt' => array('format' => 'google', 'country' => 'LT', 'language' => 'lt', 'label' => 'Google Merchant Center — Lithuania'),
        'google_ee' => array('format' => 'google', 'country' => 'EE', 'language' => 'et', 'label' => 'Google Merchant Center — Estonia'),
        'meta' => array('format' => 'meta', 'country' => 'LV', 'language' => 'lv', 'label' => 'Meta / Facebook Catalog — Latvia'),
        'meta_lt' => array('format' => 'meta', 'country' => 'LT', 'language' => 'lt', 'label' => 'Meta / Facebook Catalog — Lithuania'),
        'meta_ee' => array('format' => 'meta', 'country' => 'EE', 'language' => 'et', 'label' => 'Meta / Facebook Catalog — Estonia'),
        'kurpirkt' => array('format' => 'kurpirkt', 'country' => 'LV', 'language' => 'lv', 'label' => 'KurPirkt.lv'),
        'salidzini' => array('format' => 'salidzini', 'country' => 'LV', 'language' => 'lv', 'label' => 'Salidzini.lv'),
        'ceno' => array('format' => 'ceno', 'country' => 'LV', 'language' => 'lv', 'label' => 'Ceno.lv'),
    );
    private $errors = array();

    public function __construct()
    {
        $this->name = 'universalfeeds';
        $this->tab = 'advertising_marketing';
        $this->version = '1.2.0';
        $this->author = 'mihailovs2000';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array('min' => '1.7.8.0', 'max' => '9.99.99');

        parent::__construct();

        $this->displayName = $this->l('Universal Product Feeds');
        $this->description = $this->l('Google, Meta, KurPirkt, Salidzini and Ceno product feeds with one universal configuration.');
        $this->confirmUninstall = $this->l('Remove the module configuration and generated feed cache?');
    }

    public function install()
    {
        if (!extension_loaded('xmlwriter')) {
            $this->_errors[] = $this->l('The PHP XMLWriter extension is required.');
            return false;
        }

        if (!parent::install()) {
            return false;
        }

        foreach ($this->getDefaults() as $key => $value) {
            if (!Configuration::updateValue($key, $value)) {
                return false;
            }
        }

        return $this->ensureCacheDirectory();
    }

    public function uninstall()
    {
        foreach (array_keys($this->getDefaults()) as $key) {
            Configuration::deleteByName($key);
        }
        $this->removeCacheDirectory();

        return parent::uninstall();
    }

    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitUniversalFeeds')) {
            if ($this->saveSettings()) {
                $output .= $this->displayConfirmation($this->l('Settings updated and feed cache cleared.'));
            } else {
                foreach ($this->errors as $error) {
                    $output .= $this->displayError($error);
                }
            }
        } elseif (Tools::isSubmit('submitUniversalFeedsToken')) {
            if ($this->isValidFormToken()) {
                Configuration::updateValue(self::TOKEN, $this->generateToken());
                $this->clearCache();
                $output .= $this->displayConfirmation($this->l('A new feed access token was generated. Update the URLs in every connected sales channel.'));
            } else {
                $output .= $this->displayError($this->l('The form token is invalid. Reload the page and try again.'));
            }
        } elseif (Tools::isSubmit('submitUniversalFeedsCache')) {
            if ($this->isValidFormToken()) {
                $this->clearCache();
                $output .= $this->displayConfirmation($this->l('Feed cache cleared.'));
            } else {
                $output .= $this->displayError($this->l('The form token is invalid. Reload the page and try again.'));
            }
        }

        return $output . $this->renderConfiguration();
    }

    public function getChannelConfig($channel, $suffix, $default = null)
    {
        if (!isset($this->feedDefinitions[$channel])) {
            return $default;
        }

        $value = Configuration::get($this->channelKey($channel, $suffix));

        return $value === false ? $default : $value;
    }

    public function isChannelEnabled($channel)
    {
        return (bool) $this->getChannelConfig($channel, 'ENABLED', false);
    }

    public function getFeedUrl($channel)
    {
        if (!isset($this->feedDefinitions[$channel])) {
            return '';
        }

        return $this->context->link->getModuleLink(
            $this->name,
            'feed',
            array(
                'channel' => $channel,
                'token' => (string) Configuration::get(self::TOKEN),
            ),
            true
        );
    }

    public function getCacheDirectory()
    {
        return rtrim(_PS_CACHE_DIR_, '/\\') . DIRECTORY_SEPARATOR . $this->name . DIRECTORY_SEPARATOR;
    }

    public function getCachePath($channel)
    {
        $shopId = isset($this->context->shop->id) ? (int) $this->context->shop->id : 1;

        return $this->getCacheDirectory() . 'shop-' . $shopId . '-' . $channel . '.xml';
    }

    public function clearCache()
    {
        $directory = $this->getCacheDirectory();
        if (!is_dir($directory)) {
            return true;
        }

        $files = glob($directory . '*');
        if (is_array($files)) {
            foreach ($files as $file) {
                if (is_file($file) && (substr($file, -4) === '.xml' || substr($file, -5) === '.lock' || substr($file, -4) === '.tmp')) {
                    @unlink($file);
                }
            }
        }

        return true;
    }

    public function parseCategoryMap($value = null)
    {
        if ($value === null) {
            $value = (string) Configuration::get(self::GOOGLE_CATEGORY_MAP);
        }

        $map = array();
        $lines = preg_split('/\r\n|\r|\n/', (string) $value);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '#') === 0) {
                continue;
            }
            $parts = preg_split('/\s*[=:]\s*/', $line, 2);
            if (count($parts) !== 2 || !ctype_digit($parts[0]) || (int) $parts[0] < 1 || trim($parts[1]) === '') {
                continue;
            }
            $map[(int) $parts[0]] = trim($parts[1]);
        }

        return $map;
    }

    public function getChannels()
    {
        return array_keys($this->feedDefinitions);
    }

    public function getFeedDefinition($channel)
    {
        return isset($this->feedDefinitions[$channel]) ? $this->feedDefinitions[$channel] : null;
    }

    private function getDefaults()
    {
        $languageId = (int) Configuration::get('PS_LANG_DEFAULT');
        $currencyId = (int) Configuration::get('PS_CURRENCY_DEFAULT');
        $defaults = array(
            self::TOKEN => $this->generateToken(),
            self::CACHE_TTL => 900,
            self::DEFAULT_BRAND => '',
            self::APPEND_UTM => 1,
            self::USE_REFERENCE_AS_MPN => 1,
            self::GOOGLE_CATEGORY_MAP => '',
        );

        foreach ($this->feedDefinitions as $channel => $definition) {
            $profileLanguageId = (int) Language::getIdByIso($definition['language']);
            if ($profileLanguageId < 1) {
                $profileLanguageId = $languageId;
            }
            $defaults[$this->channelKey($channel, 'ENABLED')] = 0;
            $defaults[$this->channelKey($channel, 'LANG')] = $profileLanguageId;
            $defaults[$this->channelKey($channel, 'CURRENCY')] = $currencyId;
            $defaults[$this->channelKey($channel, 'OUT_OF_STOCK')] = 1;
            $defaults[$this->channelKey($channel, 'VARIANTS')] = 1;
            if ($definition['format'] === 'google' || $definition['format'] === 'meta') {
                $defaults[$this->channelKey($channel, 'COUNTRY')] = $definition['country'];
                $defaults[$this->channelKey($channel, 'SHIPPING_PRICE')] = '';
                $defaults[$this->channelKey($channel, 'DEFAULT_CATEGORY')] = '';
            }
        }
        $defaults[$this->channelKey('kurpirkt', 'DELIVERY_COST_RIGA')] = '';
        $defaults[$this->channelKey('kurpirkt', 'USED')] = 0;
        $defaults[$this->channelKey('salidzini', 'DELIVERY_LATVIJA')] = '';
        $defaults[$this->channelKey('salidzini', 'DELIVERY_DAYS_LATVIJA')] = '';
        $defaults[$this->channelKey('salidzini', 'DELIVERY_DAYS_SHOP')] = '';
        $defaults[$this->channelKey('salidzini', 'SERVICE_FEE')] = '';
        $defaults[$this->channelKey('salidzini', 'USED')] = 0;
        $defaults[$this->channelKey('salidzini', 'ADULT')] = 0;
        foreach (array(
            'DELIVERY_COST_RIGA', 'DELIVERY_LATVIJA', 'DELIVERY_LATVIJAS_PASTS',
            'DELIVERY_DPD_PAKU_BODE', 'DELIVERY_PASTA_STACIJA', 'DELIVERY_OMNIVA',
            'DELIVERY_CIRCLEK', 'DELIVERY_VENIPAK'
        ) as $field) {
            $defaults[$this->channelKey('ceno', $field)] = '';
        }
        $defaults[$this->channelKey('ceno', 'DELIVERY_DAYS_RIGA')] = '';
        $defaults[$this->channelKey('ceno', 'DELIVERY_DAYS_LATVIJA')] = '';
        $defaults[$this->channelKey('ceno', 'DEFAULT_CATEGORY')] = '';
        $defaults[$this->channelKey('ceno', 'USED')] = 0;

        return $defaults;
    }

    private function saveSettings()
    {
        $this->errors = array();
        if (!$this->isValidFormToken()) {
            $this->errors[] = $this->l('The form token is invalid. Reload the page and try again.');
            return false;
        }

        $settings = array();
        $ttl = (int) Tools::getValue(self::CACHE_TTL, 900);
        if ($ttl < 60 || $ttl > 86400) {
            $this->errors[] = $this->l('Cache lifetime must be between 60 and 86400 seconds.');
        }
        $settings[self::CACHE_TTL] = $ttl;
        $settings[self::DEFAULT_BRAND] = $this->cleanText(Tools::getValue(self::DEFAULT_BRAND, ''), 128);
        $settings[self::APPEND_UTM] = (int) (bool) Tools::getValue(self::APPEND_UTM, 0);
        $settings[self::USE_REFERENCE_AS_MPN] = (int) (bool) Tools::getValue(self::USE_REFERENCE_AS_MPN, 0);

        $categoryMap = trim((string) Tools::getValue(self::GOOGLE_CATEGORY_MAP, ''));
        $invalidCategoryLines = $this->getInvalidCategoryMapLines($categoryMap);
        if ($invalidCategoryLines) {
            $this->errors[] = sprintf($this->l('Invalid category mapping lines: %s'), implode(', ', $invalidCategoryLines));
        }
        $settings[self::GOOGLE_CATEGORY_MAP] = $categoryMap;

        $validLanguages = array_map('intval', Language::getIDs(false));
        $validCurrencies = array();
        foreach (Currency::getCurrencies(false, true, true) as $currency) {
            $validCurrencies[] = (int) $currency['id_currency'];
        }

        foreach ($this->feedDefinitions as $channel => $definition) {
            $prefix = strtoupper($channel);
            $languageId = (int) Tools::getValue($this->channelKey($channel, 'LANG'));
            $currencyId = (int) Tools::getValue($this->channelKey($channel, 'CURRENCY'));
            if (!in_array($languageId, $validLanguages, true)) {
                $this->errors[] = sprintf($this->l('Invalid language selected for %s.'), $prefix);
            }
            if (!in_array($currencyId, $validCurrencies, true)) {
                $this->errors[] = sprintf($this->l('Invalid currency selected for %s.'), $prefix);
            }
            $settings[$this->channelKey($channel, 'ENABLED')] = (int) (bool) Tools::getValue($this->channelKey($channel, 'ENABLED'), 0);
            $settings[$this->channelKey($channel, 'LANG')] = $languageId;
            $settings[$this->channelKey($channel, 'CURRENCY')] = $currencyId;
            $settings[$this->channelKey($channel, 'OUT_OF_STOCK')] = (int) (bool) Tools::getValue($this->channelKey($channel, 'OUT_OF_STOCK'), 0);
            $settings[$this->channelKey($channel, 'VARIANTS')] = (int) (bool) Tools::getValue($this->channelKey($channel, 'VARIANTS'), 0);
        }

        foreach ($this->feedDefinitions as $channel => $definition) {
            if ($definition['format'] !== 'google' && $definition['format'] !== 'meta') {
                continue;
            }
            $country = strtoupper(trim((string) Tools::getValue($this->channelKey($channel, 'COUNTRY'), $definition['country'])));
            if (!preg_match('/^[A-Z]{2}$/', $country) || !Country::getByIso($country)) {
                $this->errors[] = sprintf($this->l('Invalid target country for %s.'), strtoupper($channel));
            }
            $settings[$this->channelKey($channel, 'COUNTRY')] = $country;
            $settings[$this->channelKey($channel, 'SHIPPING_PRICE')] = $this->validateOptionalMoney(
                Tools::getValue($this->channelKey($channel, 'SHIPPING_PRICE'), ''),
                sprintf($this->l('Invalid shipping price for %s.'), strtoupper($channel))
            );
            $settings[$this->channelKey($channel, 'DEFAULT_CATEGORY')] = $this->cleanText(
                Tools::getValue($this->channelKey($channel, 'DEFAULT_CATEGORY'), ''),
                255
            );
        }

        $settings[$this->channelKey('kurpirkt', 'DELIVERY_COST_RIGA')] = $this->validateOptionalMoney(
            Tools::getValue($this->channelKey('kurpirkt', 'DELIVERY_COST_RIGA'), ''),
            $this->l('Invalid KurPirkt delivery price.')
        );
        $settings[$this->channelKey('kurpirkt', 'USED')] = (int) (bool) Tools::getValue($this->channelKey('kurpirkt', 'USED'), 0);

        foreach (array('DELIVERY_LATVIJA', 'SERVICE_FEE') as $field) {
            $settings[$this->channelKey('salidzini', $field)] = $this->validateOptionalMoney(
                Tools::getValue($this->channelKey('salidzini', $field), ''),
                $this->l('Invalid Salidzini monetary value.')
            );
        }
        foreach (array('DELIVERY_DAYS_LATVIJA', 'DELIVERY_DAYS_SHOP') as $field) {
            $settings[$this->channelKey('salidzini', $field)] = $this->validateOptionalInteger(
                Tools::getValue($this->channelKey('salidzini', $field), ''),
                0,
                90,
                $this->l('Salidzini delivery days must be between 0 and 90.')
            );
        }
        $settings[$this->channelKey('salidzini', 'USED')] = (int) (bool) Tools::getValue($this->channelKey('salidzini', 'USED'), 0);
        $settings[$this->channelKey('salidzini', 'ADULT')] = (int) (bool) Tools::getValue($this->channelKey('salidzini', 'ADULT'), 0);

        $eurCurrencyId = (int) Currency::getIdByIsoCode('EUR');
        if ((int) $settings[$this->channelKey('ceno', 'CURRENCY')] !== $eurCurrencyId) {
            $this->errors[] = $this->l('Ceno.lv prices must use EUR.');
        }
        foreach (array(
            'DELIVERY_COST_RIGA', 'DELIVERY_LATVIJA', 'DELIVERY_LATVIJAS_PASTS',
            'DELIVERY_DPD_PAKU_BODE', 'DELIVERY_PASTA_STACIJA', 'DELIVERY_OMNIVA',
            'DELIVERY_CIRCLEK', 'DELIVERY_VENIPAK'
        ) as $field) {
            $settings[$this->channelKey('ceno', $field)] = $this->validateOptionalMoney(
                Tools::getValue($this->channelKey('ceno', $field), ''),
                $this->l('Invalid Ceno.lv delivery price.')
            );
        }
        foreach (array('DELIVERY_DAYS_RIGA', 'DELIVERY_DAYS_LATVIJA') as $field) {
            $settings[$this->channelKey('ceno', $field)] = $this->validateOptionalInteger(
                Tools::getValue($this->channelKey('ceno', $field), ''),
                0,
                90,
                $this->l('Ceno.lv delivery days must be between 0 and 90.')
            );
        }
        $settings[$this->channelKey('ceno', 'DEFAULT_CATEGORY')] = $this->cleanText(
            Tools::getValue($this->channelKey('ceno', 'DEFAULT_CATEGORY'), ''),
            255
        );
        $settings[$this->channelKey('ceno', 'USED')] = (int) (bool) Tools::getValue($this->channelKey('ceno', 'USED'), 0);

        if ($this->errors) {
            return false;
        }

        foreach ($settings as $key => $value) {
            Configuration::updateValue($key, $value);
        }
        $this->clearCache();

        return true;
    }

    private function renderConfiguration()
    {
        $languages = Language::getLanguages(true);
        $currencies = Currency::getCurrencies(false, true, true);
        $values = array();
        foreach ($this->getDefaults() as $key => $default) {
            $stored = Configuration::get($key);
            $values[$key] = $stored === false ? $default : $stored;
        }

        $channelData = array();
        foreach ($this->feedDefinitions as $channel => $definition) {
            $channelData[$channel] = array(
                'key' => $channel,
                'format' => $definition['format'],
                'market' => $definition['country'],
                'label' => $definition['label'],
                'url' => $this->getFeedUrl($channel),
                'enabled' => (bool) $values[$this->channelKey($channel, 'ENABLED')],
                'language_key' => $this->channelKey($channel, 'LANG'),
                'currency_key' => $this->channelKey($channel, 'CURRENCY'),
                'out_of_stock_key' => $this->channelKey($channel, 'OUT_OF_STOCK'),
                'variants_key' => $this->channelKey($channel, 'VARIANTS'),
                'enabled_key' => $this->channelKey($channel, 'ENABLED'),
                'country_key' => $this->channelKey($channel, 'COUNTRY'),
                'shipping_key' => $this->channelKey($channel, 'SHIPPING_PRICE'),
                'category_key' => $this->channelKey($channel, 'DEFAULT_CATEGORY'),
            );
        }

        $this->context->smarty->assign(array(
            'upf_action' => $this->context->link->getAdminLink('AdminModules', true, array(), array(
                'configure' => $this->name,
                'module_name' => $this->name,
                'tab_module' => $this->tab,
            )),
            'upf_form_token' => Tools::getAdminTokenLite('AdminModules'),
            'upf_values' => $values,
            'upf_channels' => $channelData,
            'upf_languages' => $languages,
            'upf_currencies' => $currencies,
            'upf_cache_ttl_key' => self::CACHE_TTL,
            'upf_default_brand_key' => self::DEFAULT_BRAND,
            'upf_append_utm_key' => self::APPEND_UTM,
            'upf_reference_mpn_key' => self::USE_REFERENCE_AS_MPN,
            'upf_category_map_key' => self::GOOGLE_CATEGORY_MAP,
            'upf_kurpirkt_delivery_key' => $this->channelKey('kurpirkt', 'DELIVERY_COST_RIGA'),
            'upf_kurpirkt_used_key' => $this->channelKey('kurpirkt', 'USED'),
            'upf_salidzini_delivery_key' => $this->channelKey('salidzini', 'DELIVERY_LATVIJA'),
            'upf_salidzini_delivery_days_key' => $this->channelKey('salidzini', 'DELIVERY_DAYS_LATVIJA'),
            'upf_salidzini_shop_days_key' => $this->channelKey('salidzini', 'DELIVERY_DAYS_SHOP'),
            'upf_salidzini_service_fee_key' => $this->channelKey('salidzini', 'SERVICE_FEE'),
            'upf_salidzini_used_key' => $this->channelKey('salidzini', 'USED'),
            'upf_salidzini_adult_key' => $this->channelKey('salidzini', 'ADULT'),
            'upf_ceno_delivery_cost_riga_key' => $this->channelKey('ceno', 'DELIVERY_COST_RIGA'),
            'upf_ceno_delivery_latvija_key' => $this->channelKey('ceno', 'DELIVERY_LATVIJA'),
            'upf_ceno_delivery_latvijas_pasts_key' => $this->channelKey('ceno', 'DELIVERY_LATVIJAS_PASTS'),
            'upf_ceno_delivery_dpd_key' => $this->channelKey('ceno', 'DELIVERY_DPD_PAKU_BODE'),
            'upf_ceno_delivery_pasta_stacija_key' => $this->channelKey('ceno', 'DELIVERY_PASTA_STACIJA'),
            'upf_ceno_delivery_omniva_key' => $this->channelKey('ceno', 'DELIVERY_OMNIVA'),
            'upf_ceno_delivery_circlek_key' => $this->channelKey('ceno', 'DELIVERY_CIRCLEK'),
            'upf_ceno_delivery_venipak_key' => $this->channelKey('ceno', 'DELIVERY_VENIPAK'),
            'upf_ceno_delivery_days_riga_key' => $this->channelKey('ceno', 'DELIVERY_DAYS_RIGA'),
            'upf_ceno_delivery_days_latvija_key' => $this->channelKey('ceno', 'DELIVERY_DAYS_LATVIJA'),
            'upf_ceno_default_category_key' => $this->channelKey('ceno', 'DEFAULT_CATEGORY'),
            'upf_ceno_used_key' => $this->channelKey('ceno', 'USED'),
        ));

        return $this->display(__FILE__, 'views/templates/admin/configure.tpl');
    }

    private function channelKey($channel, $suffix)
    {
        return 'UPF_' . strtoupper($channel) . '_' . strtoupper($suffix);
    }

    private function isValidFormToken()
    {
        $submitted = (string) Tools::getValue('upf_form_token', '');
        $expected = (string) Tools::getAdminTokenLite('AdminModules');

        return $submitted !== '' && function_exists('hash_equals') && hash_equals($expected, $submitted);
    }

    private function validateOptionalMoney($value, $message)
    {
        $value = trim(str_replace(',', '.', (string) $value));
        if ($value === '') {
            return '';
        }
        if (!is_numeric($value) || (float) $value < 0 || (float) $value > 1000000) {
            $this->errors[] = $message;
            return '';
        }

        return number_format((float) $value, 2, '.', '');
    }

    private function validateOptionalInteger($value, $minimum, $maximum, $message)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        if (!ctype_digit($value) || (int) $value < $minimum || (int) $value > $maximum) {
            $this->errors[] = $message;
            return '';
        }

        return (string) (int) $value;
    }

    private function cleanText($value, $length)
    {
        $value = trim(strip_tags((string) $value));

        return Tools::substr($value, 0, $length);
    }

    private function getInvalidCategoryMapLines($value)
    {
        $invalid = array();
        $lines = preg_split('/\r\n|\r|\n/', (string) $value);
        foreach ($lines as $index => $line) {
            $line = trim($line);
            if ($line === '' || strpos($line, '#') === 0) {
                continue;
            }
            $parts = preg_split('/\s*[=:]\s*/', $line, 2);
            if (count($parts) !== 2 || !ctype_digit($parts[0]) || (int) $parts[0] < 1 || trim($parts[1]) === '') {
                $invalid[] = (string) ($index + 1);
            }
        }

        return $invalid;
    }

    private function generateToken()
    {
        try {
            return bin2hex(random_bytes(24));
        } catch (Exception $exception) {
            return Tools::passwdGen(48, 'NO_NUMERIC');
        }
    }

    private function ensureCacheDirectory()
    {
        $directory = $this->getCacheDirectory();
        if (is_dir($directory)) {
            return true;
        }

        return @mkdir($directory, 0750, true);
    }

    private function removeCacheDirectory()
    {
        $directory = $this->getCacheDirectory();
        $this->clearCache();
        if (is_dir($directory)) {
            @rmdir($directory);
        }
    }
}
