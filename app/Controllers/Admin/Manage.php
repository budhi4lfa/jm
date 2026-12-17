<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AdminModel;
use App\Services\AdminSession;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\ResponseInterface;

abstract class Manage extends BaseController
{
    protected const PER_PAGE = 15;

    protected $helpers = ['form', 'url', 'public_site'];

    protected function render(string $template, array $data, int $status = 200): ResponseInterface
    {
        $admin = (new AdminSession())->current();

        return $this->response->setStatusCode($status)->setBody(view($template, $data + [
            'admin' => $admin, 'canReview' => AdminModel::can($admin ?? [], 'vendor'),
            'canEditContent' => AdminModel::can($admin ?? [], 'content'),
            'formPage' => $status >= 400 && $this->request->is('post') ? current_url() : null,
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

    /**
     * Items ticked in an admin list. A list page never holds more than PER_PAGE rows.
     *
     * @return array<int, int> Opened version of each item, keyed by item ID.
     */
    protected function selection(string $field): array
    {
        $versions = [];
        $posted = $this->request->getPost($field);
        foreach (array_slice(is_array($posted) ? $posted : [], 0, self::PER_PAGE, true) as $id => $version) {
            if (is_int($id) && $id > 0 && is_string($version) && preg_match('/\A[0-9]{1,9}\z/', $version) === 1) {
                $versions[$id] = (int) $version;
            }
        }

        return $versions;
    }

    /**
     * @param array<string, string> $statuses Accepted status values and their labels.
     *
     * @return array{0: array<string, string>, 1: list<string>}
     */
    protected function filters(array $statuses = []): array
    {
        $filters = $errors = [];
        foreach (['q', 'status', 'from', 'to'] as $key) {
            $filters[$key] = $this->text($this->request->getGet($key));
        }
        if (! isset($statuses[$filters['status']])) {
            $filters['status'] = '';
        }
        foreach (['from', 'to'] as $key) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $filters[$key]);
            if ($filters[$key] !== '' && ($date === false || $date->format('Y-m-d') !== $filters[$key])) {
                $errors[] = 'Format tanggal tidak valid.';
                $filters[$key] = '';
            }
        }
        if ($filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']) {
            $errors[] = 'Tanggal awal harus sebelum atau sama dengan tanggal akhir.';
        }

        return [$filters, $errors];
    }

    /** Keeps the active filters while items are deleted. */
    protected function query(array $filters): string
    {
        $active = array_filter($filters, static fn (string $value): bool => $value !== '');

        return $active === [] ? '' : '?' . http_build_query($active);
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
