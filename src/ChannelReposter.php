<?php

namespace PierreMiniggio\TiktokReposter;

use Exception;
use PierreMiniggio\TiktokReposter\Repository\LinkedChannelRepository;
use PierreMiniggio\TiktokReposter\Repository\NonPostedVideoRepository;
use PierreMiniggio\TiktokReposter\Repository\PostedVideoRepository;
use PierreMiniggio\TiktokReposter\Video\VideoUrlResolver;
use Throwable;

/** One run: for each linked channel, publishes the next TikTok video and records it. */
class ChannelReposter
{
    /** @var callable(string): void */
    private $log;

    /** @var callable(Throwable, LinkedChannel): void|null */
    private $onFailure;

    /**
     * @param callable(string): void $log
     * @param callable(Throwable, LinkedChannel): void|null $onFailure told about a failed publication, the other
     *                                                              channels going on; without it the failure is thrown
     */
    public function __construct(
        private LinkedChannelRepository $channels,
        private NonPostedVideoRepository $videos,
        private PostedVideoRepository $posts,
        private VideoUrlResolver $resolver,
        private Publisher $publisher,
        callable $log,
        ?callable $onFailure = null
    ) {
        $this->log = $log;
        $this->onFailure = $onFailure;
    }

    public function run(): void
    {
        $channels = $this->channels->findAll();

        if (! $channels) {
            ($this->log)('No linked channels');

            return;
        }

        foreach ($channels as $channel) {
            ($this->log)(PHP_EOL . 'Checking channel ' . $channel->id . '...');

            try {
                $this->repost($channel);
            } catch (Throwable $e) {
                if ($this->onFailure === null) {
                    throw $e;
                }

                ($this->onFailure)($e, $channel);

                continue;
            }

            ($this->log)(PHP_EOL . 'Done for channel ' . $channel->id . ' !');
        }
    }

    private function repost(LinkedChannel $channel): void
    {
        $videos = $this->videos->findNext($channel);
        ($this->log)(count($videos) . ' videos to post :');

        foreach ($videos as $video) {
            ($this->log)('Posting ' . $video->legend . ' ...');

            try {
                $resolved = $this->resolver->resolve($video->id, $video->url);
            } catch (Exception $e) {
                ($this->log)('Download failed: ' . $e->getMessage());

                break;
            }

            try {
                $ids = $this->publisher->publish($channel, $video, $resolved->url);
            } catch (RecordablePublishFailure $e) {
                $this->posts->insertIfNeeded($e->recordableId(), $channel->id, $video->id);
                $resolved->release();

                throw $e;
            }

            foreach ($ids as $id) {
                $this->posts->insertIfNeeded($id, $channel->id, $video->id);
            }

            $resolved->release();
            ($this->log)($video->legend . ' posted !');
        }
    }
}
