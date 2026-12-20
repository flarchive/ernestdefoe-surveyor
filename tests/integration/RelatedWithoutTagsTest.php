<?php

namespace ErnestDefoe\Surveyor\Tests\integration;

use ErnestDefoe\Surveyor\Links\Related;
use Flarum\Discussion\Discussion;
use Flarum\Extension\ExtensionManager;
use Flarum\Http\SlugManager;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Database\ConnectionInterface;
use PHPUnit\Framework\Attributes\Test;

/**
 * Related discussions read discussion_tag, which exists only with the Tags
 * extension. Surveyor's own requirements (FoF SEO needs Tags) keep Tags on
 * today, but if that ever changes the block must stay empty, never error.
 */
class RelatedWithoutTagsTest extends SurveyorTestCase
{
    #[Test]
    public function with_tags_off_there_are_no_related_discussions_and_no_tag_query(): void
    {
        $container = $this->app()->getContainer();
        $extensions = $this->createMock(ExtensionManager::class);
        $extensions->method('isEnabled')->willReturnCallback(fn (string $id) => $id !== 'flarum-tags');
        $related = new Related($container->make(SlugManager::class), $container->make(Cache::class), $extensions);

        $db = $container->make(ConnectionInterface::class);
        $db->enableQueryLog();
        $found = $related->find(Discussion::query()->findOrFail(1), 5);
        $queries = array_column($db->getQueryLog(), 'query');
        $db->disableQueryLog();

        $this->assertSame([], $found);
        $this->assertSame([], array_values(array_filter($queries, fn ($q) => str_contains($q, 'discussion_tag'))));
    }
}
