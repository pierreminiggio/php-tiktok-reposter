# AGENTS.md

Working rules and knowledge for **tiktok-reposter (`pierreminiggio/tiktok-reposter`), the code shared by the TikTok reposting projects**.

## Delivery workflow (mandatory, every time changes are made)

1. **Return a zip of the changes**: every file **created or edited**, under its proper relative path from the root of this repository, no extra top-level folder, so it can be dragged and dropped onto it. Even if only one file changed. Do not include unchanged files. (The very first delivery is the whole repository.)
2. **List deletions as `rm` commands in chat** (paths relative to the root), or say explicitly that there is nothing to delete.
3. **Say whether a database migration is needed** (and give it) in the same reply. A migration also updates the SQL of `README.md`.
4. **Rehearse the delivery**: unzip all the zips delivered so far into a clean copy, apply the `rm` commands, run the tests there.
5. **Composer**: only `composer.json` is delivered (never `vendor/`, never a lock file). When `require` changes, say which `composer update` command to run.
6. **Say what was not tested.** The tests use fakes: whatever only a real account, token, TikTok download or server can prove is listed as still to confirm.

## Development method

- **TDD** for every new feature and bugfix: red (a failing test that describes the behaviour or reproduces the bug), green (minimum code), refactor. No behaviour change without a test. Tests ship in the same zip as the code they cover.
- **Tests**: PHPUnit `^9.5` (`composer test`). No network, no real database, no `sleep()` in a test.
- **PHP 8.0 minimum**: no 8.1+ syntax or functions (enums, readonly, `new` in initialisers, first-class callable syntax, pure intersection types, `never`, fibers, `array_is_list`). Check with a real PHP 8.0 when possible.
- **Secrets never appear in chat, tests or committed files**, and never in an exception message or a log (a test checks it when a message is added). Tests use dummy values (`TOKEN`).
- The owner creates the GitHub repositories and publishes the packages: deliver code only.
- To read one of the owner's other packages, ask for it rather than guess its API.

## What this package does

`ChannelReposter::run()` publishes, for each linked channel, the next TikTok video through the project's `Publisher`, and records it. `RepostSchema` maps each project's table names. `Testing\SqliteDatabaseFetcher` ships in `src/` for the projects' tests.

- Used by tiktok-to-instagram-stories and tiktok-to-threads-videos: a change of behaviour or of a public signature must be checked against both. Semantic versioning; say which version to tag.
- Nothing about a particular network belongs here.
- A publisher throws `RecordablePublishFailure` when its video must not be tried again.
- Without `onFailure`, a publication failure stops the run (the Instagram project relies on it).
