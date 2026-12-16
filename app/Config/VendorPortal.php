<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class VendorPortal extends BaseConfig
{
    public int $draftLifetime = 7200;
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
