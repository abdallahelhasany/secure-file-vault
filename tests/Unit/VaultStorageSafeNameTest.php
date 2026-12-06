<?php

namespace Tests\Unit;

use App\Services\VaultStorage;
use Tests\TestCase;

/**
 * The stored name is random, but the original name travels back to the browser in
 * Content-Disposition. It must not carry a path or a line break.
 */
class VaultStorageSafeNameTest extends TestCase
{
    private VaultStorage $storage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = new VaultStorage;
    }

    public function test_an_ordinary_name_is_left_alone(): void
    {
        $this->assertSame('Q3 report (final).pdf', $this->storage->safeName('Q3 report (final).pdf'));
    }

    public function test_outer_spaces_are_trimmed_and_inner_spaces_kept(): void
    {
        $this->assertSame('spaced name.txt', $this->storage->safeName('  spaced name.txt  '));
    }

    public function test_path_separators_are_replaced(): void
    {
        $this->assertSame('_.._etc_passwd', $this->storage->safeName('../../etc/passwd'));
        $this->assertSame('C:_Users_a.txt', $this->storage->safeName('C:\\Users\\a.txt'));
    }

    public function test_a_line_break_cannot_start_a_new_header(): void
    {
        $this->assertSame('invoice_X-Injected: 1.pdf', $this->storage->safeName("invoice\r\nX-Injected: 1.pdf"));
    }

    public function test_double_quotes_are_replaced(): void
    {
        $this->assertSame('say _hi_.txt', $this->storage->safeName('say "hi".txt'));
    }

    public function test_a_name_that_is_only_dots_or_spaces_falls_back(): void
    {
        $this->assertSame('download', $this->storage->safeName('   '));
        $this->assertSame('download', $this->storage->safeName('...'));
    }

    public function test_a_non_latin_name_survives(): void
    {
        $this->assertSame('تقرير.pdf', $this->storage->safeName('تقرير.pdf'));
    }
}
