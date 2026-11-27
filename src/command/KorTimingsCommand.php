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
 * @noinspection PhpIllegalPsrClassPathInspection
 * @noinspection SpellCheckingInspection
 */

declare(strict_types=1);

namespace kim\present\kortimings\command;

use kim\present\kortimings\utils\RomajaConverter;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\command\defaults\TimingsCommand;
use pocketmine\lang\KnownTranslationFactory;
use pocketmine\player\Player;
use pocketmine\scheduler\BulkCurlTask;
use pocketmine\scheduler\BulkCurlTaskOperation;
use pocketmine\timings\TimingsHandler;
use pocketmine\utils\AssumptionFailedError;
use pocketmine\utils\InternetException;
use pocketmine\utils\InternetRequestResult;
use pocketmine\YmlServerProperties;

use function count;
use function http_build_query;
use function implode;
use function is_array;
use function is_int;
use function is_string;
use function json_decode;
use function str_contains;
use function strtolower;

use const CURLOPT_AUTOREFERER;
use const CURLOPT_FOLLOWLOCATION;
use const CURLOPT_HTTPHEADER;
use const CURLOPT_POST;
use const CURLOPT_POSTFIELDS;

/**
 * The "timings" command of the server, whose "paste" mode converts the Korean (Hangul) of the report to the
 * Roman alphabet before uploading it (the timings website can not display Hangul).
 * Every other mode is handled by the server's own command.
 *
 * The upload mirrors {@see TimingsCommand}: the report is requested asynchronously from all threads, uploaded
 * as a private report and the access token of the response is added to the link.
 */
final class KorTimingsCommand extends TimingsCommand{
    public const PASTE_MODE = "paste";

    public function execute(CommandSender $sender, string $commandLabel, array $args){
        //If not "paste" mode (or the timings are disabled), pass it to be processed by the server
        if(count($args) !== 1 || strtolower($args[0]) !== self::PASTE_MODE || !TimingsHandler::isEnabled()){
            return parent::execute($sender, $commandLabel, $args);
        }

        $timingsPromise = TimingsHandler::requestPrintTimings();
        Command::broadcastCommandMessage($sender, KnownTranslationFactory::pocketmine_command_timings_collect());
        $timingsPromise->onCompletion(
            fn(array $lines) => $this->uploadReport($lines, $sender),
            fn() => throw new AssumptionFailedError("This promise is not expected to be rejected")
        );

        return true;
    }

    /**
     * @param string[] $lines
     * @phpstan-param list<string> $lines
     *
     * @return string[] The form fields of the upload request
     */
    public static function createReportData(string $agent, array $lines) : array{
        return [
            "browser" => $agent,
            "data" => RomajaConverter::convert(implode("\n", $lines)),
            "private" => "true"
        ];
    }

    /** @param string[] $data */
    public static function createUploadOperation(string $host, string $agent, array $data) : BulkCurlTaskOperation{
        return new BulkCurlTaskOperation(
            "https://$host?upload=true",
            10,
            [],
            [
                CURLOPT_HTTPHEADER => [
                    "User-Agent: $agent",
                    "Content-Type: application/x-www-form-urlencoded"
                ],
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => http_build_query($data),
                CURLOPT_AUTOREFERER => false,
                CURLOPT_FOLLOWLOCATION => false
            ]
        );
    }

    /**
     * Returns the link of the uploaded report, or null if the response of the timings server is not valid.
     * The access token is only given by hosts that support private reports.
     */
    public static function parseResponse(string $host, string $body) : ?string{
        $response = json_decode($body, true);
        if(!is_array($response) || !isset($response["id"]) || (!is_int($response["id"]) && !is_string($response["id"]))){
            return null;
        }

        $url = "https://" . $host . "/?id=" . $response["id"];
        if(isset($response["access_token"]) && is_string($response["access_token"])){
            $url .= "&access_token=" . $response["access_token"];
        }
        return $url;
    }

    /**
     * @param string[] $lines
     * @phpstan-param list<string> $lines
     */
    private function uploadReport(array $lines, CommandSender $sender) : void{
        $server = $sender->getServer();
        $data = self::createReportData($agent = $server->getName() . " " . $server->getPocketMineVersion(), $lines);
        $host = $server->getConfigGroup()->getPropertyString(YmlServerProperties::TIMINGS_HOST, "timings.axolotl-pm.org");

        $server->getAsyncPool()->submitTask(new BulkCurlTask(
            [self::createUploadOperation($host, $agent, $data)],
            function(array $results) use ($sender, $host) : void{
                /** @phpstan-var array<InternetRequestResult|InternetException> $results */
                if($sender instanceof Player && !$sender->isOnline()){
                    return;
                }
                $result = $results[0];
                if($result instanceof InternetException){
                    $sender->getServer()->getLogger()->logException($result);
                    return;
                }
                $url = self::parseResponse($host, $result->getBody());
                if($url === null){
                    $sender->getServer()->getLogger()->debug("Invalid response from timings server (" . $result->getCode() . "): " . $result->getBody());
                    Command::broadcastCommandMessage($sender, KnownTranslationFactory::pocketmine_command_timings_pasteError());
                    return;
                }
                if(!str_contains($url, "&access_token=")){
                    $sender->getServer()->getLogger()->warning("Your chosen timings host does not support private reports. Anyone will be able to see your report if they guess the ID.");
                }
                Command::broadcastCommandMessage($sender, KnownTranslationFactory::pocketmine_command_timings_timingsRead($url));
            }
        ));
    }
}
