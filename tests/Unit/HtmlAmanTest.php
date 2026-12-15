<?php

namespace Tests\Unit;

use App\Support\HtmlAman;
use Tests\TestCase;

class HtmlAmanTest extends TestCase
{
    public function test_format_quill_tetap_utuh(): void
    {
        $html = '<p>Rapat <strong>Komite I</strong> membahas RUU</p><ol><li>Satu</li><li class="ql-indent-1">Dua</li></ol>';

        $this->assertSame($html, HtmlAman::bersihkan($html));
    }

    public function test_script_dan_event_handler_dibuang(): void
    {
        $kasus = [
            '<p>a<script>alert(1)</script>b</p>' => '<p>ab</p>',
            '<img src=x onerror=alert(1)>' => '',
            '<p onclick="alert(1)" style="color:red">klik</p>' => '<p>klik</p>',
            '<svg onload=alert(1)><circle/></svg>teks' => 'teks',
            '<iframe src="https://contoh.test"></iframe><p>sisa</p>' => '<p>sisa</p>',
            '<a href=" JaVaScRiPt:alert(1)">y</a>' => '<a>y</a>',
        ];

        foreach ($kasus as $masuk => $harap) {
            $this->assertSame($harap, HtmlAman::bersihkan($masuk), $masuk);
        }
    }

    public function test_tautan_aman_dan_teks_unicode(): void
    {
        $this->assertSame(
            '<a href="https://dpd.go.id" target="_blank" rel="noopener noreferrer">ok</a>',
            HtmlAman::bersihkan('<a href="https://dpd.go.id">ok</a>')
        );
        $this->assertSame('<p>Rapat Kerja – “RUU”</p>', HtmlAman::bersihkan('<p>Rapat Kerja – “RUU”</p>'));
    }

    public function test_agenda_risalah_dibersihkan_saat_disimpan(): void
    {
        $r = new \App\Models\Risalah();
        $r->agenda = '<p>Agenda</p><img src=x onerror=alert(1)>';

        $this->assertSame('<p>Agenda</p>', $r->getAttributes()['agenda']);
        $this->assertSame('<p>Agenda</p>', $r->agenda);
    }
}
