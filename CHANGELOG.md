# Changelog

## 2.0.0 (2026-11-27)

The version for the old [PocketMine-MP](https://github.com/pmmp/PocketMine-MP) API 4 is kept on the
[`legacy/pmmp-5.44`](https://github.com/presentkim-pm/kortimings/tree/legacy/pmmp-5.44) branch.

### ⚠️ Breaking changes
- Targets [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` (BedrockProtocol 64,
  Bedrock `1.26.60`) and **PHP 8.4+**.
- Distributed as a phar from GitHub Releases instead of Poggit (the old GitHub Actions artifact build is removed).
- The source files moved from `src/kim/present/kortimings/` to `src/` (`src-namespace-prefix` in `plugin.yml`);
  the namespaces are unchanged.
- `KorTimingsCommand` has no constructor arguments any more (it is always the `timings` command), and its upload
  does not use an anonymous `BulkCurlTask` class any more.

### ✨ Features
- PHPUnit tests for the Hangul conversion (every syllable is converted) and the upload request of the command.

### 🔄 Changes
- `/timings paste` follows the timings upload of the server: the report is requested asynchronously from every thread,
  uploaded as a private report with the server's default host (`timings.axolotl-pm.org`) and `timings.host` option,
  the access token is added to the link, and an invalid response is reported like the server does.
  The other modes, the permission check and the usage errors are left to the server's command.
- `composer.json` added (Composer is only used for development and testing).

### 🐛 Fixes
- `RomajaConverter` used a fractional array key (deprecated in PHP 8.1+, a failure with `failOnDeprecation`) and
  `$string[0]` on multibyte strings, so the consonant assimilation (e.g. `먹어` to `meogeo`, `합니다` to `hamnida`) never
  worked. The table entry `ㄷㅇ` had a stray space. Invalid UTF-8 no longer breaks the converter.
