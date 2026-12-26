<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class FileUploaderService
{
    private string $uploadsBaseDir;

    public function __construct(
        private SluggerInterface $slugger,
        string $projectDir
    ) {
        $this->uploadsBaseDir = $projectDir . '/public/uploads';
    }

    public function uploadCv(UploadedFile $file): ?string
    {
        // ── 1. MIME type check using the real file content (not client header) ──
        // finfo reads the magic bytes — cannot be spoofed by renaming a .exe to .pdf
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($file->getPathname());

        if ($realMime !== 'application/pdf') {
            throw new \InvalidArgumentException(
                'Format non accepté. Votre CV doit être un fichier PDF valide (application/pdf détecté : ' . $realMime . ').'
            );
        }

        // ── 2. Size check: max 5 MB ──
        if ($file->getSize() > 5 * 1024 * 1024) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Le fichier est trop volumineux (%.1f Mo). La taille maximale autorisée est 5 Mo.',
                    $file->getSize() / (1024 * 1024)
                )
            );
        }

        // ── 3. Safe random filename (never expose the original name on disk) ──
        $targetDir = $this->uploadsBaseDir . '/cvs';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        // bin2hex(random_bytes) → unguessable, no path-traversal risk
        $fileName = bin2hex(random_bytes(16)) . '.pdf';

        try {
            $file->move($targetDir, $fileName);
        } catch (FileException $e) {
            throw new \InvalidArgumentException('Une erreur est survenue lors de l\'enregistrement du fichier. Veuillez réessayer.');
        }

        return 'uploads/cvs/' . $fileName;
    }

    public function uploadLogo(UploadedFile $file): ?string
    {
        $allowedExtensions = ['png', 'jpg', 'jpeg', 'svg', 'webp'];
        $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());

        if (!in_array($ext, $allowedExtensions, true)) {
            throw new \InvalidArgumentException('Format de fichier non supporté. Formats acceptés : PNG, JPG, SVG, WEBP.');
        }

        // Limit 3MB
        if ($file->getSize() > 3 * 1024 * 1024) {
            throw new \InvalidArgumentException('Le logo dépasse la taille maximale autorisée (3 Mo).');
        }

        $targetDir = $this->uploadsBaseDir . '/logos';
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $this->slugger->slug($originalFilename);
        $fileName = $safeFilename . '-' . uniqid() . '.' . $ext;

        try {
            $file->move($targetDir, $fileName);
        } catch (FileException $e) {
            return null;
        }

        return 'uploads/logos/' . $fileName;
    }
}
