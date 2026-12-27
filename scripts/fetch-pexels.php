<?php

/**
 * @file
 * Downloads one Pexels photo per media manifest entry, with its credit.
 *
 * PEXELS_API_KEY=... php scripts/fetch-pexels.php
 * Files already downloaded are kept. seed-content.php prefers these files over
 * the bundled ones when it creates media that do not exist yet.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

use Symfony\Component\Yaml\Yaml;

$root = dirname(__DIR__);
$key = getenv('PEXELS_API_KEY') ?: exit("Set PEXELS_API_KEY.\n");
$client = new GuzzleHttp\Client(['timeout' => 60]);
$credits_file = "$root/content/media/credits.yml";
$credits = is_file($credits_file) ? Yaml::parseFile($credits_file) : [];

foreach (Yaml::parseFile("$root/content/media-manifest/media.yml") as $name => [, $query]) {
  if (isset($credits[$name]) && is_file("$root/content/media/$name.jpg")) {
    continue;
  }
  $response = $client->get('https://api.pexels.com/v1/search', [
    'headers' => ['Authorization' => $key],
    'query' => ['query' => $query, 'orientation' => 'landscape', 'per_page' => 15],
  ]);
  $used = array_column($credits, 'source');
  foreach (json_decode((string) $response->getBody(), TRUE)['photos'] ?? [] as $photo) {
    if (in_array($photo['url'], $used, TRUE)) {
      continue;
    }
    // The "large2x" rendition is at most 1880 pixels wide.
    $client->get($photo['src']['large2x'], ['sink' => "$root/content/media/$name.jpg"]);
    $credits[$name] = [
      'alt' => $photo['alt'] ?: ucfirst($query),
      'author' => $photo['photographer'],
      'source' => $photo['url'],
      'license' => 'Pexels License',
    ];
    file_put_contents($credits_file, Yaml::dump($credits));
    echo "$name: {$photo['url']}\n";
    break;
  }
}
