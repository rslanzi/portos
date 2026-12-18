# Changelog

All notable changes to this application are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

Every pull request with a change users, operators or other developers notice adds a line to `Unreleased`, under Added, Changed, Deprecated, Removed, Fixed or Security. A release turns `Unreleased` into a dated version.

## [Unreleased]

### Changed

- **BREAKING** The application uses MySQL instead of SQLite: update the `DB_*` values in your `.env` from `.env.example`.
