<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AdminModel;
use App\Services\AdminSession;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

abstract class Manage extends BaseController
{
    protected $helpers = ['form', 'url', 'public_site'];

    protected function render(string $template, array $data, int $status = 200): ResponseInterface
    {
        $admin = (new AdminSession())->current();

        return $this->response->setStatusCode($status)->setBody(view($template, $data + [
            'admin' => $admin, 'canReview' => AdminModel::can($admin ?? [], 'vendor'),
            'canEditContent' => AdminModel::can($admin ?? [], 'content'),
        ], ['saveData' => false]));
    }

    protected function text(mixed $value, int $limit = 80): string
    {
        return is_string($value) ? mb_substr(trim(mb_scrub($value, 'UTF-8')), 0, $limit) : '';
    }

    protected function version(string $key = 'record_version'): int
    {
        $value = $this->request->getPost($key);

        return is_string($value) && ctype_digit($value) && strlen($value) < 10 ? (int) $value : 0;
    }

    protected function found(?array $row): array
    {
        return $row ?? throw PageNotFoundException::forPageNotFound();
    }

    protected function actor(): int
    {
        return (int) (new AdminSession())->current()['id'];
    }
}
