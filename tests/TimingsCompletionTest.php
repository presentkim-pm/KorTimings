<?php

declare(strict_types=1);

namespace kim\present\kortimings\tests;

use kim\present\kortimings\TimingsCompletion;
use kim\present\lib\command\listener\AvailableCommandsListener;
use kim\present\lib\command\overload\NamedOverload;
use PHPUnit\Framework\TestCase;
use pocketmine\command\CommandSender;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketAssembler;
use pocketmine\network\mcpe\protocol\serializer\AvailableCommandsPacketDisassembler;
use pocketmine\network\mcpe\protocol\types\command\CommandData;
use pocketmine\network\mcpe\protocol\types\command\CommandOverload;
use pocketmine\network\mcpe\protocol\types\command\CommandPermissions;
use pocketmine\network\mcpe\protocol\types\command\CommandParameter;
use pocketmine\plugin\Plugin;

final class TimingsCompletionTest extends TestCase{

    public function testItHasAnOverloadForEachModeOfTheServersCommand() : void{
        $completion = new TimingsCompletion($this->createStub(Plugin::class), "Records timings.");

        $names = array_map(
            static fn($overload) => $overload instanceof NamedOverload ? $overload->getName() : null,
            $completion->getCommand()->getOverloads()
        );
        self::assertSame(["on", "off", "paste", "reset", "report", "merged"], $names);
    }

    public function testItReplacesThePlaceholderOfThePacket() : void{
        $command = (new TimingsCompletion($this->createStub(Plugin::class), "Records timings."))->getCommand();
        $placeholder = new CommandOverload(false, [
            CommandParameter::standard("args", AvailableCommandsPacket::ARG_TYPE_RAWTEXT, 0, true)
        ]);
        $packet = AvailableCommandsPacketAssembler::assemble(
            [new CommandData("timings", "Records timings.", 0, CommandPermissions::NORMAL, null, [$placeholder], [])],
            [],
            []
        );

        $rewritten = AvailableCommandsListener::rewrite(
            $packet,
            static fn(string $name) => $name === "timings" ? $command : null,
            $this->createStub(CommandSender::class)
        );

        self::assertNotNull($rewritten);
        $data = AvailableCommandsPacketDisassembler::disassemble($rewritten);
        self::assertCount(6, $data->commandData[0]->overloads);
    }
}
