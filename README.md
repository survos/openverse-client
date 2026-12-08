# Openverse client

This PHP 8.5 library supports image and audio search, detail by UUID and per-source counts. It uses the Openverse API and is independently maintained by Survos. Openverse does not endorse or certify this integration.

Install the split package with `composer require survos/openverse-client`. For Symfony autowiring, use `survos/openverse-bundle`.

```php
use Survos\Openverse\MediaType;
use Survos\Openverse\OpenverseClient;
use Survos\Openverse\SearchQuery;

$client = OpenverseClient::create();
$page = $client->search(MediaType::Audio, new SearchQuery(q: 'bird', license: 'cc0', pageSize: 5));
foreach ($page->results as $record) {
    $media = $record->metadata;
    printf("%s by %s — %s\n", $media->title, $media->creator, $media->foreignLandingUrl);
}
```

Use `detail(MediaType::Audio, $uuid)` for a selected record and `sources(MediaType::Image)` for the source inventory. Records retain the decoded provider payload in `raw`, including unknown fields and the distinction between missing and null. Normalized metadata includes attribution, license details, source/provider, dimensions, audio duration in milliseconds, nested audio files, sets and tags. Access rights for an individual work should be checked at its original landing page.

Search accepts a text query, creator, tags, comma-separated source and license filters, page and page size. Each call requests one page. Inspect `warnings` and `pageCount` in the response. The API documents different page limits by access level. Catalog scraping is prohibited. Obtain bulk data from a provider offering an export. [API reference](https://api.openverse.org/v1/) · [Openverse terms](https://docs.openverse.org/terms_of_service.html)

The factory accepts an injected Symfony HTTP client, a full base URI and an optional already-issued bearer token. The caller owns token refresh, cache and retry scheduling. A non-200 response raises `OpenverseApiException` with the status and raw `Retry-After` header when supplied. Transport and malformed-response errors propagate to the caller. Related results, registration, token issuance, reports, thumbnails and waveform retrieval are outside the implemented surface.

The compressed [OpenAPI snapshot](docs/openapi.json.gz) was obtained on December 8, 2026 from the [schema endpoint](https://api.openverse.org/v1/schema/?format=json). The uncompressed SHA-256 is `efa5b72bad0ad1d9cd764527ca7245fd0ad54ab7f43c4c7602a00c99caa7943c`. The offline fixtures come from the published search examples. Run `vendor/bin/phpunit tests` after installing development dependencies.
