<div align="center">

# IP Flow

**Offline IPv4 and IPv6 geolocation for PHP.** One class, no external services, no runtime dependencies.
Look up the country, state, city and coordinates of an IP address in about **10-20 microseconds**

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

## Features
 
- **Fully offline.** Nothing leaves your server: no API keys, no rate limits, no network latency.
- **IPv4 and IPv6** in one lookup call, including IPv4-mapped (`::ffff:a.b.c.d`) and 6to4 (`2002::/16`) addresses.
- **Microsecond lookups.** A path-compressed binary trie walked with a handful of small reads; no parsing, no decompression, no unpacking of the whole file.
- **True random access.** Both files are read at arbitrary offsets in small windows, so a lookup never loads the database into PHP memory.
- **Optional shared-memory cache** (`ext-shmop`). Every PHP process on the host reads the same RAM copy; without the extension the class silently falls back to file reads.
- **Zero runtime dependencies.** One class in one file, PHP 8.1+.
- **Small data.** The full city-level IPv4 + IPv6 database is about 100 MB on disk (30 MB download).
 
## How it works
 
`ipflow` ships a pre-built copy of a city-level geolocation database as two binary files in `data/`:
 
| File | Content |
|---|---|
| `data/range.bin` | A path-compressed binary trie for IPv4 and one for IPv6. Every leaf holds a location id. Node values use 1 to 4 bytes, and the width is stored in the node's flag byte. |
| `data/location.bin` | Variable-length location records (country code, state, city, latitude, longitude). A location id is the **byte offset** of its record, so a record is found in one read without an index table. |
 
A lookup walks the trie bit by bit (skipping runs of single-child nodes), gets a location id, then reads that one record. Latitude and longitude are stored as scaled 32-bit integers (degrees x 10^7).

## Requirements

| Requirement | Version |
| ----------- | ------- |
| PHP         | 8.0+    |
| `ext-shmop` | Optional — enables the shared-memory cache |

## Installation
 
```bash
composer require sohagmalik/ipflow
```
 
Composer installs only what is needed at runtime:
 
```text
vendor/sohagmalik/ipflow/
├── ipflow.php
└── data/
    ├── location.bin
    └── range.bin
```
 
The download is about 30 MB (about 100 MB on disk) because it contains the geolocation data. Tests, docs and examples stay in the Git repository and are not part of the Composer dist archive. (`composer install --prefer-source` clones the whole repository instead of using the dist archive.)
 
> **The class name is lowercase.** The class is declared as `ipflow`, in the global namespace. Composer's classmap autoloader is case-sensitive, so `new ipflow()` works but `new IPFlow()` fails with `Class "IPFlow" not found`.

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

## API reference
 
All methods belong to the global class `ipflow`.
 
| Method | Returns | Description |
|---|---|---|
| `new ipflow(bool $cache = true, bool $load = false)` | | `$cache`: use the shared-memory cache when `ext-shmop` is loaded. `$load`: attach to and validate both data files in the constructor instead of on the first lookup. |
| `lookup(string $ip): ?array` | location array or `null` | Full lookup for an IPv4 or IPv6 address. `null` for invalid input, private ranges and addresses without data. |
| `range(string $ip): ?array` | `['id' => int, 'prefix' => int]` or `null` | Trie walk only. `id` is the location id; `prefix` is the number of address bits matched by the stored prefix. |
| `location(int $id): ?array` | location array or `null` | Reads one location record by id. `null` for ids below 1 or outside the file. |
| `metadata(string $file = 'range'): ?array` | metadata or `null` | JSON header of `'range'` or `'location'`: project, record count, creation timestamp, format. |
| `cache_mode(): bool` | `bool` | Whether shared memory is enabled for this instance (requested and `ext-shmop` loaded). |
| `flush_cache(): void` | | Deletes the shared-memory segments (including ones created by other processes) and closes this instance's file handles. The next lookup reloads the files. |
 
### Location array
 
| Key | Type | Description |
|---|---|---|
| `id` | `int` | Location id (byte offset of the record in `location.bin`). |
| `prefix` | `int` | Matched prefix length in bits. Only returned by `lookup()` and `range()`. |
| `alpha-2` | `string` | ISO 3166-1 alpha-2 country code, e.g. `US`. |
| `country` | `string` | English country name, e.g. `United States of America`. |
| `state` | `string` | State or region in English; empty string when unknown. |
| `city` | `string` | City in English; empty string when unknown. |
| `latitude` | `float` | Degrees, stored with 7 decimals. |
| `longitude` | `float` | Degrees, stored with 7 decimals. |
 
### Behaviour notes
 
- IPv4-mapped IPv6 addresses (`::ffff:1.1.1.1`) and 6to4 addresses (`2002:0101:0101::1`) are looked up through their embedded IPv4 address. Teredo and NAT64 addresses are not translated.
- Adjacent ranges that share the same location are merged when the data is built, so `prefix` can be shorter than the network in the original database.
- A `RuntimeException` is thrown when a data file cannot be opened or is not in the expected format (the message tells you to reinstall the package).
- Instances are not shared between processes, and holding one open costs almost no PHP memory: the class keeps only a 256-byte read window per file.
 
## Shared-memory cache
 
