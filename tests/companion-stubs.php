<?php
/**
 * The functions of Honeill Visitor Country Detection that this add-on calls, declared so that PHPStan can check how
 * they are called (tests/tools/phpstan.php reads this file). Signatures only: nothing runs it, and it never ships.
 */

/** Makes sure the installed database is the edition the site needs now. */
function honeill_vcd_check_edition(): void {}

/** The visitor's address, or '' when it can't be known. */
function honeill_vcd_client_ip(): string {}

/** Where the database is, or would be. */
function honeill_vcd_db_path(): string {}

/** @param string $code */
function honeill_vcd_help_code($code): string {}

/** @param string[] $steps */
function honeill_vcd_help_steps(array $steps): string {}

/**
 * @param array<string,string> $terms
 * @param bool                 $code
 */
function honeill_vcd_help_terms(array $terms, $code = false): string {}

/** @param string $section */
function honeill_vcd_help_url($section = ''): string {}

/** The edition of the installed database, or ''. */
function honeill_vcd_installed_edition(): string {}

/** @return \MaxMind\Db\Reader|false */
function honeill_vcd_reader() {}

/** @return array{ip: string, cloudflare: bool} */
function honeill_vcd_resolve(): array {}

/** @return array<string,string> */
function honeill_vcd_settings_tabs(): array {}
