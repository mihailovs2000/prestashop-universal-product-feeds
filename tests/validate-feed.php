<?php

if ($argc !== 3) {
    fwrite(STDERR, "Usage: php validate-feed.php <google|meta|kurpirkt|salidzini> <feed.xml>\n");
    exit(2);
}

$channel = strtolower($argv[1]);
$file = $argv[2];
if (!in_array($channel, ['google', 'meta', 'kurpirkt', 'salidzini'], true) || !is_file($file)) {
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
$items = $document->getElementsByTagName('item');
if ($items->length === 0) {
    $errors[] = 'Feed contains no items.';
}

foreach ($items as $index => $item) {
    if ($channel === 'google' || $channel === 'meta') {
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
        foreach (['name', 'link', 'price'] as $field) {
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
