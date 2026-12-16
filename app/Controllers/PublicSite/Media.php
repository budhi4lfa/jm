<?php

namespace App\Controllers\PublicSite;

use App\Controllers\BaseController;
use App\Models\PublicContentModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

class Media extends BaseController
{
    protected $helpers = ['public_site'];

    public function show(string $kind, string $key): ResponseInterface
    {
        if (! jm_media_key_is_valid($key)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $folder = realpath(WRITEPATH . 'uploads/media');
        $file = $folder === false ? false : realpath($folder . DIRECTORY_SEPARATOR . $key);

        if ($file === false || dirname($file) !== $folder || ! is_file($file)
            || ! model(PublicContentModel::class)->hasPublishedMedia($kind, $key)) {
            throw PageNotFoundException::forPageNotFound();
        }

        $mime = match (strtolower(pathinfo($key, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        };

        if ((new \finfo(FILEINFO_MIME_TYPE))->file($file) !== $mime) {
            throw PageNotFoundException::forPageNotFound();
        }

        return $this->response->download($file, null, true)->inline()
            ->setHeader('X-Content-Type-Options', 'nosniff')
            // Every upload gets a new random key, so a cached photo never goes stale.
            ->removeHeader('Cache-Control')->setHeader('Cache-Control', 'public, max-age=86400');
    }
}
