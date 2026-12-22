# tiktok-reposter

What the projects reposting TikTok videos share. PHP 8.0 or later.

```
composer require pierreminiggio/tiktok-reposter
```

A project writes a `Publisher` (put one video on a network) and a `RepostSchema` (its table names, plus an optional `unpostableTable` of videos never to pick, since 1.1.0), then:

```php
(new ChannelReposter($linkedChannels, $nonPostedVideos, $postedVideos, $videoUrlResolver, $publisher, $log, $onFailure))->run();
```

`Video\VideoUrlResolverFactory::makeFromConfig($config, $cacheDir)` reads the `cache_url`, `spinner_api` and
`snap_tik_api_action` keys. For tests, `Testing\SqliteDatabaseFetcher` runs the queries in SQLite (`ext-pdo_sqlite`).
