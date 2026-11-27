<?php

declare(strict_types=1);

namespace kim\present\kortimings\tests;

use kim\present\kortimings\command\KorTimingsCommand;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use pocketmine\command\CommandSender;
use pocketmine\command\utils\InvalidCommandSyntaxException;
use pocketmine\lang\Translatable;
use pocketmine\permission\DefaultPermissionNames;
use pocketmine\permission\DefaultPermissions;
use pocketmine\permission\PermissionManager;

final class KorTimingsCommandTest extends TestCase{

    protected function setUp() : void{
        parent::setUp();

        // The server registers its permissions before it creates the commands
        if(PermissionManager::getInstance()->getPermission(DefaultPermissionNames::COMMAND_TIMINGS) === null){
            DefaultPermissions::registerCorePermissions();
        }
    }

    public function testItReplacesTheServersTimingsCommand() : void{
        $command = new KorTimingsCommand();

        self::assertSame("timings", $command->getName());
        self::assertSame(DefaultPermissionNames::COMMAND_TIMINGS, $command->getPermissions()[0]);
    }

    public function testReportDataIsConvertedAndPrivate() : void{
        $data = KorTimingsCommand::createReportData("axolotl-pm 5.51.2", ["Minecraft", "서버 시간 12ms"]);

        self::assertSame([
            "browser" => "axolotl-pm 5.51.2",
            "data" => "Minecraft\nseobeo sigan 12ms",
            "private" => "true"
        ], $data);
    }

    public function testUploadOperation() : void{
        $operation = KorTimingsCommand::createUploadOperation("timings.example.org", "Agent 1", ["data" => "a b", "private" => "true"]);

        self::assertSame("https://timings.example.org?upload=true", $operation->getPage());
        self::assertSame(10.0, $operation->getTimeout());
        $options = $operation->getExtraOpts();
        self::assertSame("data=a+b&private=true", $options[CURLOPT_POSTFIELDS]);
        self::assertSame(["User-Agent: Agent 1", "Content-Type: application/x-www-form-urlencoded"], $options[CURLOPT_HTTPHEADER]);
        self::assertTrue($options[CURLOPT_POST]);
        self::assertFalse($options[CURLOPT_FOLLOWLOCATION]);
    }

    /** @return iterable<string, array{string, ?string}> */
    public static function responseProvider() : iterable{
        yield "private report" => ['{"id":"abc","access_token":"tok"}', "https://t.example/?id=abc&access_token=tok"];
        yield "integer id" => ['{"id":42}', "https://t.example/?id=42"];
        yield "host without private reports" => ['{"id":"abc"}', "https://t.example/?id=abc"];
        yield "no id" => ['{"error":"x"}', null];
        yield "array id" => ['{"id":[1]}', null];
        yield "not json" => ['<html>', null];
        yield "json scalar" => ['5', null];
    }

    #[DataProvider('responseProvider')]
    public function testParseResponse(string $body, ?string $expected) : void{
        self::assertSame($expected, KorTimingsCommand::parseResponse("t.example", $body));
    }

    public function testPasteWhileDisabledIsLeftToTheServer() : void{
        $messages = [];
        $sender = $this->createStub(CommandSender::class);
        $sender->method('sendMessage')->willReturnCallback(function(Translatable|string $message) use (&$messages) : void{
            $messages[] = $message;
        });

        self::assertTrue((new KorTimingsCommand())->execute($sender, "timings", ["paste"]));

        self::assertCount(1, $messages);
        self::assertInstanceOf(Translatable::class, $messages[0]);
        self::assertSame("pocketmine.command.timings.timingsDisabled", $messages[0]->getText());
    }

    public function testWrongUsageIsLeftToTheServer() : void{
        $this->expectException(InvalidCommandSyntaxException::class);
        (new KorTimingsCommand())->execute($this->createStub(CommandSender::class), "timings", ["paste", "extra"]);
    }
}
