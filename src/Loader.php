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

use kim\present\kortimings\command\KorTimingsCommand;
use kim\present\lib\command\translator\ClosureMessageTranslator;
use kim\present\libmultilingual\traits\MultilingualPluginTrait;
use pocketmine\command\CommandSender;
use pocketmine\lang\KnownTranslationFactory;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;

final class Loader extends PluginBase{
    use MultilingualPluginTrait;

    protected function onLoad() : void{
        $commandMap = $this->getServer()->getCommandMap();

        //Unregister "pocketmine:timings" command
        $pmTimings = $commandMap->getCommand("timings");
        if($pmTimings !== null){
            $commandMap->unregister($pmTimings);
        }

        //Register "kor:timings" command
        $commandMap->register("kor", new KorTimingsCommand());
    }

    protected function onEnable() : void{
        $translator = new ClosureMessageTranslator(function(string $id, array $params, ?CommandSender $sender) : ?string{
            $locale = $sender instanceof Player ? $sender->getLocale() : null;
            return $this->getTranslator()->hasKey($id, $locale) ? $this->translate($id, $params, $locale) : null;
        });
        $this->getServer()->getPluginManager()->registerEvents(new TimingsCompletion(
            $this,
            $this->getServer()->getLanguage()->translate(KnownTranslationFactory::pocketmine_command_timings_description()),
            $translator
        ), $this);
    }
}
