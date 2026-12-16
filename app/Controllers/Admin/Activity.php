<?php

namespace App\Controllers\Admin;

use App\Models\AdminActivityModel;
use App\Services\AdminSession;
use CodeIgniter\HTTP\ResponseInterface;

class Activity extends Manage
{
    public function index(): ResponseInterface
    {
        $model = model(AdminActivityModel::class);
        $total = $model->countAllResults();
        $page = min(max(1, (int) $this->text($this->request->getGet('page'))), max(1, (int) ceil($total / 15)));
        $rows = $model->recent((new AdminSession())->current() ?? [], 15, ($page - 1) * 15);

        return $this->render('Admin/activity', compact('rows', 'total', 'page') + ['pageTitle' => 'Aktivitas Admin']);
    }
}
