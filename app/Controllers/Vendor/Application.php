<?php

namespace App\Controllers\Vendor;

use App\Controllers\BaseController;
use App\Models\PublicContentModel;
use App\Services\VendorFiles;
use App\Services\VendorForm;
use App\Services\VendorNotifier;
use App\Services\VendorSubmission;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Config\VendorPortal;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Throwable;

class Application extends BaseController
{
    private const DRAFT = 'vendor_application_draft';
    private const RECEIPT = 'vendor_application_receipt';
    private const TOO_MANY = 'Terlalu banyak permintaan dari jaringan ini. Data yang sudah tersimpan tetap aman. Coba lagi dalam beberapa menit.';

    protected $helpers = ['url', 'form', 'public_site'];
    private VendorPortal $portal;
    private VendorFiles $files;

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->portal = config(VendorPortal::class);
        $this->files = new VendorFiles($this->portal);
    }

    public function index(): ResponseInterface
    {
        return $this->render('index', 'Pengajuan Vendor', [
            'hasDraft' => $this->draft() !== null,
            'hasReceipt' => $this->receipt() !== null,
        ]);
    }

    public function start(): ResponseInterface
    {
        if ($this->draft() === null) {
            if ($this->isBot()) {
                return $this->goTo(url_to('public.vendor'));
            }
            if (! $this->allow('draft', $this->portal->draftsPerHour)) {
                session()->setFlashdata('vendor_notice', self::TOO_MANY);

                return $this->goTo(url_to('public.vendor'));
            }
            $this->files->pruneOccasionally();
        }
        $draft = $this->ensureDraft();

        return $this->goTo($this->stepUrl($draft['max_step']));
    }

    public function services(): ResponseInterface
    {
        $content = model(PublicContentModel::class);
        $requested = $this->request->getGet('tahap');
        $guideStep = is_string($requested) && in_array($requested, ['1', '2', '3', '4'], true) ? (int) $requested : 1;

        return $this->noStore($this->response)->setBody(view('Public/services', [
            'pageTitle' => 'Layanan', 'activePage' => 'services', 'guideStep' => $guideStep, 'isHomepagePreview' => false,
            'profile' => $content->profile(), 'hero' => $content->section('services_hero')[0] ?? [],
            'services' => $content->services(), 'titleAnimations' => $content->titleAnimations(),
        ], ['saveData' => false]));
    }

    public function legacyStep(int $step): ResponseInterface
    {
        if ($step < 1 || $step > 4) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $this->goTo(url_to('vendor.step', $step));
    }

    private function ensureDraft(): array
    {
        $draft = $this->draft();
        if ($draft === null) {
            $draft = [
                'id' => bin2hex(random_bytes(16)),
                'revision_code' => strtoupper(bin2hex(random_bytes(16))),
                'created_at' => time(),
                'last_activity' => time(),
                'max_step' => 1,
                'company' => [],
                'products' => [[]],
                'documents' => [],
            ];
            session()->set(self::DRAFT, $draft);
        }

        return $draft;
    }

    public function step(int $step): ResponseInterface
    {
        if ($step < 1 || $step > 4) {
            throw PageNotFoundException::forPageNotFound();
        }
        $draft = $this->draft();
        if ($draft === null) {
            return $this->missingDraft();
        }
        if ($step > $draft['max_step']) {
            return $this->goTo($this->stepUrl($draft['max_step']));
        }

        return $this->renderStep($step, $draft, []);
    }

    public function saveStep(int $step): ResponseInterface
    {
        if ($step < 1 || $step > 3) {
            throw PageNotFoundException::forPageNotFound();
        }
        $draft = $this->draft();
        if ($draft === null || ! $this->ownsPost($draft)) {
            return $this->missingDraft();
        }
        if ($step > $draft['max_step']) {
            return $this->goTo($this->stepUrl($draft['max_step']));
        }

        $uploads = $this->request->getFiles();
        if (VendorFiles::inRequest($uploads) && ! ($this->allow('upload', $this->portal->uploadsPerHour)
            && $this->throttle('vendor_upload_mb_' . $this->network(), $this->portal->uploadMegabytesPerDay, DAY, VendorFiles::requestMegabytes($uploads)))) {
            return $this->renderStep($step, $draft, ['submit' => self::TOO_MANY], 429);
        }

        $intent = $this->request->getPost('intent');
        $removeProduct = $this->request->getPost('remove_product');
        $removeDocument = $this->request->getPost('remove_document');
        $errors = [];

        if ($step === 1) {
            $draft['company'] = VendorForm::readFields($this->request->getPost('company'), VendorForm::COMPANY_FIELDS);
        } elseif ($step === 2) {
            $errors = $this->saveProducts($draft, $removeProduct, $intent === 'add');
        } else {
            $errors = $this->saveDocuments($draft, $removeDocument);
        }

        $editing = ($step === 2 && ($intent === 'add' || $removeProduct !== null))
            || ($step === 3 && $removeDocument !== null);
        $goingBack = $intent === 'back' && $step > 1;
        if (! $editing && ! $goingBack) {
            $errors += $this->stepErrors($step, $draft);
        }

        $draft['max_step'] = $errors === [] && ! $editing && ! $goingBack
            ? max($draft['max_step'], $step + 1)
            : min($draft['max_step'], $step);
        session()->set(self::DRAFT, $draft);

        if ($errors !== []) {
            return $this->renderStep($step, $draft, $errors);
        }
        $destination = $editing ? $step : ($goingBack ? $step - 1 : $step + 1);

        return $this->goTo($this->stepUrl($destination));
    }

    public function submit(): ResponseInterface
    {
        $receipt = $this->receipt();
        if ($receipt !== null && $this->ownsPost($receipt)) {
            return $this->goTo(url_to('vendor.success'));
        }

        $draft = $this->draft();
        if ($draft === null || ! $this->ownsPost($draft)) {
            return $this->missingDraft();
        }
        if ($draft['max_step'] !== 4) {
            return $this->goTo($this->stepUrl($draft['max_step']));
        }
        if ($this->request->getPost('consent') !== '1') {
            return $this->renderStep(4, $draft, ['consent' => 'Setujui pernyataan kebenaran data sebelum mengirim.']);
        }

        if (! $this->allow('submit', $this->portal->submissionsPerHour)) {
            return $this->renderStep(4, $draft, ['submit' => self::TOO_MANY], 429);
        }

        for ($step = 1; $step <= 3; $step++) {
            $errors = $this->stepErrors($step, $draft);
            if ($errors !== []) {
                $draft['max_step'] = $step;
                session()->set(self::DRAFT, $draft);

                return $this->renderStep($step, $draft, $errors);
            }
        }

        try {
            $receipt = (new VendorSubmission(Database::connect(), $this->files))->submit($draft);
        } catch (Throwable $error) {
            log_message('error', 'Vendor submission failed ({class}).', ['class' => $error::class]);

            return $this->renderStep(4, $draft, ['submit' => 'Pengajuan belum dapat dikonfirmasi. Draf masih tersimpan. Silakan coba kirim lagi.']);
        }

        (new VendorNotifier(Database::connect()))->submitted($receipt['registration_number']);
        session()->set(self::RECEIPT, $receipt + ['expires_at' => time() + $this->portal->draftLifetime]);
        session()->remove(self::DRAFT);
        $this->files->discardDraft($draft['id']);

        return $this->goTo(url_to('vendor.success'));
    }

    public function success(): ResponseInterface
    {
        $receipt = $this->receipt();
        if ($receipt === null) {
            return $this->goTo(url_to('public.vendor'));
        }

        return $this->render('success', 'Pengajuan Berhasil', ['receipt' => $receipt, 'activePage' => 'receipt']);
    }

    /** For shared devices: removes everything this browser session can still open. Sent applications stay. */
    public function forget(): ResponseInterface
    {
        foreach ([self::DRAFT, Tracking::REVISION] as $key) {
            $draft = session()->get($key);
            if ($draft !== null) {
                $this->files->discardDraft($draft['id']);
            }
        }
        session()->remove([self::DRAFT, self::RECEIPT, Tracking::TRACKING, Tracking::REVISION]);
        session()->regenerate(true);
        session()->setFlashdata('vendor_notice', 'Data pengajuan sudah dihapus dari perangkat ini. Pengajuan yang sudah dikirim tetap kami proses.');

        return $this->goTo(url_to('public.vendor'));
    }

    public function file(string $token): ResponseInterface
    {
        $draft = $this->draft();
        if ($draft === null || ! VendorFiles::validToken($token)) {
            throw PageNotFoundException::forPageNotFound();
        }

        foreach ($this->draftFiles($draft) as $file) {
            if (! hash_equals($file['token'], $token)) {
                continue;
            }
            $response = $this->files->stagedResponse($this->response, $draft['id'], $file);
            if ($response !== null) {
                return $response;
            }
            break;
        }

        throw PageNotFoundException::forPageNotFound();
    }

    private function saveProducts(array &$draft, mixed $remove, bool $add): array
    {
        $errors = [];
        $input = $this->request->getPost('products');

        if (is_string($remove) && preg_match('/\A[0-9]+\z/', $remove) === 1
            && isset($draft['products'][$remove]) && count($draft['products']) > 1) {
            $old = $draft['products'][$remove]['photo'] ?? null;
            if ($old !== null) {
                $this->files->discardStagedFile($draft['id'], $old);
            }
            unset($draft['products'][$remove]);
        }

        foreach (array_keys($draft['products']) as $slot) {
            // A form opened earlier in another tab may not know this product yet; keep it.
            if (! is_array($input) || ! is_array($input[$slot] ?? null)) {
                continue;
            }
            $old = $draft['products'][$slot]['photo'] ?? null;
            $fields = VendorForm::readFields($input[$slot], VendorForm::PRODUCT_FIELDS);
            $photo = $this->replaceFile($draft, $this->request->getFile("products.{$slot}.photo"), $old, true, $errors, "products.{$slot}.photo");
            $draft['products'][$slot] = $fields + ['photo' => $photo];
        }

        if ($add) {
            if (count($draft['products']) >= $this->portal->maxProducts) {
                $errors['products'] = 'Jumlah produk mencapai batas pengajuan.';
            } else {
                $slot = 0;
                while (isset($draft['products'][$slot])) {
                    $slot++;
                }
                $draft['products'][$slot] = [];
            }
        }

        return $errors;
    }

    private function saveDocuments(array &$draft, mixed $remove): array
    {
        $errors = [];

        foreach (VendorPortal::DOCUMENTS as $type => $requirement) {
            $old = $draft['documents'][$type] ?? null;
            if ($remove === $type) {
                if ($old !== null) {
                    $this->files->discardStagedFile($draft['id'], $old);
                }
                unset($draft['documents'][$type]);
                continue;
            }
            $file = $this->replaceFile($draft, $this->request->getFile("documents.{$type}"), $old, false, $errors, "documents.{$type}");
            if ($file !== null) {
                $draft['documents'][$type] = $file;
            }
        }

        return $errors;
    }

    private function replaceFile(
        array $draft,
        ?UploadedFile $upload,
        ?array $old,
        bool $photo,
        array &$errors,
        string $field,
    ): ?array {
        if ($upload === null || $upload->getError() === UPLOAD_ERR_NO_FILE) {
            return $old;
        }

        $used = array_sum(array_column($this->draftFiles($draft), 'size_bytes'));
        try {
            return $this->files->replace($draft['id'], $upload, $old, $photo, $used);
        } catch (InvalidArgumentException $error) {
            $errors[$field] = $error->getMessage();

            return $old;
        } catch (Throwable $error) {
            log_message('error', 'Vendor staging failed ({class}).', ['class' => $error::class]);
            $errors[$field] = 'Berkas belum dapat disimpan. Silakan coba lagi.';

            return $old;
        }

    }

    private function stepErrors(int $step, array $draft): array
    {
        if ($step === 1) {
            return VendorForm::companyErrors($draft['company']);
        }

        if ($step === 2) {
            $categoryIds = array_map('strval', array_column(model(PublicContentModel::class)->categories(), 'id'));
            $errors = VendorForm::productErrors($draft['products'], $categoryIds, $this->portal->maxProducts);
            foreach ($draft['products'] as $slot => $product) {
                if (! empty($product['photo']) && ! is_file($this->files->stagedPath($draft['id'], $product['photo']))) {
                    $errors["products.{$slot}.photo"] = 'Foto belum tersedia. Unggah kembali foto produk.';
                }
            }

            return $errors;
        }

        $errors = [];
        foreach (VendorPortal::DOCUMENTS as $type => $requirement) {
            $file = $draft['documents'][$type] ?? null;
            if ($file === null && $requirement['required']) {
                $errors["documents.{$type}"] = $requirement['label'] . ' wajib diunggah.';
            } elseif ($file !== null && ! is_file($this->files->stagedPath($draft['id'], $file))) {
                $errors["documents.{$type}"] = 'Berkas belum tersedia. Unggah kembali atau hapus berkas opsional.';
            }
        }

        return $errors;
    }

    private function draftFiles(array $draft): array
    {
        return array_merge(array_values($draft['documents']), array_values(array_filter(array_column($draft['products'], 'photo'))));
    }

    private function draft(): ?array
    {
        $draft = session()->get(self::DRAFT);
        if ($draft === null) {
            return null;
        }
        $now = time();
        if (($draft['last_activity'] ?? $draft['created_at']) + $this->portal->draftLifetime <= $now
            || $draft['created_at'] + $this->portal->draftMaxLifetime <= $now) {
            $this->files->discardDraft($draft['id']);
            session()->remove(self::DRAFT);

            return null;
        }
        $draft['last_activity'] = $now;
        session()->set(self::DRAFT, $draft);

        return $draft;
    }

    private function receipt(): ?array
    {
        $receipt = session()->get(self::RECEIPT);
        if ($receipt !== null && $receipt['expires_at'] <= time()) {
            session()->remove(self::RECEIPT);

            return null;
        }

        return $receipt;
    }

    /** People never see this field; only automated form fillers complete it. */
    private function isBot(): bool
    {
        $value = $this->request->getPost('situs_tambahan');

        return $value !== null && $value !== '';
    }

    private function allow(string $action, int $perHour): bool
    {
        return $this->throttle('vendor_' . $action . '_' . $this->network(), $perHour, HOUR);
    }

    private function ownsPost(array $record): bool
    {
        $id = $this->request->getPost('draft_id');

        return is_string($id) && hash_equals($record['id'], $id);
    }

    private function missingDraft(): ResponseInterface
    {
        session()->setFlashdata('vendor_notice', 'Draf tidak tersedia atau sudah kedaluwarsa. Mulai atau buka kembali pengajuan dari halaman ini.');

        return $this->goTo(url_to('public.vendor'));
    }

    private function stepUrl(int $step): string
    {
        return url_to('vendor.step', $step);
    }

    private function goTo(string $url): ResponseInterface
    {
        return $this->noStore(redirect()->to($url, 303));
    }

    private function noStore(ResponseInterface $response): ResponseInterface
    {
        return $response->removeHeader('Cache-Control')->setHeader('Cache-Control', 'private, no-store');
    }

    private function renderStep(int $step, array $draft, array $errors = [], ?int $status = null): ResponseInterface
    {
        $titles = [1 => 'Identitas Perusahaan', 2 => 'Informasi Produk', 3 => 'Kelengkapan Dokumen', 4 => 'Review Pengajuan'];

        $data = [
            'step' => $step,
            'steps' => $titles,
            'draft' => $draft,
            'errors' => $errors,
            'categories' => $step === 2 || $step === 4 ? model(PublicContentModel::class)->categories() : [],
            'formAction' => $step === 4 ? url_to('vendor.submit') : $this->stepUrl($step),
            'previousStepUrl' => $this->stepUrl(3),
            'formPage' => $this->request->is('post') ? $this->stepUrl($step) : null,
        ];

        return $this->render('step', $titles[$step], $data, $status ?? ($errors === [] ? 200 : 422));
    }

    private function render(string $view, string $title, array $data, int $status = 200): ResponseInterface
    {
        return $this->noStore($this->response)->setStatusCode($status)->setBody(view('Vendor/' . $view, $data + [
            'pageTitle' => $title,
            'activePage' => 'vendor',
            'profile' => model(PublicContentModel::class)->profile(),
            'portal' => $this->portal,
        ], ['saveData' => false]));
    }
}
