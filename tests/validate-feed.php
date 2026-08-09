<?php

if ($argc !== 3) {
    fwrite(STDERR, "Usage: php validate-feed.php <google[_lt|_ee]|meta[_lt|_ee]|kurpirkt|salidzini|ceno> <feed.xml>\n");
    exit(2);
}

$channel = strtolower($argv[1]);
$file = $argv[2];
$format = preg_replace('/_(?:lv|lt|ee)$/', '', $channel);
if (!in_array($format, ['google', 'meta', 'kurpirkt', 'salidzini', 'ceno'], true) || !is_file($file)) {
    fwrite(STDERR, "Invalid channel or feed path.\n");
    exit(2);
}

libxml_use_internal_errors(true);
$document = new DOMDocument();
if (!$document->load($file, LIBXML_NONET | LIBXML_NOBLANKS)) {
    foreach (libxml_get_errors() as $error) {
        fwrite(STDERR, trim($error->message) . PHP_EOL);
    }
    exit(1);
}

$errors = [];
$ids = [];
$root = $document->documentElement ? $document->documentElement->nodeName : '';
if ($format === 'ceno' && $root !== 'root') {
    $errors[] = sprintf('Ceno feed root must be <root>, got <%s>.', $root);
}
$items = $document->getElementsByTagName('item');
if ($items->length === 0) {
    $errors[] = 'Feed contains no items.';
}

foreach ($items as $index => $item) {
    if ($format === 'google' || $format === 'meta') {
        $languageNodes = $document->documentElement->getElementsByTagName('language');
        if ($languageNodes->length !== 1 || trim($languageNodes->item(0)->textContent) === '') {
            $errors[] = 'RSS feed must declare exactly one language.';
        }
        $required = ['id', 'title', 'description', 'link', 'image_link', 'availability', 'price'];
        $namespace = 'http://base.google.com/ns/1.0';
        foreach ($required as $field) {
            $nodes = $item->getElementsByTagNameNS($namespace, $field);
            if ($nodes->length !== 1 || trim($nodes->item(0)->textContent) === '') {
                $errors[] = sprintf('Item %d is missing g:%s.', $index + 1, $field);
            }
        }
        $idNodes = $item->getElementsByTagNameNS($namespace, 'id');
        $id = $idNodes->length ? trim($idNodes->item(0)->textContent) : '';
        $linkNodes = $item->getElementsByTagNameNS($namespace, 'link');
        $link = $linkNodes->length ? trim($linkNodes->item(0)->textContent) : '';
        $priceNodes = $item->getElementsByTagNameNS($namespace, 'price');
        $price = $priceNodes->length ? trim($priceNodes->item(0)->textContent) : '';
        if ($link !== '' && !preg_match('#^https://#i', $link)) {
            $errors[] = sprintf('Item %d product link is not HTTPS.', $index + 1);
        }
        if ($price !== '' && !preg_match('/^[0-9]+(?:\.[0-9]{2}) [A-Z]{3}$/', $price)) {
            $errors[] = sprintf('Item %d price has an invalid format.', $index + 1);
        }
    } else {
        $required = $format === 'ceno'
            ? ['name', 'link', 'price', 'category_full', 'in_stock', 'used']
            : ['name', 'link', 'price'];
        foreach ($required as $field) {
            $nodes = $item->getElementsByTagName($field);
            if ($nodes->length !== 1 || trim($nodes->item(0)->textContent) === '') {
                $errors[] = sprintf('Item %d is missing %s.', $index + 1, $field);
            }
        }
        $linkNodes = $item->getElementsByTagName('link');
        $link = $linkNodes->length ? trim($linkNodes->item(0)->textContent) : '';
        $priceNodes = $item->getElementsByTagName('price');
        $price = $priceNodes->length ? trim($priceNodes->item(0)->textContent) : '';
        $id = $link;
        if ($link !== '' && !preg_match('#^https://#i', $link)) {
            $errors[] = sprintf('Item %d product link is not HTTPS.', $index + 1);
        }
        if ($price !== '' && !preg_match('/^[0-9]+(?:\.[0-9]{2})$/', $price)) {
            $errors[] = sprintf('Item %d price has an invalid format.', $index + 1);
        }
        if ($format === 'ceno') {
            foreach (['delivery_cost_riga', 'delivery_latvija', 'delivery_latvijas_pasts', 'delivery_dpd_paku_bode', 'delivery_pasta_stacija', 'delivery_omniva', 'delivery_circlek', 'delivery_venipak', 'delivery_days_riga', 'delivery_days_latvija'] as $field) {
                if ($item->getElementsByTagName($field)->length !== 1) {
                    $errors[] = sprintf('Item %d must contain exactly one %s tag.', $index + 1, $field);
                }
            }
            $saleNodes = $item->getElementsByTagName('price_sale');
            if ($saleNodes->length > 1 || ($saleNodes->length === 1 && !preg_match('/^[0-9]+(?:\.[0-9]{2})$/', trim($saleNodes->item(0)->textContent)))) {
                $errors[] = sprintf('Item %d price_sale has an invalid format.', $index + 1);
            } elseif ($saleNodes->length === 1 && (float) trim($saleNodes->item(0)->textContent) >= (float) $price) {
                $errors[] = sprintf('Item %d price_sale must be lower than price.', $index + 1);
            }
        }
    }
    if ($id !== '') {
        if (isset($ids[$id])) {
            $errors[] = sprintf('Duplicate item identifier at item %d: %s', $index + 1, $id);
        }
        $ids[$id] = true;
    }
}

$result = [
    'channel' => $channel,
    'items' => $items->length,
    'valid' => count($errors) === 0,
    'errors' => array_slice($errors, 0, 50),
];
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($result['valid'] ? 0 : 1);
