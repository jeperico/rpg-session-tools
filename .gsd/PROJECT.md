# Project Vision

## What
A suite of four progressive PHP 8.3 applications themed around tabletop RPG / medieval fantasy online session tools. Each project builds on the previous week's knowledge: procedural CLI → OOP CLI → web app with PDO → full-architecture REST API with Composer/PHPUnit.

## Stack
- Language: PHP 8.3 (strict_types enforced everywhere)
- Week 1-2: CLI only, no dependencies
- Week 3: PHP + Apache/Nginx + MySQL 8.0 via PDO, no framework, no Composer
- Week 4: Composer + PSR-4 + PHPUnit 11+ + vlucas/phpdotenv + MySQL 8.0
- No full frameworks (Laravel, Symfony) in any week

## Constraints
- Week 1 is strictly procedural — no classes or objects
- Week 2 is OOP but no database, no web, no autoloading
- Week 3 uses manual `require` — no Composer
- Week 4 requires PHPUnit tests for all business logic
- All projects share consistent fantasy naming (Adventurer, Guild Master, Rune, Codex, etc.)
- Security first in Week 3+: prepared statements, CSRF, session hardening, Argon2id
- PHP 8.3 features used throughout: match, enums, readonly, constructor promotion, typed constants, #[Override], json_validate()

## Out of scope
- No JavaScript frameworks or SPAs
- No deployment automation (Docker configs are optional for local dev only)
- No CI/CD pipelines
- No external API integrations beyond the self-built REST APIs
