<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\AdminActivityModel;
use App\Models\AdminDashboardModel;
use App\Models\AdminModel;
use App\Models\VendorApplicationModel;
use App\Services\AdminSession;
use CodeIgniter\HTTP\ResponseInterface;

class Dashboard extends BaseController
{
    protected $helpers = ['form', 'url'];

    public function index(): ResponseInterface
    {
        $admin = (new AdminSession())->current();
        if ($admin === null) {
            return redirect()->to(url_to('admin.login'), 303);
        }

        $dashboard = model(AdminDashboardModel::class);
        $vendor = AdminModel::can($admin, 'vendor');
        $content = AdminModel::can($admin, 'content');
        $canViewActivity = AdminModel::can($admin, 'activity');
        $search = $this->request->getGet('q');
        $search = is_string($search) ? mb_substr(trim(mb_scrub($search, 'UTF-8')), 0, 80) : '';
        $status = $this->request->getGet('status');
        $status = is_string($status) && isset(VendorApplicationModel::STATUS_LABELS[$status]) ? $status : '';

        return $this->response->setBody(view('Admin/dashboard', [
            'admin' => $admin,
            'canReview' => $vendor,
            'canEditContent' => $content,
            'counts' => $vendor ? $dashboard->vendorCounts() : [],
            'months' => $vendor ? $dashboard->monthlyApplications() : [],
            'applications' => $vendor ? $dashboard->latestApplications($search, $status) : [],
            'contentCounts' => $content ? $dashboard->contentCounts() : [],
            'canViewActivity' => $canViewActivity,
            'activities' => $canViewActivity ? model(AdminActivityModel::class)->recent($admin) : [],
            'search' => $search,
            'status' => $status,
        ], ['saveData' => false]));
    }
}
