<?php

namespace App\Services;

use DateTimeInterface;
use Generator;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class MasterWorkbook
{
    public function template(array $columns, string $name): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'akademik-');
        abort_if($path === false, 500);

        $writer = new Writer;
        $writer->openToFile($path);
        try {
            $writer->getCurrentSheet()->setName('Data');
            $writer->addRow(Row::fromValues($columns, (new Style)->setFontBold()));
            $writer->addRow(Row::fromValues(array_fill(0, count($columns), ''), (new Style)->setFormat('@')));
        } finally {
            $writer->close();
        }

        clearstatcache(true, $path);

        return response()->download($path, "template-{$name}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    public function rows(UploadedFile $file, array $columns): Generator
    {
        $path = $file->getRealPath();
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            $this->invalid('File Excel tidak dapat dibuka.');
        }
        try {
            $bytes = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $bytes += $zip->statIndex($i)['size'];
                if ($i >= 1000 || $bytes > 30 * 1024 * 1024) {
                    $this->invalid('Isi file Excel terlalu besar.');
                }
            }
        } finally {
            $zip->close();
        }

        $options = new Options;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;
        $reader = new Reader($options);

        try {
            $reader->open($path);
            foreach ($reader->getSheetIterator() as $sheet) {
                $header = null;
                foreach ($sheet->getRowIterator() as $line => $row) {
                    if ($line > 3001) {
                        $this->invalid('Maksimal 3.000 baris data per file.');
                    }

                    $values = [];
                    foreach ($row->getCells() as $index => $cell) {
                        if ($cell instanceof FormulaCell) {
                            $this->invalid("Baris {$line} berisi rumus. Simpan hasilnya sebagai nilai.");
                        }

                        $value = $cell->getValue();
                        if ((is_int($value) || is_float($value)) &&
                            in_array($header[$index] ?? null, ['nim', 'nisn', 'ktp', 'hp', 'kd_mk'], true)) {
                            $this->invalid("Baris {$line} memuat nomor identitas atau kode mata kuliah dalam format angka. Gunakan format teks.");
                        }
                        $values[] = $value instanceof DateTimeInterface ? $value->format('Y-m-d') : trim((string) $value);
                    }

                    if ($header === null) {
                        while ($values !== [] && end($values) === '') {
                            array_pop($values);
                        }
                        if ($values === [] || count(array_unique($values)) !== count($values) || array_diff($values, $columns)) {
                            $this->invalid('Judul kolom Excel tidak valid. Gunakan templat yang disediakan.');
                        }
                        $header = $values;
                        continue;
                    }

                    if (! array_filter($values, fn ($value) => $value !== '')) {
                        continue;
                    }
                    if (array_filter(array_slice($values, count($header)), fn ($value) => $value !== '')) {
                        $this->invalid("Baris {$line} memiliki data di luar judul kolom.");
                    }

                    $record = [];
                    foreach ($header as $index => $column) {
                        $value = $values[$index] ?? '';
                        $record[$column] = $value === '' ? null : $value;
                    }
                    yield $line => $record;
                }
                break;
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Exception) {
            $this->invalid('Isi file XLSX tidak dapat dibaca. Simpan kembali dengan format Excel .xlsx.');
        } finally {
            $reader->close();
        }
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['excel' => $message]);
    }
}
