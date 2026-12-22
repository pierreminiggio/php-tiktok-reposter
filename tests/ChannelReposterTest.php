<?php

namespace PierreMiniggio\TiktokReposterTest;

use Exception;
use PHPUnit\Framework\TestCase;
use PierreMiniggio\TiktokReposter\ChannelReposter;
use PierreMiniggio\TiktokReposter\LinkedChannel;
use PierreMiniggio\TiktokReposter\Publisher;
use PierreMiniggio\TiktokReposter\RecordablePublishFailure;
use PierreMiniggio\TiktokReposter\Repository\LinkedChannelRepository;
use PierreMiniggio\TiktokReposter\Repository\NonPostedVideoRepository;
use PierreMiniggio\TiktokReposter\Repository\PostedVideoRepository;
use PierreMiniggio\TiktokReposter\RepostSchema;
use PierreMiniggio\TiktokReposter\Testing\SqliteDatabaseFetcher;
use PierreMiniggio\TiktokReposter\Video;
use PierreMiniggio\TiktokReposter\Video\VideoUrlResolver;
use RuntimeException;
use Throwable;

class ChannelReposterTest extends TestCase
{
    private SqliteDatabaseFetcher $db;

    private RepostSchema $schema;

    private string $cacheDir;

    /** @var string[] */
    private array $logs = [];

