<?php

declare(strict_types=1);

namespace kim\present\kortimings\tests;

use kim\present\kortimings\utils\RomajaConverter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RomajaConverterTest extends TestCase{

    /** @return iterable<string, array{string, string}> */
    public static function conversionProvider() : iterable{
        yield "ascii is kept" => ["Server [Worker #1] 12.5ms", "Server [Worker #1] 12.5ms"];
        yield "empty" => ["", ""];
        yield "open syllable" => ["가", "ga"];
        yield "closing consonant" => ["한", "han"];
        yield "double consonant" => ["까치", "kkachi"];
        yield "vowels only" => ["아이", "ai"];
        yield "last syllable block" => ["힣", "hi"];
        yield "linking to a silent initial" => ["먹어", "meogeo"];
        yield "linking of a closing d" => ["닫아", "dada"];
        yield "nasal assimilation" => ["합니다", "hamnida"];
        yield "double final consonant linking" => ["읽어", "ilgeo"];
        yield "mixed text" => ["Server 서버 (12ms)", "Server seobeo (12ms)"];
        yield "other characters are kept" => ["日本語 ㄱ", "日本語 ㄱ"];
        yield "repeated letters are shortened" => ["각 까", "gak kka"];
    }

    #[DataProvider('conversionProvider')]
    public function testConvert(string $input, string $expected) : void{
        self::assertSame($expected, RomajaConverter::convert($input));
    }

    public function testInvalidUtf8IsReturnedAsIs() : void{
        self::assertSame("\xff\xfe", RomajaConverter::convert("\xff\xfe"));
    }

    /** Every syllable, alone and in front of every kind of initial consonant, can be converted without any notice. */
    public function testEveryCombinationConverts() : void{
        $initials = ["가", "나", "아", "하", "자", "라"];
        for($code = 0xAC00; $code <= 0xD7A3; ++$code){
            $syllable = mb_chr($code, "UTF-8");
            $result = RomajaConverter::convert($syllable);
            self::assertMatchesRegularExpression('/^[a-z]+$/', $result);
            foreach($initials as $next){
                self::assertMatchesRegularExpression('/^[a-z]+$/', RomajaConverter::convert($syllable . $next));
            }
        }
    }
}
