<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class VendorPortal extends BaseConfig
{
    /** Seconds without activity before a draft expires. */
    public int $draftLifetime = 7200;
    /** Absolute draft age. Keep below 24 hours: older staged files are pruned. */
    public int $draftMaxLifetime = 43200;
    /** Public form limits per IP address, per hour. */
    public int $draftsPerHour = 15;
    public int $uploadsPerHour = 120;
    public int $submissionsPerHour = 15;
    /** Admin address for new-application emails. Set vendorportal.notifyEmail in .env. */
    public string $notifyEmail = '';
    public int $maxProducts = 10;
    public int $maxPhotoBytes = 3 * 1024 * 1024;
    public int $maxDocumentBytes = 5 * 1024 * 1024;
    public int $maxTotalBytes = 40 * 1024 * 1024;
    public int $trackingLifetime = 1800;

    public const DOCUMENTS = [
        'ktp' => ['label' => 'KTP penanggung jawab', 'required' => true],
        'nib' => ['label' => 'Dokumen NIB', 'required' => false],
        'npwp' => ['label' => 'Dokumen NPWP', 'required' => false],
        'company_profile' => ['label' => 'Profil perusahaan', 'required' => false],
        'certificate' => ['label' => 'Sertifikat', 'required' => false],
        'supporting_document' => ['label' => 'Dokumen pendukung lainnya', 'required' => false],
    ];
}
