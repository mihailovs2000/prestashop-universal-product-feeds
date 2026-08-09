<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_2_0($module)
{
    $currencyId = (int) Currency::getIdByIsoCode('EUR');
    if ($currencyId < 1) {
        $currencyId = (int) Configuration::get('PS_CURRENCY_DEFAULT');
    }

    $profiles = array(
        'GOOGLE_LT' => array('format' => 'GOOGLE', 'country' => 'LT', 'language' => 'lt'),
        'GOOGLE_EE' => array('format' => 'GOOGLE', 'country' => 'EE', 'language' => 'et'),
        'META_LT' => array('format' => 'META', 'country' => 'LT', 'language' => 'lt'),
        'META_EE' => array('format' => 'META', 'country' => 'EE', 'language' => 'et'),
    );

    foreach ($profiles as $profile => $definition) {
        $languageId = (int) Language::getIdByIso($definition['language']);
        if ($languageId < 1) {
            $languageId = (int) Configuration::get('PS_LANG_DEFAULT');
        }
        $defaults = array(
            'UPF_' . $profile . '_ENABLED' => 0,
            'UPF_' . $profile . '_LANG' => $languageId,
            'UPF_' . $profile . '_CURRENCY' => $currencyId,
            'UPF_' . $profile . '_OUT_OF_STOCK' => (int) Configuration::get('UPF_' . $definition['format'] . '_OUT_OF_STOCK'),
            'UPF_' . $profile . '_VARIANTS' => (int) Configuration::get('UPF_' . $definition['format'] . '_VARIANTS'),
            'UPF_' . $profile . '_COUNTRY' => $definition['country'],
            'UPF_' . $profile . '_SHIPPING_PRICE' => (string) Configuration::get('UPF_' . $definition['format'] . '_SHIPPING_PRICE'),
            'UPF_' . $profile . '_DEFAULT_CATEGORY' => (string) Configuration::get('UPF_' . $definition['format'] . '_DEFAULT_CATEGORY'),
        );
        foreach ($defaults as $key => $value) {
            if (Configuration::get($key) === false && !Configuration::updateValue($key, $value)) {
                return false;
            }
        }
    }

    return $module->clearCache();
}
