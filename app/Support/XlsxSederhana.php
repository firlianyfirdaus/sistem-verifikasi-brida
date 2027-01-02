<?php

namespace App\Support;

use RuntimeException;
use ZipArchive;

/**
 * Penulis berkas Excel (.xlsx) minimal tanpa pustaka tambahan: beberapa lembar berisi baris teks/angka,
 * baris pertama tiap lembar ditebalkan sebagai judul kolom. Butuh ekstensi PHP zip.
 */
class XlsxSederhana
{
    /** @var array<string, array<int, array<int, mixed>>> */
    protected array $lembar = [];

    public static function tersedia(): bool
    {
        return class_exists(ZipArchive::class);
    }

    /** @param array<int, array<int, mixed>> $baris */
    public function tambahLembar(string $nama, array $baris): static
    {
        // Nama lembar Excel: maksimal 31 karakter, tanpa : \ / ? * [ ]
        $nama = mb_substr(trim(preg_replace('/[:\\\\\/?*\[\]]/', ' ', $nama)), 0, 31) ?: 'Lembar'.(count($this->lembar) + 1);
        $this->lembar[$nama] = $baris;

        return $this;
    }

    public function simpan(string $path): void
    {
        if (! self::tersedia()) {
            throw new RuntimeException('Ekstensi PHP zip tidak tersedia.');
        }
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Berkas Excel tidak dapat dibuat.');
        }
        $nama = array_keys($this->lembar);
        $n = count($nama);

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .implode('', array_map(fn ($i) => '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>', range(1, max(1, $n))))
            .'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'
            .implode('', array_map(fn ($i) => '<sheet name="'.$this->xml($nama[$i]).'" sheetId="'.($i + 1).'" r:id="rId'.($i + 1).'"/>', array_keys($nama)))
            .'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .implode('', array_map(fn ($i) => '<Relationship Id="rId'.($i + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.($i + 1).'.xml"/>', array_keys($nama)))
            .'<Relationship Id="rId'.($n + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            .'<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>');
        foreach (array_values($this->lembar) as $i => $baris) {
            $zip->addFromString('xl/worksheets/sheet'.($i + 1).'.xml', $this->lembarXml($baris));
        }
        $zip->close();
    }

    protected function lembarXml(array $baris): string
    {
        $isi = '';
        foreach (array_values($baris) as $r => $sel) {
            $isi .= '<row r="'.($r + 1).'">';
            foreach (array_values($sel) as $c => $v) {
                $ref = $this->kolom($c).($r + 1);
                $gaya = $r === 0 ? ' s="1"' : '';
                if (is_int($v) || is_float($v)) {
                    $isi .= '<c r="'.$ref.'"'.$gaya.'><v>'.$v.'</v></c>';
                } elseif ($v !== null && $v !== '') {
                    $isi .= '<c r="'.$ref.'"'.$gaya.' t="inlineStr"><is><t xml:space="preserve">'.$this->xml((string) $v).'</t></is></c>';
                }
            }
            $isi .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$isi.'</sheetData></worksheet>';
    }

    protected function kolom(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26).$s;
        }

        return $s;
    }

    protected function xml(string $s): string
    {
        // Buang karakter kendali yang tidak sah di XML.
        return htmlspecialchars(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
