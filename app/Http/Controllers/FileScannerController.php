<?php

namespace App\Http\Controllers;

use App\Models\ScanHistory;
use App\Services\ClamAvScanner;
use App\Services\FileSecurityAnalyzer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FileScannerController extends Controller
{
    public function index(ClamAvScanner $clamAv): View
    {
        return view('files.index', [
            'result' => null,
            'samples' => $this->sampleLabels(),
            'avOnline' => $clamAv->isAvailable(),
        ]);
    }

    public function scan(Request $request, FileSecurityAnalyzer $analyzer, ClamAvScanner $clamAv): View
    {
        $request->validate([
            'file' => ['required', 'file', 'max:' . config('cybershield.max_upload_kb')],
        ], [
            'file.required' => 'Please choose a file to analyze.',
            'file.max'      => 'The file is too large. The limit is 10 MB.',
            'file.uploaded' => 'The upload failed. Check that the file is under 10 MB.',
        ]);

        $file = $request->file('file');

        try {
            $result = $analyzer->analyze($file);
        } finally {
            // The upload is only kept in PHP's temp folder. Remove it right away.
            $temp = $file->getRealPath();
            if ($temp && is_file($temp)) {
                @unlink($temp);
            }
        }

        $this->log($result);

        return view('files.index', [
            'result' => $result,
            'samples' => $this->sampleLabels(),
            'avOnline' => $clamAv->isAvailable(),
        ]);
    }

    /**
     * Scans a built-in harmless sample, so testing needs no files and no downloads.
     * The sample only exists in memory and is never written to disk.
     */
    public function sample(Request $request, FileSecurityAnalyzer $analyzer, ClamAvScanner $clamAv): View
    {
        $validated = $request->validate([
            'sample' => ['required', 'string', 'in:' . implode(',', array_keys($this->samples()))],
        ]);

        $sample = $this->samples()[$validated['sample']];
        $result = $analyzer->analyzeContent($sample['name'], $sample['content']);

        $this->log($result);

        return view('files.index', [
            'result' => $result,
            'samples' => $this->sampleLabels(),
            'avOnline' => $clamAv->isAvailable(),
            'sampleNote' => $sample['note'],
        ]);
    }

    private function log(array $result): void
    {
        ScanHistory::record('file', $result['name'], $result['level'], $result['score'], [
            'sha256' => $result['sha256'],
            'av'     => $result['antivirus']['status'],
        ]);
    }

    /** @return array<string, string> key => button label */
    private function sampleLabels(): array
    {
        return array_map(fn (array $sample): string => $sample['label'], $this->samples());
    }

    /**
     * Harmless built-in samples. None of them can run or harm anything.
     * The EICAR string is the standard antivirus test pattern. It is joined from
     * parts at run time so this source file is not flagged by antivirus programs.
     *
     * @return array<string, array{label: string, name: string, content: string, note: string}>
     */
    private function samples(): array
    {
        $eicar = 'X5O!P%@AP[4\PZX54(P^)7CC)7}$'
            . 'EICAR-STANDARD-ANTIVIRUS-TEST-FILE!'
            . '$H+H*';

        return [
            'normal' => [
                'label' => 'Normal text file',
                'name' => 'notes.txt',
                'content' => "Meeting notes\nBuy milk. Call Sam.\n",
                'note' => 'A normal text file. Expect a low result.',
            ],
            'double' => [
                'label' => 'Double extension (invoice.pdf.exe)',
                'name' => 'invoice.pdf.exe',
                'content' => "This is only harmless text. It is not a program.\n",
                'note' => 'Harmless text with a disguised name. Expect a high result for the double extension.',
            ],
            'mismatch' => [
                'label' => 'Wrong type (text named photo.png)',
                'name' => 'photo.png',
                'content' => "I am plain text, not a picture.\n",
                'note' => 'The name says image but the content is text. Expect a type mismatch warning.',
            ],
            'macro' => [
                'label' => 'Macro document name (budget.docm)',
                'name' => 'budget.docm',
                'content' => "Harmless text pretending to be a macro document.\n",
                'note' => 'Macro-enabled document names are flagged. Expect a medium result.',
            ],
            'eicar' => [
                'label' => 'EICAR antivirus test (needs ClamAV)',
                'name' => 'eicar_test.txt',
                'content' => $eicar,
                'note' => 'The standard harmless antivirus test pattern. ClamAV should report INFECTED. If ClamAV is not running you will see "Antivirus scan unavailable".',
            ],
        ];
    }
}
