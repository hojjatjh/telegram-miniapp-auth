<?php

declare(strict_types=1);

namespace Hojjatjh\TelegramMiniAppAuth\Tests\Unit;

use Hojjatjh\TelegramMiniAppAuth\Exceptions\InvalidInitDataException;
use Hojjatjh\TelegramMiniAppAuth\Validation\InitDataParser;
use PHPUnit\Framework\TestCase;

final class InitDataParserTest extends TestCase
{
    private InitDataParser $parser;

    protected function setUp(): void
    {
        $this->parser = new InitDataParser();
    }

    public function test_parses_query_string_fields(): void
    {
        $data = $this->parser->parse('auth_date=1700000000&hash=abc&query_id=xyz');

        self::assertSame('1700000000', $data['auth_date']);
        self::assertSame('abc', $data['hash']);
        self::assertSame('xyz', $data['query_id']);
    }

    public function test_rejects_empty_input(): void
    {
        $this->expectException(InvalidInitDataException::class);
        $this->parser->parse('   ');
    }

    public function test_rejects_missing_hash(): void
    {
        $this->expectException(InvalidInitDataException::class);
        $this->parser->parse('auth_date=1700000000');
    }

    public function test_rejects_nested_fields(): void
    {
        $this->expectException(InvalidInitDataException::class);
        $this->parser->parse('user[id]=1&hash=abc');
    }
}