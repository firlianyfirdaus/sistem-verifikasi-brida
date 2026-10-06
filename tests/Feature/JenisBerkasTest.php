<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Support\JenisBerkas;

class JenisBerkasTest extends TestCase
{
    public function test_mendeteksi_pdf_dari_magic_bytes()
    {
        $content = "%PDF-1.4\n%...\n...";
        $this->assertEquals('pdf', JenisBerkas::deteksi($content)['ext']);
    }

    public function test_mendeteksi_jpg_dari_magic_bytes()
    {
        $content = "\xFF\xD8\xFF\xE0\x00\x10JFIF\x00\x01\x01\x01\x00\x60\x00\x60\x00\x00...";
        $this->assertEquals('jpg', JenisBerkas::deteksi($content)['ext']);
    }

    public function test_mendeteksi_png_dari_magic_bytes()
    {
        $content = "\x89\x50\x4E\x47\x0D\x0A\x1A\x0A...";
        $this->assertEquals('png', JenisBerkas::deteksi($content)['ext']);
    }

    public function test_mendeteksi_mp4_dari_magic_bytes()
    {
        $content = "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00";
        $this->assertEquals('mp4', JenisBerkas::deteksi($content)['ext']);
    }

    public function test_mendeteksi_mov_dari_magic_bytes()
    {
        $content = "\x00\x00\x00\x14moovqt  \x00\x00\x00\x00";
        $this->assertEquals('mov', JenisBerkas::deteksi($content)['ext']);
    }

    public function test_mengembalikan_unknown_untuk_file_lain()
    {
        $content = "PK\x03\x04..."; // zip/docx
        $this->assertNull(JenisBerkas::deteksi($content));
    }
}