When `ext-shmop` is loaded, `ipflow` copies each data file into a System V shared-memory segment the first time any process on the host needs it. Every other PHP process then attaches to that segment and reads from RAM, so the files are loaded once per host, not once per process.
 
- **Footprint:** about 99 MiB of shared memory for the bundled data (80 MiB + 19 MiB), counted once for the whole host.
- **Cold start:** the first process creates the segments, which took about 120 ms for the bundled data with the files in the OS cache (longer when they must first be read from a cold disk). Later processes attach in well under a millisecond.
- **Segment keys are per host, not per project.** The keys are derived from the fixed names `ipflow-range` and `ipflow-location`. Two applications on the same host that use different `ipflow` data versions would share the same segments. Use `new ipflow(false)` in one of them, or give each application its own host or container.
- **After updating the package, call `flush_cache()`** (for example from your deploy script), otherwise processes keep reading the old copy from RAM until the segments are removed or the host reboots:
 
  ```php
  <?php
  require __DIR__ . '/vendor/autoload.php';
 
  (new ipflow())->flush_cache();
  ```
 
- **Inspect or remove segments manually:** `ipcs -m` lists them, `ipcrm -m <shmid>` removes one.
- **Limits:** the kernel's `kernel.shmmax` must allow a segment of at least the size of `range.bin` (about 84 MB). Modern Linux defaults are far above that.
- **Fallback:** if a segment cannot be created or attached (for example in a restricted container), that file is read from disk instead. Lookup results are identical either way.
 
## Performance
 
Measured with the DB-IP City Lite 2026-11 data (14.3 million prefixes, 561,356 locations) on a single-vCPU 2.3 GHz Xeon VM with PHP 8.3. Every run used a fresh PHP process, like a real request. Your numbers will differ with hardware, but the ratios are representative.
 
| Scenario (average time per `lookup()`) | Shared memory | File reads |
|---|---|---|
| 1,000 random IPv4 addresses | 0.010 - 0.012 ms | 0.015 - 0.018 ms |
| 500 real IPv4 addresses | 0.016 ms | 0.021 - 0.023 ms |
| 500 real IPv6 addresses | 0.020 ms | 0.025 - 0.029 ms |
| Steady state, 60,000 distinct real addresses | about 12 microseconds | about 18 microseconds |
| First lookup in a new process (open or attach, validate headers) | 0.08 - 0.16 ms | 0.08 - 0.18 ms |
| First process on the host (creates the segments) | about 120 ms, once (files in OS cache) | not applicable |
 
That is roughly 50,000 to 95,000 lookups per second per CPU core. Random IPv4 addresses are faster on average because about 14% of them fall in unassigned space and end after a few trie steps.
 
Notes:
 
- In a long-lived process, shared memory cuts the time per lookup by about a third compared with file reads; for a process that does only a few lookups the difference is within noise.
- Memory per PHP process stays small: no database is loaded into PHP variables.
 
Benchmark it on your own hardware:
 
```php
<?php
require __DIR__ . '/vendor/autoload.php';
 
$geo = new ipflow();
$n   = 100000;
$ips = [];
for ($i = 0; $i < $n; $i++) {
    $ips[] = long2ip(random_int(0, 0xFFFFFFFF));
}
 
$geo->lookup('8.8.8.8');                 // attach / load once, outside the measurement
$start = hrtime(true);
foreach ($ips as $ip) {
    $geo->lookup($ip);
}
$ms = (hrtime(true) - $start) / 1e6;
 
printf("%d lookups in %.1f ms  (%.2f microseconds each, cache mode: %s)\n",
    $n, $ms, $ms * 1000 / $n, $geo->cache_mode() ? 'shared memory' : 'files');
```
 
## Troubleshooting
 
| Symptom | Cause and fix |
|---|---|
| `Class "IPFlow" not found` | The class is named `ipflow` (lowercase). Composer's classmap autoloader is case-sensitive. |
| `RuntimeException: Cannot open .../data/range.bin` | The `data/` folder is missing or unreadable by the PHP user. Run `composer reinstall sohagmalik/ipflow` and check the file permissions. |
| `range file is not a valid IP Flow v2 file (rebuild it)` | `range.bin` and `ipflow.php` come from different releases, or the file is damaged. Run `composer reinstall sohagmalik/ipflow` so both come from the same release. |
| Results do not change after updating the package | Old shared-memory segments are still in use. Call `flush_cache()`, or `ipcrm -m` the segments. |
| `cache_mode()` is `false` | `ext-shmop` is not loaded (`php -m | grep shmop`) or you passed `false` to the constructor. File mode works identically, only a little slower. |
 
## License
 
Copyright (c) 2026 Sohag Malik <dev@sohagmalik.com>
 
The `ipflow` source code is licensed under the **Apache License, Version 2.0**. You may not use this software except in compliance with the License. You may obtain a copy at <https://www.apache.org/licenses/LICENSE-2.0>. Unless required by applicable law or agreed to in writing, software distributed under the License is distributed on an "AS IS" BASIS, WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 
The bundled geolocation data is **IP Geolocation by [DB-IP](https://db-ip.com)**, licensed under [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). See [Data, accuracy and attribution](#data-accuracy-and-attribution) for the attribution you must provide.
 
---

<div align="center">
<sub>Built by <a href="https://sohagmalik.com">Sohag Malik</a></sub>
</div>
