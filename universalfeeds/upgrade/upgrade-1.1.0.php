<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_1_1_0($module)
{
    $defaults = array(
        'UPF_CENO_ENABLED' => 0,
        'UPF_CENO_LANG' => (int) Configuration::get('PS_LANG_DEFAULT'),
        'UPF_CENO_CURRENCY' => (int) Currency::getIdByIsoCode('EUR'),
        'UPF_CENO_OUT_OF_STOCK' => 1,
        'UPF_CENO_VARIANTS' => 1,
        'UPF_CENO_DELIVERY_COST_RIGA' => '',
        'UPF_CENO_DELIVERY_LATVIJA' => '',
        'UPF_CENO_DELIVERY_LATVIJAS_PASTS' => '',
        'UPF_CENO_DELIVERY_DPD_PAKU_BODE' => '',
        'UPF_CENO_DELIVERY_PASTA_STACIJA' => '',
        'UPF_CENO_DELIVERY_OMNIVA' => '',
        'UPF_CENO_DELIVERY_CIRCLEK' => '',
        'UPF_CENO_DELIVERY_VENIPAK' => '',
        'UPF_CENO_DELIVERY_DAYS_RIGA' => '',
        'UPF_CENO_DELIVERY_DAYS_LATVIJA' => '',
        'UPF_CENO_DEFAULT_CATEGORY' => '',
        'UPF_CENO_USED' => 0,
    );
    foreach ($defaults as $key => $value) {
        if (Configuration::get($key) === false && !Configuration::updateValue($key, $value)) {
            return false;
        }
    }

    return $module->clearCache();
}
