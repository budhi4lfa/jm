<?php

namespace App\Controllers\PublicSite;

use App\Controllers\BaseController;
use App\Models\PublicContentModel;
use CodeIgniter\HTTP\ResponseInterface;

class Seo extends BaseController
{
    protected $helpers = ['url'];

    public function sitemap(): ResponseInterface
    {
        $urls = [];
        foreach (['public.home', 'public.promos', 'public.about', 'public.services', 'public.vendor', 'public.privacy'] as $route) {
            $urls[] = url_to($route);
        }
        foreach (model(PublicContentModel::class)->promos() as $promo) {
            $urls[] = url_to('public.promo', $promo['slug']);
        }
        $body = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $url) {
            $body .= '  <url><loc>' . esc($url) . "</loc></url>\n";
        }

        return $this->response->setContentType('application/xml')->setBody($body . "</urlset>\n");
    }

    public function robots(): ResponseInterface
    {
        // Private pages send X-Robots-Tag; blocking them here would hide that header.
        return $this->response->setContentType('text/plain')
            ->setBody("User-agent: *\nDisallow:\n\nSitemap: " . url_to('public.sitemap') . "\n");
    }
}