    protected function setUp(): void
    {
        $this->logs = [];
        $this->cacheDir = sys_get_temp_dir() . '/reposter-' . getmypid() . '-' . spl_object_id($this);
        $this->schema = new RepostSchema(
            channelTable: 'chan',
            linkTable: 'chan_tiktok',
            linkChannelColumn: 'chan_id',
            linkTiktokColumn: 'tiktok_id',
            accountColumn: 'account_name',
            postTable: 'post',
            postExternalIdColumn: 'external_id',
            pivotTable: 'post_video',
            pivotPostColumn: 'post_id'
        );
        $this->db = new SqliteDatabaseFetcher();

        foreach ([
            'CREATE TABLE chan (id INTEGER PRIMARY KEY, account_name TEXT)',
            'CREATE TABLE chan_tiktok (id INTEGER PRIMARY KEY, chan_id INT, tiktok_id INT)',
            'CREATE TABLE post (id INTEGER PRIMARY KEY, channel_id INT, external_id TEXT)',
            'CREATE TABLE post_video (id INTEGER PRIMARY KEY, post_id INT, tiktok_id INT)',
            'CREATE TABLE tiktok_video (id INTEGER PRIMARY KEY, account_id INT, legend TEXT, tiktok_url TEXT)',
            "INSERT INTO chan VALUES (1, 'first'), (2, 'second')",
            'INSERT INTO chan_tiktok VALUES (1, 1, 10), (2, 2, 20)',
            "INSERT INTO tiktok_video VALUES (100, 10, 'A', 'https://tiktok.test/a'), (101, 10, 'B', 'https://tiktok.test/b'),
                (200, 20, 'C', 'https://tiktok.test/c')",
        ] as $sql) {
            $this->db->rawExec($sql);
        }
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->cacheDir . '/*') ?: []);
        @rmdir($this->cacheDir);
    }

    private function resolver(?callable $rendered = null, ?callable $download = null): VideoUrlResolver
    {
        return new VideoUrlResolver(
            $rendered ?? static fn (): ?string => null,
            $download ?? static function (): string {
                $file = tempnam(sys_get_temp_dir(), 'video');
                file_put_contents($file, 'video');

                return $file;
            },
            $this->cacheDir,
            'https://cache.test'
        );
    }

    private function reposter(Publisher $publisher, ?VideoUrlResolver $resolver = null, ?callable $onFailure = null): ChannelReposter
    {
        return new ChannelReposter(
            new LinkedChannelRepository($this->db, $this->schema),
            new NonPostedVideoRepository($this->db, $this->schema),
            new PostedVideoRepository($this->db, $this->schema),
            $resolver ?? $this->resolver(),
            $publisher,
            function (string $message): void {
                $this->logs[] = $message;
            },
            $onFailure
        );
    }

    /** @param array<string, Throwable> $failures by account name */
    private function publisher(array $failures = []): Publisher
    {
        return new class ($failures) implements Publisher {
            /** @var string[] */
            public array $published = [];

            public function __construct(private array $failures)
            {
            }

            public function publish(LinkedChannel $channel, Video $video, string $videoUrl): array
            {
                if (isset($this->failures[$channel->accountName])) {
                    throw $this->failures[$channel->accountName];
                }

                $this->published[] = $channel->accountName . ' ' . $video->legend . ' ' . $videoUrl;

                return ['id-' . $video->id];
            }
        };
    }

    /** @return string[] */
    private function recorded(): array
    {
        return array_map(
            static fn (array $row): string => $row['channel_id'] . ':' . $row['external_id'] . ':' . $row['tiktok_id'],
            $this->db->rawQuery(
                'SELECT p.channel_id, p.external_id, v.tiktok_id FROM post p JOIN post_video v ON v.post_id = p.id ORDER BY p.id'
            )
        );
    }

    public function testPostsOneNewVideoPerChannelAtEachRun(): void
    {
        $publisher = $this->publisher();
        $this->reposter($publisher)->run();
        $this->reposter($publisher)->run();
        $this->reposter($publisher)->run();

        self::assertSame([
            'first A https://cache.test/100.mp4',
            'second C https://cache.test/200.mp4',
            'first B https://cache.test/101.mp4',
        ], $publisher->published);
        self::assertSame(['1:id-100:100', '2:id-200:200', '1:id-101:101'], $this->recorded());
        self::assertSame([], glob($this->cacheDir . '/*'));
    }

    public function testRenderedVideoIsUsedWithoutDownloading(): void
    {
        $publisher = $this->publisher();
        $this->reposter($publisher, $this->resolver(
            static fn (): string => 'https://spinner.test/render/5',
            static function (): string {
                throw new Exception('must not download');
            }
        ))->run();

        self::assertSame('first A https://spinner.test/render/5', $publisher->published[0]);
    }

    public function testADownloadFailureSkipsTheChannel(): void
    {
        $this->reposter($this->publisher(), $this->resolver(null, static function (string $url): string {
            if (str_ends_with($url, '/a')) {
                throw new Exception('no source');
            }

            return tempnam(sys_get_temp_dir(), 'video');
        }))->run();

        self::assertSame(['2:id-200:200'], $this->recorded());
    }

    public function testAPublicationFailureStopsTheRunByDefault(): void
    {
        $this->expectException(RuntimeException::class);
        $this->reposter($this->publisher(['first' => new RuntimeException('boom')]))->run();
    }

    public function testAFailureCanBeReportedSoOtherChannelsGoOn(): void
    {
        $failures = [];
        $this->reposter(
            $this->publisher(['first' => new RuntimeException('boom')]),
            null,
            function (Throwable $e, LinkedChannel $channel) use (&$failures): void {
                $failures[] = $channel->accountName . ' ' . $e->getMessage();
            }
        )->run();

        self::assertSame(['first boom'], $failures);
        self::assertSame(['2:id-200:200'], $this->recorded());
    }

    public function testAFailureThatMayBeLiveIsRecorded(): void
    {
        $failure = new class ('lost') extends RuntimeException implements RecordablePublishFailure {
            public function recordableId(): string
            {
                return 'unconfirmed:c1';
            }
        };
        $this->reposter($this->publisher(['first' => $failure]), null, static function (): void {
        })->run();

        self::assertSame(['1:unconfirmed:c1:100', '2:id-200:200'], $this->recorded());
    }

    public function testNoLinkedChannels(): void
    {
        $this->db->rawExec('DELETE FROM chan_tiktok');
        $this->reposter($this->publisher())->run();

        self::assertSame(['No linked channels'], $this->logs);
    }

    public function testUnpostableVideosAreSkipped(): void
    {
        $this->db->rawExec('CREATE TABLE unpostable (id INTEGER PRIMARY KEY, tiktok_id INT)');
        $this->db->rawExec('INSERT INTO unpostable (tiktok_id) VALUES (100)');
        $this->schema->unpostableTable = 'unpostable';
        $publisher = $this->publisher();

        // Before the first post of a channel, and after it.
        $this->reposter($publisher)->run();
        $this->reposter($publisher)->run();

        self::assertSame(
            ['first B https://cache.test/101.mp4', 'second C https://cache.test/200.mp4'],
            $publisher->published
        );
    }

    public function testTheUnpostableTableNameIsChecked(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new RepostSchema('a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j; DROP');
    }

    public function testSchemaNamesAreChecked(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new RepostSchema('a; DROP', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i');
    }
}
