<?php

declare(strict_types=1);

namespace MaxMessenger\Bot\Tests\Unit\MaxBot\Event;

use Codeception\Test\Unit;
use MaxMessenger\Bot\Exception\MaxBot\Event\PostIdMissingException;
use MaxMessenger\Bot\MaxApiClient;
use MaxMessenger\Bot\MaxBot\Event\BaseEvent;
use MaxMessenger\Bot\MaxBot\Event\CommentRemovedEvent;
use MaxMessenger\Bot\Model\Response\SendCommentResult;
use MaxMessenger\Bot\Model\Response\Update;
use MaxMessenger\Bot\Tests\Support\Fake\FakeMaxApiConfig;
use MaxMessenger\Bot\Tests\Support\Fake\FakeMaxHttpClient;

use function json_encode;

use const JSON_UNESCAPED_UNICODE;

final class CommentRemovedEventTest extends Unit
{
    public function testGetters(): void
    {
        $event = $this->createEvent();

        self::assertSame(100, $event->getChatId());
        self::assertSame('mid.comment', $event->getMessageId());
        self::assertSame('mid.post', $event->getPostId());
        self::assertSame(200, $event->getUserId());
        self::assertNull($event->getUser());
    }

    public function testReply(): void
    {
        $http = new FakeMaxHttpClient(['message' => FakeMaxHttpClient::commentData()]);
        $event = $this->createEvent($http);

        $result = $event->reply('Комментарий восстановлению не подлежит');

        self::assertInstanceOf(SendCommentResult::class, $result);
        $call = $http->lastCall();
        self::assertNotNull($call);
        self::assertSame('post', $call['method']);
        self::assertSame('/messages/mid.post/comments', $call['path']);
        self::assertSame(
            '{"text":"Комментарий восстановлению не подлежит"}',
            json_encode($call['body'], JSON_UNESCAPED_UNICODE),
        );
    }

    public function testReplyWithoutPostIdThrowsBeforeRequest(): void
    {
        $http = new FakeMaxHttpClient();
        $client = new MaxApiClient(new FakeMaxApiConfig(), httpClient: $http);
        foreach ([[], ['post_id' => null]] as $postData) {
            $event = BaseEvent::new(Update::newFromData($postData + [
                'update_type' => 'comment_removed',
                'timestamp' => 1,
                'message_id' => 'mid.comment',
                'chat_id' => 100,
                'user_id' => 200,
            ]), $client, []);
            self::assertInstanceOf(CommentRemovedEvent::class, $event);
            self::assertNull($event->getPostId());

            try {
                $event->reply('Ответ');
                self::fail('Ожидалась ошибка об отсутствии ID поста');
            } catch (PostIdMissingException) {
                self::assertSame([], $http->calls);
            }
        }
    }

    public function testUserIdCanBeMissing(): void
    {
        $event = $this->createEvent(userId: null);

        self::assertNull($event->getUserId());
    }

    private function createEvent(?FakeMaxHttpClient $http = null, ?int $userId = 200): CommentRemovedEvent
    {
        $client = new MaxApiClient(new FakeMaxApiConfig(), httpClient: $http ?? new FakeMaxHttpClient());
        $data = [
            'update_type' => 'comment_removed',
            'timestamp' => 1_700_000_000_000,
            'message_id' => 'mid.comment',
            'chat_id' => 100,
            'post_id' => 'mid.post',
        ];
        if ($userId !== null) {
            $data['user_id'] = $userId;
        }

        $event = BaseEvent::new(Update::newFromData($data), $client, []);
        self::assertInstanceOf(CommentRemovedEvent::class, $event);

        return $event;
    }
}
