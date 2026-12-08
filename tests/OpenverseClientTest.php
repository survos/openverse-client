<?php

declare(strict_types=1);

namespace Survos\Openverse\Tests;

use PHPUnit\Framework\TestCase;
use Survos\Openverse\AudioFile;
use Survos\Openverse\MediaType;
use Survos\Openverse\OpenverseApiException;
use Survos\Openverse\OpenverseClient;
use Survos\Openverse\SearchQuery;
use Survos\Openverse\Tag;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Serializer\Exception\MissingConstructorArgumentsException;

final class OpenverseClientTest extends TestCase
{
    public function testFilteredSecondPagePreservesNestedMetadataAndOriginalRecord(): void
    {
        $fixture = json_decode(file_get_contents(__DIR__.'/fixtures/audio.json'), true, flags: JSON_THROW_ON_ERROR);
        $fixture['page'] = $fixture['page_count'] = 2;
        $fixture['results'][0]['alt_files'] = [['url' => 'https://example.org/music.wav', 'filetype' => 'wav']];
        $fixture['warnings'] = [['code' => 'example']];
        $http = new MockHttpClient(function ($method, $url, $options) use ($fixture) {
            self::assertSame('GET', $method);
            self::assertSame('https://example.org/prefix/audio/?q=music&source=jamendo&license=by-nc-sa&page=2&page_size=1', $url);
            self::assertContains('Authorization: Bearer test', $options['headers']);
            self::assertSame(0, $options['max_redirects']);

            return new JsonMockResponse($fixture);
        });
        $client = OpenverseClient::create($http, 'https://example.org/prefix', 'test');
        $page = $client->search(MediaType::Audio, new SearchQuery(q: 'music', source: 'jamendo', license: 'by-nc-sa', page: 2, pageSize: 1));
        self::assertSame(2, $page->pageCount);
        self::assertSame($fixture['warnings'], $page->warnings);
        $record = $page->results[0];
        self::assertSame($fixture['results'][0], $record->raw);
        self::assertSame(MediaType::Audio, $record->type);
        self::assertInstanceOf(Tag::class, $record->metadata->tags[0]);
        self::assertInstanceOf(AudioFile::class, $record->metadata->altFiles[0]);
        self::assertSame('Wish You Were Here', $record->metadata->audioSet->title);
        self::assertSame(270000, $record->metadata->duration);
        self::assertSame('2022-12-06', $record->metadata->indexedOn->format('Y-m-d'));
    }

    public function testImageDetailAndSourceStats(): void
    {
        $image = json_decode(file_get_contents(__DIR__.'/fixtures/image.json'), true, flags: JSON_THROW_ON_ERROR)['results'][0];
        $http = new MockHttpClient([
            $detail = new JsonMockResponse($image),
            $stats = new JsonMockResponse([['source_name' => 'flickr', 'display_name' => 'Flickr', 'source_url' => 'https://flickr.com', 'media_count' => 12, 'logo_url' => null]]),
        ]);
        $client = OpenverseClient::create($http);
        $record = $client->detail(MediaType::Image, $image['id']);
        self::assertSame($image['width'], $record->metadata->width);
        self::assertSame($image['foreign_landing_url'], $record->metadata->foreignLandingUrl);
        self::assertSame(OpenverseClient::BASE_URI.'images/'.$image['id'].'/', $detail->getRequestUrl());
        self::assertSame(12, $client->sources(MediaType::Image)[0]->mediaCount);
        self::assertSame(OpenverseClient::BASE_URI.'images/stats/', $stats->getRequestUrl());
    }

    public function testRateLimitIsReturnedToCaller(): void
    {
        $http = new MockHttpClient(new MockResponse('{"detail":"Throttled"}', [
            'http_code' => 429, 'response_headers' => ['Retry-After: 60'],
        ]));
        try {
            OpenverseClient::create($http)->sources(MediaType::Audio);
            self::fail('Expected throttling.');
        } catch (OpenverseApiException $e) {
            self::assertSame(429, $e->statusCode);
            self::assertSame('60', $e->retryAfter);
        }
    }

    public function testImageSearchAndEmptyResults(): void
    {
        $fixture = json_decode(file_get_contents(__DIR__.'/fixtures/image.json'), true, flags: JSON_THROW_ON_ERROR);
        $http = new MockHttpClient([
            new JsonMockResponse($fixture),
            new JsonMockResponse(['page' => 1, 'page_count' => 0, 'page_size' => 20, 'result_count' => 0, 'results' => []]),
        ]);
        $client = OpenverseClient::create($http);
        $page = $client->search(MediaType::Image, new SearchQuery(q: 'bark'));
        self::assertSame($fixture['results'][0]['id'], $page->results[0]->metadata->id);
        self::assertSame($fixture['warnings'], $page->warnings);
        self::assertSame([], $client->search(MediaType::Image, new SearchQuery(q: 'no matches'))->results);
    }

    public function testMissingRequiredFieldsFail(): void
    {
        $this->expectException(MissingConstructorArgumentsException::class);
        OpenverseClient::create(new MockHttpClient(new JsonMockResponse(['title' => null])))
            ->detail(MediaType::Image, '00000000-0000-0000-0000-000000000001');
    }
}
