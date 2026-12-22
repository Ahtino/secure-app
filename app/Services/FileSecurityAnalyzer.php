<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

/**
 * Level 1 (basic analysis) + Level 2 (ClamAV) file checks.
 * The file is only READ. It is never executed, opened, previewed,
 * extracted or stored.
 */
class FileSecurityAnalyzer
{
    private const DANGEROUS = [
        'exe', 'dll', 'com', 'scr', 'bat', 'cmd', 'ps1', 'vbs', 'vbe', 'js', 'jse',
        'wsf', 'wsh', 'hta', 'msi', 'msp', 'apk', 'jar', 'sh', 'php', 'phtml',
        'lnk', 'reg', 'pif', 'cpl', 'msc',
    ];

    private const MACRO_OFFICE = ['docm', 'xlsm', 'pptm', 'dotm', 'xlam'];

    private const ARCHIVES = ['zip', 'rar', '7z', 'tar', 'gz', 'tgz', 'bz2', 'cab', 'iso', 'img', 'vhd'];

    // Extensions attackers put in front of a real executable extension.
    private const DECOY = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'rtf', 'csv',
        'jpg', 'jpeg', 'png', 'gif', 'mp3', 'mp4', 'zip',
    ];

    private const EXECUTABLE_MIMES = [
        'application/x-dosexec', 'application/x-msdownload', 'application/x-executable',
        'application/x-sharedlib', 'application/x-pie-executable', 'application/x-mach-binary',
        'application/vnd.microsoft.portable-executable',
    ];

    private const SCRIPT_MIMES = [
        'text/x-shellscript', 'text/x-php', 'text/x-msdos-batch', 'application/x-httpd-php',
    ];

    private const TEXT_EXTENSIONS = ['txt', 'csv', 'md', 'log', 'json', 'xml'];

    /** Expected server-detected MIME types for common extensions. */
    private const EXPECTED_MIME = [
        'pdf'  => ['application/pdf'],
        'png'  => ['image/png'],
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'gif'  => ['image/gif'],
        'webp' => ['image/webp'],
        'zip'  => ['application/zip', 'application/x-zip-compressed'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
        'doc'  => ['application/msword', 'application/vnd.ms-office', 'application/CDFV2', 'application/x-ole-storage'],
        'xls'  => ['application/vnd.ms-excel', 'application/vnd.ms-office', 'application/CDFV2', 'application/x-ole-storage'],
        'ppt'  => ['application/vnd.ms-powerpoint', 'application/vnd.ms-office', 'application/CDFV2', 'application/x-ole-storage'],
    ];

    public function __construct(private readonly ClamAvScanner $clamAv)
    {
    }

    public function analyze(UploadedFile $file): array
    {
        $path     = $file->getRealPath();
        $detected = 'unknown';
        $sha256   = null;
        if ($path && is_file($path)) {
            $detected = (new \finfo(FILEINFO_MIME_TYPE))->file($path) ?: 'unknown';
            $sha256   = hash_file('sha256', $path);
        }

        return $this->inspect(
            basename($file->getClientOriginalName()),
            $file->getClientMimeType() ?: 'unknown',
            (int) $file->getSize(),
            $detected,
            $sha256,
            fn (): array => $this->clamAv->scan($path)
        );
    }

    /** Analyzes built-in sample content that only exists in memory (no file is written). */
    public function analyzeContent(string $name, string $content): array
    {
        return $this->inspect(
            $name,
            'sample (built in)',
            strlen($content),
            (new \finfo(FILEINFO_MIME_TYPE))->buffer($content) ?: 'unknown',
            hash('sha256', $content),
            fn (): array => $this->clamAv->scanString($content)
        );
    }

    private function inspect(string $name, string $reported, int $size, string $detected, ?string $sha256, callable $antivirus): array
    {
        $ext     = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $score   = 0;
        $reasons = [];

        // 1. Dangerous extension
        if (in_array($ext, self::DANGEROUS, true)) {
            $score += 60;
            $reasons[] = ".{$ext} files can run code on your computer (executable or script type).";
        }

        // 2. Double extension, e.g. invoice.pdf.exe
        $parts = explode('.', strtolower($name));
        if (count($parts) >= 3) {
            $last   = end($parts);
            $before = $parts[count($parts) - 2];
            if (in_array($before, self::DECOY, true) && in_array($last, self::DANGEROUS, true)) {
                $score += 70;
                $reasons[] = "Double extension: the name looks like a .{$before} file but really ends in .{$last}.";
            }
        }

        // 3. Hidden characters used to fake an extension (right-to-left override)
        if (preg_match('/\x{202E}/u', $name)) {
            $score += 60;
            $reasons[] = 'The file name contains a hidden right-to-left override character that can disguise the real extension.';
        }

        // 4. Macro-enabled Office documents and archives
        if (in_array($ext, self::MACRO_OFFICE, true)) {
            $score += 35;
            $reasons[] = 'Macro-enabled Office documents can run code when macros are enabled.';
        }
        if (in_array($ext, self::ARCHIVES, true)) {
            $score += 25;
            $reasons[] = 'Archives and disk images can hide other files inside them. CyberShield does not open or extract them.';
        }

        // 5. Content type checks (server-detected, not trusted from the browser)
        if ($size === 0) {
            $reasons[] = 'The file is empty, so its content type could not be checked.';
        } else {
            if (in_array($detected, self::EXECUTABLE_MIMES, true) && ! in_array($ext, self::DANGEROUS, true)) {
                $score += 70;
                $reasons[] = "The content is an executable program, but the name ends in .{$ext}. This is a classic disguise.";
            } elseif (in_array($detected, self::SCRIPT_MIMES, true) && ! in_array($ext, self::DANGEROUS, true)) {
                $score += 40;
                $reasons[] = "The content looks like a script, but the name ends in .{$ext}.";
            } elseif ($this->mimeMismatch($ext, $detected)) {
                $score += 30;
                $reasons[] = "File type mismatch: the name says .{$ext}, but the content looks like {$detected}.";
            }
        }

        $basicLevel = $this->level($score);

        // 6. Level 2: ClamAV antivirus
        $av            = ['status' => 'unavailable', 'message' => 'Antivirus scan unavailable.', 'signature' => null];
        $avUnavailable = false;
        try {
            $av = $antivirus();
            if ($av['status'] === 'infected') {
                $score = 100;
                $reasons[] = 'ClamAV detected a known malware signature' . ($av['signature'] ? ": {$av['signature']}." : '.');
            }
        } catch (\Throwable $e) {
            $avUnavailable = true;
            $av = [
                'status'    => 'unavailable',
                'message'   => 'Antivirus scan unavailable. ' . $e->getMessage(),
                'signature' => null,
            ];
            $reasons[] = 'Antivirus scan unavailable: ClamAV could not be reached, so only basic analysis was done.';
        }

        if (! $reasons) {
            $reasons[] = 'No basic warning signs were found. This does not guarantee the file is safe.';
        }

        $score = min(100, $score);
        $level = $this->level($score);

        return [
            'name'           => $name,
            'extension'      => $ext !== '' ? $ext : 'none',
            'reported_mime'  => $reported,
            'detected_mime'  => $detected,
            'size'           => $size,
            'sha256'         => $sha256,
            'score'          => $score,
            'level'          => $level,
            'class'          => $this->cssClass($level),
            'basic_level'    => $basicLevel,
            'reasons'        => $reasons,
            'antivirus'      => $av,
            'av_unavailable' => $avUnavailable,
            'recommendations' => $this->recommendations($level),
        ];
    }

    private function mimeMismatch(string $ext, string $detected): bool
    {
        if ($detected === 'unknown') {
            return false;
        }

        if (in_array($ext, self::TEXT_EXTENSIONS, true)) {
            return ! (str_starts_with($detected, 'text/') || in_array($detected, ['application/json', 'application/xml'], true));
        }

        if (isset(self::EXPECTED_MIME[$ext])) {
            return ! in_array($detected, self::EXPECTED_MIME[$ext], true);
        }

        return false;
    }

    private function level(int $score): string
    {
        return $score >= 60 ? 'High' : ($score >= 25 ? 'Medium' : 'Low');
    }

    private function cssClass(string $level): string
    {
        return ['High' => 'danger', 'Medium' => 'warning', 'Low' => 'success'][$level];
    }

    private function recommendations(string $level): array
    {
        $tips = [
            'Never open or run a file you did not expect, even if a scan looks clean.',
            'Confirm with the sender through another channel (call or in person) before opening attachments.',
            'Keep your operating system and applications updated.',
            'Antivirus scanning cannot guarantee complete protection. It only detects known signatures.',
        ];

        if ($level === 'High') {
            array_unshift($tips, 'Do not open this file. Delete it, or send it to your IT or security contact.');
        } elseif ($level === 'Medium') {
            array_unshift($tips, 'Treat this file with caution and verify where it came from before opening it.');
        }

        return $tips;
    }
}
