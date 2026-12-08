<?php

declare(strict_types=1);

namespace Survos\Openverse;

use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\PropertyInfo\Extractor\PhpStanExtractor;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\PropertyInfo\PropertyInfoExtractor;
use Symfony\Component\Serializer\NameConverter\CamelCaseToSnakeCaseNameConverter;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\ArrayDenormalizer;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class OpenverseClient
{
    public const string BASE_URI = 'https://api.openverse.org/v1/';

    public function __construct(
        private HttpClientInterface $http,
        private DenormalizerInterface $denormalizer,
        private string $baseUri = self::BASE_URI,
        #[\SensitiveParameter] private ?string $accessToken = null,
    ) {
    }

    public static function create(
        ?HttpClientInterface $http = null,
        string $baseUri = self::BASE_URI,
        #[\SensitiveParameter] ?string $accessToken = null,
    ): self {
        $types = new PropertyInfoExtractor(typeExtractors: [new PhpStanExtractor(), new ReflectionExtractor()]);
        $serializer = new Serializer([
            new DateTimeNormalizer(),
            new ArrayDenormalizer(),
            new ObjectNormalizer(
                nameConverter: new CamelCaseToSnakeCaseNameConverter(),
                propertyTypeExtractor: $types,
                defaultContext: [AbstractNormalizer::REQUIRE_ALL_PROPERTIES => true],
            ),
        ]);

        return new self($http ?? HttpClient::create(), $serializer, $baseUri, $accessToken);
    }

    public function search(MediaType $type, SearchQuery $query): SearchPage
    {
        $data = $this->get($type->value.'/', $query->parameters());
        $records = [];
        foreach (self::rows($data['results'] ?? null) as $row) {
            $records[] = $this->record($type, $row);
        }

        return new SearchPage(
            $data['page'], $data['page_count'], $data['page_size'], $data['result_count'],
            $records, $data['warnings'] ?? [],
        );
    }

    public function detail(MediaType $type, string $id): MediaRecord
    {
        if (!preg_match('/^[0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12}$/iD', $id)) {
            throw new \InvalidArgumentException('Expected an Openverse UUID.');
        }

        return $this->record($type, $this->get($type->value.'/'.$id.'/'));
    }

    /** @return list<Source> */
    public function sources(MediaType $type): array
    {
        $sources = [];
        foreach (self::rows($this->get($type->value.'/stats/')) as $row) {
            $sources[] = $this->denormalizer->denormalize($row, Source::class);
        }

        return $sources;
    }

    /** @param array<string, mixed> $row */
    private function record(MediaType $type, array $row): MediaRecord
    {
        return new MediaRecord($type, $this->denormalizer->denormalize($row, MediaMetadata::class), $row);
    }

    /** @return list<array<string, mixed>> */
    private static function rows(mixed $rows): array
    {
        if (!is_array($rows) || !array_is_list($rows)) {
            throw new \UnexpectedValueException('Expected an Openverse result list.');
        }

        foreach ($rows as $row) {
            if (!is_array($row) || array_is_list($row)) {
                throw new \UnexpectedValueException('Expected an Openverse result object.');
            }
        }

        return $rows;
    }

    /** @param array<string, int|string> $query */
    private function get(string $path, array $query = []): array
    {
        $options = ['query' => $query, 'headers' => ['Accept' => 'application/json'], 'max_redirects' => 0];
        if (null !== $this->accessToken && '' !== $this->accessToken) {
            $options['auth_bearer'] = $this->accessToken;
        }
        $response = $this->http->request('GET', rtrim($this->baseUri, '/').'/'.$path, $options);
        $status = $response->getStatusCode();
        if (200 !== $status) {
            $body = json_decode($response->getContent(false), true);
            $reason = $body['detail'] ?? null;
            throw new OpenverseApiException($status, $response->getHeaders(false)['retry-after'][0] ?? null, is_string($reason) ? $reason : 'Request failed.');
        }

        return $response->toArray();
    }
}
