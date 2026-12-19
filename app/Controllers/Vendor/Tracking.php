<?php

namespace App\Controllers\Vendor;

use App\Controllers\BaseController;
use App\Models\PublicContentModel;
use App\Models\VendorApplicationModel;
use App\Services\VendorFiles;
use App\Services\VendorForm;
use App\Services\VendorNotifier;
use App\Services\VendorRevision;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Config\VendorPortal;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Throwable;

class Tracking extends BaseController
{
    public const TRACKING = 'vendor_tracking_access';
    public const REVISION = 'vendor_revision_draft';
    private const ATTEMPTS = 'vendor_tracking_attempts';

    protected $helpers = ['url', 'form', 'public_site'];
    private VendorPortal $portal;
    private VendorFiles $files;
    private VendorApplicationModel $applications;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->portal = config(VendorPortal::class);
        $this->files = new VendorFiles($this->portal);
        $this->applications = model(VendorApplicationModel::class);
    }

    public function index(): ResponseInterface
    {
        return $this->statusPage($this->trackedApplication());
    }

    public function lookup(): ResponseInterface
    {
        $registration = strtoupper($this->postText('registration_number', 40));
        $email = strtolower($this->postText('email', 254));
        $inputs = ['registration_number' => $registration, 'email' => $email];
        if (! $this->allowAttempt('lookup', 12)) {
            $this->clearTracking();

            return $this->statusPage(null, $inputs, 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.', 429);
        }

        $application = null;
        if (preg_match('/\AJM-[0-9A-F]{24}\z/', $registration) === 1
            && strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $application = $this->applications->trackingByCredentials($registration, $email);
        }
        if ($application === null) {
            $this->clearTracking();

            return $this->statusPage(null, $inputs, 'Pengajuan tidak ditemukan. Periksa nomor registrasi dan email terdaftar.', 422);
        }

        $previous = session()->get(self::TRACKING);
        if ($previous === null || $previous['application_id'] !== (int) $application['id'] || $previous['expires_at'] <= time()) {
            $this->clearRevision();
        }
        session()->set(self::TRACKING, ['application_id' => (int) $application['id'], 'access_version' => (int) $application['access_version'], 'expires_at' => time() + $this->portal->trackingLifetime]);

        return $this->goTo('vendor.status');
    }

    public function revision(): ResponseInterface
    {
        $context = $this->revisionContext();
        if ($context === null) {
            return $this->goTo('vendor.status');
        }
        [$application, $scope, $note] = $context;

        return $this->revisionPage($application, $scope, $note, $this->revisionDraft($application, $scope));
    }

    public function unlockRevision(): ResponseInterface
    {
        $context = $this->revisionContext();
        if ($context === null) {
            return $this->goTo('vendor.status');
        }
        [$application, $scope, $note] = $context;
        if ($this->revisionDraft($application, $scope) !== null) {
            return $this->goTo('vendor.revision');
        }
        if (! $this->allowAttempt('revision', 5)) {
            return $this->revisionPage($application, $scope, $note, null, ['code' => 'Terlalu banyak percobaan. Coba lagi dalam beberapa menit.'], 429);
        }

        $code = strtoupper($this->postText('revision_code', 32));
        $record = $this->applications->select('revision_code_hash')->find($application['id']);
        if (preg_match('/\A[0-9A-F]{32}\z/', $code) !== 1 || $record === null || ! password_verify($code, $record['revision_code_hash'])) {
            return $this->revisionPage($application, $scope, $note, null, ['code' => 'Kode revisi tidak sesuai. Periksa kode pada konfirmasi pengajuan.'], 422);
        }

        $draft = $this->revisionService()->createDraft($application, $scope);
        session()->set(self::REVISION, $draft);

        return $this->goTo('vendor.revision');
    }

    public function submitRevision(): ResponseInterface
    {
        $context = $this->revisionContext();
        if ($context === null) {
            return $this->goTo('vendor.status');
        }
        [$application, $scope, $note] = $context;
        $draft = $this->revisionDraft($application, $scope);
        if ($draft === null || ! hash_equals($draft['id'], $this->postText('draft_id', 32))) {
            return $this->goTo('vendor.revision');
        }
        // Shares the hourly and daily allowance of the application form.
        $uploads = $this->request->getFiles();
        if (VendorFiles::inRequest($uploads) && ! ($this->throttle('vendor_upload_' . $this->network(), $this->portal->uploadsPerHour, HOUR)
            && $this->throttle('vendor_upload_mb_' . $this->network(), $this->portal->uploadMegabytesPerDay, DAY, VendorFiles::requestMegabytes($uploads)))) {
            return $this->revisionPage($application, $scope, $note, $draft, ['submit' => 'Terlalu banyak unggahan dari jaringan ini. Coba lagi dalam beberapa menit.'], 429);
        }

        $errors = $this->readRevision($draft);
        session()->set(self::REVISION, $draft);
        if ($errors !== []) {
            return $this->revisionPage($application, $scope, $note, $draft, $errors, 422);
        }

        try {
            $saved = $this->revisionService()->apply($application, $draft);
        } catch (Throwable $error) {
            log_message('error', 'Vendor revision failed ({class}).', ['class' => $error::class]);

            return $this->revisionPage($application, $scope, $note, $draft, ['submit' => 'Revisi belum dapat dikonfirmasi. Draf masih tersimpan. Silakan coba lagi.'], 503);
        }

        if ($saved) {
            (new VendorNotifier(Database::connect()))->revised((int) $application['id']);
        }
        $this->clearRevision();
        session()->setFlashdata('vendor_status_notice', $saved
            ? 'Revisi berhasil dikirim dan akan ditinjau kembali.'
            : 'Pengajuan baru saja diperbarui. Periksa status terbaru sebelum melanjutkan.');

        return $this->goTo('vendor.status');
    }

    public function revisionFile(string $token): ResponseInterface
    {
        $context = $this->revisionContext();
        $draft = $context === null ? null : $this->revisionDraft($context[0], $context[1]);
        if ($draft !== null && VendorFiles::validToken($token)) {
            foreach ($this->stagedFiles($draft) as $file) {
                if (hash_equals($file['token'], $token)) {
                    $response = $this->files->stagedResponse($this->response, $draft['id'], $file);
                    if ($response !== null) {
                        return $response;
                    }
                    break;
                }
            }
        }

        throw PageNotFoundException::forPageNotFound();
    }

    private function readRevision(array &$draft): array
    {
        $errors = [];
        if ($draft['scope']['company']) {
            $email = $draft['company']['email'];
            $draft['company'] = VendorForm::readFields($this->request->getPost('company'), VendorForm::COMPANY_FIELDS);
            $draft['company']['email'] = $email;
            $errors += VendorForm::companyErrors($draft['company']);
        }

        if ($draft['scope']['products']) {
            $input = $this->request->getPost('products');
            $validate = [];
            $previousCategories = [];
            foreach ($draft['products'] as $id => $previous) {
                $photo = $this->stageReplacement($draft, "products.{$id}.photo", $previous['photo'] ?? null, true, $errors);
                $fields = VendorForm::readFields(is_array($input) ? ($input[$id] ?? null) : null, VendorForm::PRODUCT_FIELDS);
                $previousCategories[$id] = $previous['original_category_id'];
                $draft['products'][$id] = $fields + [
                    'photo' => $photo,
                    'existing_photo' => $previous['existing_photo'] ?? null,
                    'original_category_id' => $previousCategories[$id],
                ];
                $validate[$id] = $fields + ['photo' => $photo ?? $previous['existing_photo'] ?? null];
                if ($photo !== null && ! is_file($this->files->stagedPath($draft['id'], $photo))) {
                    $errors["products.{$id}.photo"] = 'Foto revisi belum tersedia. Unggah kembali.';
                }
            }
            $categoryIds = array_map('strval', array_column(model(PublicContentModel::class)->categories(), 'id'));
            $errors += VendorForm::productErrors($validate, $categoryIds, max(1, count($draft['products'])), $previousCategories);
        }

        foreach ($draft['scope']['documents'] as $type) {
            $field = "documents.{$type}";
            $file = $this->stageReplacement($draft, $field, $draft['documents'][$type] ?? null, false, $errors);
            if ($file === null) {
                $errors[$field] ??= 'Unggah berkas pengganti untuk dokumen ini.';
                continue;
            }
            $draft['documents'][$type] = $file;
            if (! is_file($this->files->stagedPath($draft['id'], $file))) {
                $errors[$field] = 'Berkas revisi belum tersedia. Unggah kembali.';
            }
        }

        return $errors;
    }

    private function stageReplacement(array $draft, string $field, ?array $previous, bool $photo, array &$errors): ?array
    {
        $upload = $this->request->getFile($field);
        if ($upload === null || $upload->getError() === UPLOAD_ERR_NO_FILE) {
            return $previous;
        }

        try {
            $used = array_sum(array_column($this->stagedFiles($draft), 'size_bytes'));

            return $this->files->replace($draft['id'], $upload, $previous, $photo, $used);
        } catch (InvalidArgumentException $error) {
            $errors[$field] = $error->getMessage();
        } catch (Throwable $error) {
            log_message('error', 'Vendor revision staging failed ({class}).', ['class' => $error::class]);
            $errors[$field] = 'Berkas belum dapat disimpan. Silakan coba lagi.';
        }

        return $previous;
    }

    private function stagedFiles(array $draft): array
    {
        return array_merge(array_values($draft['documents']), array_values(array_filter(array_column($draft['products'], 'photo'))));
    }

    private function trackedApplication(): ?array
    {
        $access = session()->get(self::TRACKING);
        $application = $access !== null && $access['expires_at'] > time()
            ? $this->applications->trackingById($access['application_id'])
            : null;
        if ($application !== null && (int) ($access['access_version'] ?? 1) !== (int) $application['access_version']) {
            $application = null;
        }
        if ($application === null) {
            $this->clearTracking();
        }

        return $application;
    }

    private function revisionContext(): ?array
    {
        $application = $this->trackedApplication();
        if ($application === null || $application['status'] !== VendorApplicationModel::STATUS_REVISION) {
            $this->clearRevision();

            return null;
        }

        $request = $this->applications->lastRevisionRequest((int) $application['id']);
        $scope = VendorRevision::scope($request['revision_targets'] ?? null);
        if (! VendorRevision::hasTargets($scope)) {
            $this->clearRevision();

            return null;
        }

        return [$application, $scope, $request['public_note'] ?? null];
    }

    private function revisionDraft(array $application, array $scope): ?array
    {
        $draft = session()->get(self::REVISION);
        if ($draft !== null && ($draft['application_id'] !== (int) $application['id']
            || $draft['version'] !== (int) $application['version'] || $draft['scope'] !== $scope)) {
            $this->clearRevision();

            return null;
        }

        return $draft;
    }

    private function clearTracking(): void
    {
        session()->remove(self::TRACKING);
        $this->clearRevision();
    }

    private function clearRevision(): void
    {
        $draft = session()->get(self::REVISION);
        if ($draft !== null) {
            session()->remove(self::REVISION);
            $this->files->discardDraft($draft['id']);
        }
    }

    private function allowAttempt(string $action, int $limit): bool
    {
        $attempts = session()->get(self::ATTEMPTS) ?? [];
        $bucket = $attempts[$action] ?? ['count' => 0, 'expires_at' => 0];
        if ($bucket['expires_at'] <= time()) {
            $bucket = ['count' => 0, 'expires_at' => time() + 300];
        }
        if ($bucket['count'] >= $limit) {
            return false;
        }
        $bucket['count']++;
        $attempts[$action] = $bucket;
        session()->set(self::ATTEMPTS, $attempts);

        $key = 'vendor_' . $action . '_' . $this->network();

        return $this->throttle($key, $limit, 300);
    }

    private function postText(string $key, int $limit): string
    {
        $value = $this->request->getPost($key);

        return is_string($value) ? mb_substr(trim(mb_scrub($value, 'UTF-8')), 0, $limit + 1) : '';
    }

    private function statusPage(?array $application, array $inputs = [], ?string $error = null, int $status = 200): ResponseInterface
    {
        $receipt = session()->get('vendor_application_receipt');
        $prefill = $receipt !== null && $receipt['expires_at'] > time() ? $receipt['registration_number'] : '';
        $timeline = $application === null ? [] : $this->applications->publicTimeline((int) $application['id']);
        $revision = $application !== null && $application['status'] === VendorApplicationModel::STATUS_REVISION
            ? $this->applications->lastRevisionRequest((int) $application['id'])
            : null;

        return $this->render('status', 'Cek Status Pengajuan', [
            'application' => $application,
            'inputs' => $inputs + ['registration_number' => $application['registration_number'] ?? $prefill, 'email' => ''],
            'error' => $error,
            'timeline' => $timeline,
            'revision' => $revision,
            'scope' => VendorRevision::scope($revision['revision_targets'] ?? null),
        ], $status);
    }

    private function revisionPage(array $application, array $scope, ?string $note, ?array $draft, array $errors = [], int $status = 200): ResponseInterface
    {
        return $this->render('revision', 'Perbaiki Pengajuan', [
            'application' => $application,
            'scope' => $scope,
            'note' => $note,
            'draft' => $draft,
            'errors' => $errors,
            'categories' => $draft !== null && $scope['products'] ? model(PublicContentModel::class)->categories() : [],
        ], $status);
    }

    private function revisionService(): VendorRevision
    {
        return new VendorRevision(Database::connect(), $this->files);
    }

    private function goTo(string $route): ResponseInterface
    {
        return redirect()->to(url_to($route), 303)->removeHeader('Cache-Control')->setHeader('Cache-Control', 'private, no-store');
    }

    private function render(string $page, string $title, array $data, int $status): ResponseInterface
    {
        $response = $this->response->removeHeader('Cache-Control')->setHeader('Cache-Control', 'private, no-store')->setStatusCode($status);
        if ($status === 429) {
            $response->setHeader('Retry-After', '300');
        }

        return $response->setBody(view('Vendor/' . $page, $data + [
            'pageTitle' => $title,
            'activePage' => 'status',
            'formPage' => $this->request->is('post') ? url_to($page === 'revision' ? 'vendor.revision' : 'vendor.status') : null,
            'profile' => model(PublicContentModel::class)->profile(),
            'portal' => $this->portal,
        ], ['saveData' => false]));
    }
}
