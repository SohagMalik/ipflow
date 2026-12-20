<div align="center">

# IP Flow

**Blazing-fast offline IP geolocation for PHP.**
Binary radix trie + fixed-record store, shared-memory cache, zero dependencies.

[![PHP](https://img.shields.io/badge/PHP-%3E%3D8.0-777BB4?logo=php&logoColor=white)](https://php.net)
[![License](https://img.shields.io/badge/license-Apache%202.0-blue.svg)](LICENSE)
[![Data](https://img.shields.io/badge/geo%20data-CC%20BY%204.0-lightgrey.svg)](https://db-ip.com)
[![Packagist](https://img.shields.io/badge/packagist-sohagmalik%2Fipflow-orange.svg)](https://packagist.org/packages/sohagmalik/ipflow)

</div>

---

IP Flow resolves IPv4 and IPv6 addresses to country, region/state, city and
coordinates — entirely offline, with no API calls, no database server and no
third-party PHP packages. The lookup path is a compact radix trie packed into a
binary file, optionally served from shared memory via `shmop`.

```php
$geo = new ipflow(true, true);
$geo->lookup('8.8.8.8');

// [
//   'id'        => 611238,
//   'bin'       => "\x08\x08\x08\x08\x00",
//   'prefix'    => 24,
//   'alpha-2'   => 'US',
//   'country'   => 'United States of America',
//   'state'     => 'California',
//   'city'      => 'Mountain View',
//   'latitude'  => 37.422,
//   'longitude' => -122.085,
// ]
```

## Why IP Flow

- **Fast** — a single lookup averages **~0.07 ms** (≈14,000 lookups/sec) on
  commodity hardware; see [Benchmarks](#benchmarks).
- **Offline** — no network round-trips, no API keys, no rate limits.
- **IPv4 + IPv6** — both address families, including IPv4-mapped and 6to4
  addresses.
- **Shared-memory cache** — optional `shmop` cache loads the data once per
  process pool instead of per request.
- **Zero dependencies** — one class, plain PHP ≥ 8.0.
- **Tiny footprint** — fixed 256-byte read window; the ~100 MB data set is never
  loaded into PHP memory.

## Requirements

| Requirement | Version |
| ----------- | ------- |
| PHP         | 8.0+    |
| `ext-shmop` | Optional — enables the shared-memory cache |

## Installation

### Composer

```bash
composer require sohagmalik/ipflow
```

The class is autoloaded via `classmap`, so no namespacing or code changes are
required:

```php
require __DIR__ . '/vendor/autoload.php';

$geo = new ipflow();
```

### Manual

```php
require '/path/to/ipflow.php';

$geo = new ipflow();
```

## Download the data files

IP Flow reads two binary files:

| File           | Contents                                          | Size    |
| -------------- | ------------------------------------------------- | ------- |
| `range.bin`    | IPv4/IPv6 prefix → location ID radix trie          | ~80 MB  |
| `location.bin` | Location ID → country, state, city, coordinates    | ~19 MB  |

They are **not bundled** in this repository. Download the latest build from the
[Releases](https://github.com/sohagmalik/ipflow/releases) page and place both
files in the package's `data/` directory:

```text
data/
├── range.bin
└── location.bin
```

## Quick start

```php
require __DIR__ . '/ipflow.php';

// Preload both files into shared memory (recommended for long-running workers).
$geo = new ipflow(cache: true, load: true);

$result = $geo->lookup('1.1.1.1');

if ($result !== null) {
    printf(
        "%s, %s, %s (%s)\n",
        $result['city'],
        $result['state'],
        $result['country'],
        $result['alpha-2']
    );
}
// Sydney, New South Wales, Australia (AU)
```

Run the bundled examples:

```bash
php examples/lookup.php 8.8.8.8
php examples/benchmark.php
```

## API

### `new ipflow(bool $cache = true, bool $load = false)`

| Parameter | Default | Description |
| --------- | ------- | ----------- |
| `$cache`  | `true`  | Load data into shared memory when `ext-shmop` is available. Falls back to file I/O automatically. |
| `$load`   | `false` | Eagerly open and validate both data files in the constructor. |

### `lookup(string $ip): ?array`

Resolves an address to its full record, or `null` when the address is invalid or
not covered by the data set.

### `range(string $ip): ?array`

Returns only the matched range: `id`, `bin` and `prefix`.

### `location(int $id): ?array`

Resolves a single location ID to `alpha-2`, `country`, `state`, `city`,
`latitude` and `longitude`.

### `metadata(string $file = 'range'): ?array`

Returns the metadata block embedded at the head of `range.bin` or
`location.bin`.

### `cache_mode(): bool`

Whether the shared-memory cache is active for this instance.

### `flush_cache(): void`

Deletes the shared-memory segments and closes open handles, forcing a rebuild on
the next load.

## Benchmarks

Measured with `examples/benchmark.php` on PHP 8.2.12 CLI, Windows 11, `shmop`
enabled, 200,000 randomized IPv4 addresses:

| Operation                  | Average |
| -------------------------- | ------- |
| `range()` — trie traversal | ≈ 0.07 ms |
| `lookup()` — full record    | ≈ 0.07 ms |
| Throughput                 | ≈ 13,000–14,000 lookups/sec |
| Cold init (shmop populate) | ≈ 350–400 ms, once per boot |

Numbers vary with CPU, PHP build and whether `opcache` is enabled. Run the
benchmark on your own hardware to compare:

```bash
php examples/benchmark.php 500000
```

## Data source & attribution

The geolocation data is derived from **DB-IP** and is redistributed under the
[Creative Commons Attribution 4.0 International (CC BY 4.0)](https://creativecommons.org/licenses/by/4.0/)
license.

> **IP Geolocation by [DB-IP](https://db-ip.com) — CC BY 4.0.**
> This product includes IP geolocation data created by DB-IP, available from
> https://db-ip.com.

If you redistribute IP Flow or any derived `range.bin` / `location.bin` files,
keep this attribution intact.

## License

The source code of IP Flow is released under the
[Apache License 2.0](LICENSE).
© 2026 Sohag Malik.

The geolocation data is licensed separately under CC BY 4.0 — see
[Data source & attribution](#data-source--attribution).

## Contributing

Issues and pull requests are welcome at
[github.com/sohagmalik/ipflow](https://github.com/sohagmalik/ipflow).
Please open an issue before submitting large changes.

---

<div align="center">
<sub>Built by <a href="https://sohagmalik.com">Sohag Malik</a></sub>
</div>
