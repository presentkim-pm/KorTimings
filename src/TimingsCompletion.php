<?php

/**
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author  PresentKim (debe3721@gmail.com)
 * @link    https://github.com/PresentKim
 * @license https://www.gnu.org/licenses/lgpl-3.0 LGPL-3.0 License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection SpellCheckingInspection
 */

declare(strict_types=1);

namespace kim\present\kortimings;

use kim\present\lib\command\BaseCommand;
use kim\present\lib\command\config\CommandConfigData;
use kim\present\lib\command\listener\AvailableCommandsListener;
use kim\present\lib\command\translator\MessageTranslator;
use pocketmine\command\Command;
use pocketmine\event\Listener;
use pocketmine\event\server\DataPacketSendEvent;
use pocketmine\network\mcpe\protocol\AvailableCommandsPacket;
use pocketmine\plugin\Plugin;
use pocketmine\Server;

use function array_values;
use function count;

/**
 * Tells the clients what the "timings" command takes (on, off, paste, ...) so they can autocomplete it.
 *
 * The server sends every command with one placeholder argument, and the command itself ({@see KorTimingsCommand})
 * is the server's own command, not a libcommand one. So the overloads are described by a
 * {@see BaseCommand} that is never registered: it only lives here, and libcommand merges its overloads into the
 * `AvailableCommandsPacket` the same way it does for its own commands (what other plugins put there is kept).
 * Nothing is executed through it.
 */
final class TimingsCompletion implements Listener{
    /** The modes of the server's "timings" command */
    public const array MODES = ["on", "off", "paste", "reset", "report", "merged"];

    private readonly BaseCommand $command;

    /**
     * @param string $description the description of the server's "timings" command as the clients get it (in the
     *                            language of the server). libcommand replaces it with the translation only when the
     *                            packet still has this text.
     */
    public function __construct(Plugin $plugin, string $description, ?MessageTranslator $translator = null){
        $command = new BaseCommand(
            "timings",
            $plugin,
            new CommandConfigData("timings", ["name" => "timings"]),
            $translator
        );
        foreach(self::MODES as $mode){
            $command->addNamedOverload($mode);
        }
        $command->setDescription($description);
        $this->command = $command;
    }

    public function getCommand() : BaseCommand{
        return $this->command;
    }

    /** @priority HIGHEST */
    public function onDataPacketSend(DataPacketSendEvent $event) : void{
        $targets = $event->getTargets();
        //the description depends on the player, so only a packet for a single player is personalized
        $player = count($targets) === 1 ? $targets[0]->getPlayer() : null;
        $commandMap = Server::getInstance()->getCommandMap();
        $lookup = fn(string $name) : ?Command => $name === "timings" && $commandMap->getCommand($name) instanceof KorTimingsCommand
            ? $this->command
            : null;

        $packets = $event->getPackets();
        $changed = false;
        foreach($packets as $index => $packet){
            if($packet instanceof AvailableCommandsPacket){
                $rewritten = AvailableCommandsListener::rewrite($packet, $lookup, $player);
                if($rewritten !== null){
                    $packets[$index] = $rewritten;
                    $changed = true;
                }
            }
        }
        if($changed){
            $event->setPackets(array_values($packets));
        }
    }
}
