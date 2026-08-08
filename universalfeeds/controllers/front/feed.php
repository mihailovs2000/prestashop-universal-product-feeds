<?php

class UniversalFeedsFeedModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function initContent()
    {
        $channel = Tools::strtolower(trim((string) Tools::getValue('channel', '')));
        if (!$this->module instanceof UniversalFeeds || !in_array($channel, $this->module->getChannels(), true)) {
            $this->fail(404, 'Feed not found.');
        }
        if (!$this->module->active || !$this->module->isChannelEnabled($channel)) {
            $this->fail(404, 'Feed is disabled.');
        }

        $expectedToken = (string) Configuration::get(UniversalFeeds::TOKEN);
        $submittedToken = (string) Tools::getValue('token', '');
        if ($expectedToken === '' || $submittedToken === '' || !hash_equals($expectedToken, $submittedToken)) {
            $this->fail(404, 'Feed not found.');
        }

        $cachePath = $this->module->getCachePath($channel);
        $ttl = max(60, min(86400, (int) Configuration::get(UniversalFeeds::CACHE_TTL)));
        if (!is_file($cachePath) || filemtime($cachePath) + $ttl < time()) {
            $this->regenerate($channel, $cachePath, $ttl);
        }
        if (!is_file($cachePath) || filesize($cachePath) < 100) {
            $this->fail(503, 'The feed is temporarily unavailable.');
        }

        $this->serve($cachePath, $channel, $ttl);
    }

    private function regenerate($channel, $cachePath, $ttl)
    {
        $directory = dirname($cachePath);
        if (!is_dir($directory) && !@mkdir($directory, 0750, true)) {
            if (!is_file($cachePath)) {
                $this->fail(503, 'The feed cache directory is unavailable.');
            }
            return;
        }

        $lockPath = $cachePath . '.lock';
        $lock = @fopen($lockPath, 'c');
        if ($lock === false) {
            if (!is_file($cachePath)) {
                $this->fail(503, 'The feed generator is busy.');
            }
            return;
        }

        try {
            if (!flock($lock, LOCK_EX)) {
                if (!is_file($cachePath)) {
                    $this->fail(503, 'The feed generator is busy.');
                }
                return;
            }
            clearstatcache(true, $cachePath);
            if (is_file($cachePath) && filemtime($cachePath) + $ttl >= time()) {
                return;
            }

            require_once dirname(__FILE__) . '/../../classes/ProductFeedGenerator.php';
            $generator = new UniversalFeedsProductFeedGenerator($this->module, $channel);
            $generator->generate($cachePath);
        } catch (Throwable $exception) {
            PrestaShopLogger::addLog(
                'Universal Product Feeds: ' . $channel . ' generation failed: ' . $exception->getMessage(),
                3,
                null,
                'Configuration',
                0,
                true
            );
            if (!is_file($cachePath)) {
                $this->fail(503, 'The feed could not be generated.');
            }
        } finally {
            @flock($lock, LOCK_UN);
            @fclose($lock);
        }
    }

    private function serve($cachePath, $channel, $ttl)
    {
        $modified = (int) filemtime($cachePath);
        $size = (int) filesize($cachePath);
        $etag = '"' . sha1($modified . ':' . $size . ':' . $channel) . '"';
        $ifNoneMatch = isset($_SERVER['HTTP_IF_NONE_MATCH']) ? trim((string) $_SERVER['HTTP_IF_NONE_MATCH']) : '';
        $ifModifiedSince = isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) ? strtotime((string) $_SERVER['HTTP_IF_MODIFIED_SINCE']) : false;

        header('Content-Type: application/xml; charset=UTF-8');
        header('Content-Disposition: inline; filename="' . $channel . '-products.xml"');
        header('Cache-Control: public, max-age=' . $ttl . ', stale-if-error=86400');
        header('ETag: ' . $etag);
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $modified) . ' GMT');
        header('X-Robots-Tag: noindex, nofollow', true);
        header('X-Content-Type-Options: nosniff', true);
        header('X-Product-Feed-Channel: ' . $channel, true);

        if ($this->etagMatches($ifNoneMatch, $etag) || ($ifModifiedSince !== false && $ifModifiedSince >= $modified)) {
            http_response_code(304);
            exit;
        }

        header('Content-Length: ' . $size);
        readfile($cachePath);
        exit;
    }

    private function etagMatches($requestHeader, $etag)
    {
        if ($requestHeader === '') {
            return false;
        }

        $expected = preg_replace('/^W\//i', '', trim((string) $etag));
        foreach (preg_split('/\s*,\s*/', (string) $requestHeader) as $candidate) {
            if ($candidate === '*' || preg_replace('/^W\//i', '', trim($candidate)) === $expected) {
                return true;
            }
        }

        return false;
    }

    private function fail($status, $message)
    {
        http_response_code((int) $status);
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex, nofollow', true);
        echo $message;
        exit;
    }
}
