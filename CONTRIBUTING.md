# Contributing

Thank you for helping. Please write issues, pull requests and documentation in English.

## Before you start

Open an issue first for new features or changes to the API, the database or the module boundaries. See the [architecture](docs/architecture.md) and the [decisions](docs/adr/README.md).

## Working on a change

1. Follow the local setup in the [README](README.md).
2. Write a failing test, then the code. Use fictitious data only.
3. Code and identifiers are in English; user-facing text goes through `__()` with its translation in `lang/it.json`.
4. Run `vendor/bin/sail composer check`: it must pass with no ignores or skipped tests.
5. Add a line to `CHANGELOG.md` when users or operators notice the change.

Commits follow [Conventional Commits](https://www.conventionalcommits.org), for example `fix(tickets): keep internal notes out of emails`. Keep pull requests small and focused.

Contributions are released under the project license, AGPL-3.0-or-later.
