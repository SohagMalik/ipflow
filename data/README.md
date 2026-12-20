# IP Flow database files

IP Flow reads two binary files from this directory:

| File           | Contents                                        |
| -------------- | ----------------------------------------------- |
| `range.bin`    | IPv4/IPv6 prefix → location ID radix trie       |
| `location.bin` | Location ID → country, state, city, coordinates |

The binaries are generated from [DB-IP](https://db-ip.com) geolocation data
(licensed under [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/)).
They are **not committed to this repository** because `range.bin` is large;
download the latest build from the
[Releases](https://github.com/sohagmalik/ipflow/releases) page and place both
files here:

```text
data/
├── range.bin
└── location.bin
```

The library resolves the files relative to its own location
(`__DIR__ . '/data/'`), so keep both binaries in this directory.

Verify the files are readable and valid with:

```bash
php examples/lookup.php
```

If a file is missing or was built for a different format version, IP Flow
throws a `RuntimeException` telling you to rebuild it.

> IP Geolocation by DB-IP (https://db-ip.com) — CC BY 4.0.
