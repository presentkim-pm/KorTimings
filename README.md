<!-- PROJECT BADGES -->
<div align="center">

![Version][version-badge]
[![Stars][stars-badge]][stars-url]
[![License][license-badge]][license-url]

</div>


<!-- PROJECT LOGO -->
<br />
<div align="center">
  <h3>KorTimings</h3>
  <p align="center">
    Converts the Korean (Hangul) of timings reports automatically, for axolotl-pm/PocketMine-MP.<br />
    타이밍 보고서의 한글을 자동으로 변환해서 처리해주는 플러그인

[Contact to me][author-discord] · [Report a bug][issues-url] · [Request a feature][issues-url]

  </p>
</div>


<!-- ABOUT THE PROJECT -->

### Overview

- **What it does**
  - The timings website can not display Hangul, so reports of servers with Korean plugin, world or player names are
    unreadable. This plugin replaces the server's `/timings` command and converts the Hangul syllables of the report
    to the Roman alphabet (e.g. `서버` becomes `seobeo`) before `/timings paste` uploads it.
  - The other modes (`on`, `off`, `reset`, `report`, `merged`) are handled by the server's own command, and the upload
    works as the server's: the report is collected from all threads and uploaded as a private report to
    `timings.host` of `pocketmine.yml` (the default host of the server).
- **Key concepts**
  - `Loader` – unregisters the server's `timings` command and registers `KorTimingsCommand` (`kor:timings`).
  - `KorTimingsCommand` – extends the server's `TimingsCommand` and takes over `paste`.
  - `TimingsCompletion` – tells the clients the modes (`on`, `off`, `paste`, `reset`, `report`, `merged`) so they are
    autocompleted. It uses [presentkim/libcommand](https://github.com/presentkim-pm/libcommand) `^3.1`: the overloads are
    merged into the command list the server sends, so other plugins' autocompletion is kept. The command itself still runs
    as before.
  - `RomajaConverter::convert()` – Hangul to Roman alphabet conversion, with the consonant assimilation of Korean pronunciation.

---

### Installation & Requirements

- **Server**
  - [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` or higher (`plugin.yml` `api: [5.51.0]`),
    which uses BedrockProtocol 64 (Bedrock `1.26.60`).
  - PHP `8.4` or higher.
- **Installation**
  - Download `KorTimings.phar` from [GitHub Releases][releases-url] and place it into your server's `plugins` directory.
  - Restart the server; the plugin will load automatically according to `plugin.yml`.
- **Old versions**
  - The version for the old PocketMine-MP API 4 (`1.0.0`) is kept on the
    [`legacy/pmmp-5.44`](https://github.com/presentkim-pm/kortimings/tree/legacy/pmmp-5.44) branch.
- **Development**
  - `composer install` then `composer test` runs the PHPUnit tests.

---

### Usage

- `/timings on`, `/timings off`, `/timings reset`, `/timings report`, `/timings merged` – same as the server's command.
- `/timings paste` – uploads the timings report with its Hangul converted, and prints the link.
- The modes are autocompleted in the client, and the description of the command is shown in Korean to players whose
  language is Korean (`resources/locale`).
- Permission: `pocketmine.command.timings` (the server's own permission for the command).

---

### License

Distributed under the **LGPL-3.0-or-later**. See [`LICENSE`][license-url] for more information.


<!-- MARKDOWN LINKS & IMAGES -->

[author-discord]: https://discordapp.com/users/345772340279508993

[version-badge]: https://img.shields.io/github/v/release/presentkim-pm/kortimings?display_name=tag&style=for-the-badge&label=VERSION

[stars-badge]: https://img.shields.io/github/stars/presentkim-pm/kortimings.svg?style=for-the-badge

[license-badge]: https://img.shields.io/github/license/presentkim-pm/kortimings.svg?style=for-the-badge

[stars-url]: https://github.com/presentkim-pm/kortimings/stargazers

[releases-url]: https://github.com/presentkim-pm/kortimings/releases

[issues-url]: https://github.com/presentkim-pm/kortimings/issues

[license-url]: https://github.com/presentkim-pm/kortimings/blob/main/LICENSE
