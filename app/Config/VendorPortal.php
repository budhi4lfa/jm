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
    /** Megabytes per IP address, per day, so one visitor cannot fill the shared storage with unsent drafts. */
    public int $uploadMegabytesPerDay = 400;
    public int $submissionsPerHour = 15;
    /** Admin address for new-application emails. Set vendorportal.notifyEmail in .env. */
    public string $notifyEmail = '';
    /**
     * ClamAV daemon that scans vendor uploads, for example unix:///run/clamav/clamd.ctl or tcp://127.0.0.1:3310.
     * Set vendorportal.clamavAddress in .env. Empty: no scanning.
     */
    public string $clamavAddress = '';
    public int $maxProducts = 10;
    public int $maxPhotoBytes = 3 * 1024 * 1024;
    public int $maxDocumentBytes = 5 * 1024 * 1024;
    public int $maxTotalBytes = 40 * 1024 * 1024;
    /** All vendor files together, drafts included. Set vendorportal.maxStorageBytes in .env to fit the hosting quota. */
    public int $maxStorageBytes = 5 * 1024 * 1024 * 1024;
    /** Uploads stop below this free disk space, so sessions and logs can still be written. */
    public int $minFreeBytes = 500 * 1024 * 1024;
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
