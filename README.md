# Laravel TOON

[![Latest Version on Packagist](https://img.shields.io/packagist/v/mischasigtermans/laravel-toon.svg?style=flat-square)](https://packagist.org/packages/mischasigtermans/laravel-toon)
[![Total Downloads](https://img.shields.io/packagist/dt/mischasigtermans/laravel-toon.svg?style=flat-square)](https://packagist.org/packages/mischasigtermans/laravel-toon)

Laravel TOON brings [TOON](https://toonformat.dev/) to Laravel. TOON writes lists of records as tables, which take about a third fewer tokens than compact JSON when you send them to an LLM. The package implements the [TOON v4.4 spec](https://github.com/toon-format/spec/blob/v4.4.0/SPEC.md), passes its official test suite, and is listed as the [Laravel implementation](https://toonformat.dev/ecosystem/implementations.html).

Building with [Laravel for Rust](https://laravel.com/rust)? [laravel-toon-rust](https://github.com/mischasigtermans/laravel-toon-rust) writes the same TOON.

## Installation

Requires PHP 8.2 and Laravel 12 or 13.

```bash
composer require mischasigtermans/laravel-toon
```

Upgrading from 2.x? The [3.0.0 changelog](CHANGELOG.md#300---2026-12-26) says what changes. From 1.x, start with the [2.0.0 changelog](CHANGELOG.md#200---2026-11-09), which says how to migrate.

## Usage

```php
use MischaSigtermans\Toon\Facades\Toon;

$data = [
    'users' => [
        ['id' => 1, 'name' => 'Alice', 'active' => true],
        ['id' => 2, 'name' => 'Bob', 'active' => false],
    ],
];

$toon = Toon::encode($data);
// users[2]{id,name,active}:
//   1,Alice,true
//   2,Bob,false

$data = Toon::decode($toon);
```

The `toon_encode()` and `toon_decode()` helpers do the same. Collections and Eloquent models have `toToon()`:

```php
$toon = collect($rows)->toToon();
$toon = User::find(1)->toToon();
```

`diff` measures the saving, and `only` encodes the keys you name:

```php
Toon::diff($data);
// ['json_chars' => 12500, 'toon_chars' => 5200, 'saved_chars' => 7300, 'savings_percent' => 58.4]

Toon::only(User::all()->toArray(), ['id', 'name']);
```

Return TOON from an MCP tool, or from a route a client asks TOON of:

```php
return response(Toon::encode($users->toArray()))
    ->header('Content-Type', 'text/toon; charset=utf-8');
```

## What it saves

The field names of a table are written once, so the saving grows with the rows:

```json
{"users":[{"id":1,"name":"Alice","role":"admin"},{"id":2,"name":"Bob","role":"user"},{"id":3,"name":"Carol","role":"user"}]}
```

```
users[3]{id,name,role}:
  1,Alice,admin
  2,Bob,user
  3,Carol,user
```

That's 124 bytes as JSON and 67 as TOON, 46% smaller. At 10 rows it's 56%, at 50 it's 59%. In a production application, 50 to 1000 records of real data came out 53% to 54% smaller.

Tokens drop less than bytes. In [TOON's benchmark](https://github.com/toon-format/toon/blob/main/benchmarks/results/token-efficiency.md), flat records take 35% fewer tokens than compact JSON and 59% fewer than pretty-printed JSON. Nested data that doesn't fit a table can take more tokens than compact JSON: across the benchmark's mixed datasets TOON takes 2% more.

## The format

Arrays of objects with the same keys become a table. Nested objects that share a shape stay in the table as a field group:

```php
Toon::encode([
    ['id' => 1, 'author' => ['name' => 'Jane', 'email' => 'jane@example.com']],
    ['id' => 2, 'author' => ['name' => 'John', 'email' => 'john@example.com']],
]);
// [2]{id,author{name,email}}:
//   1,Jane,jane@example.com
//   2,John,john@example.com
```

An object of objects with the same keys becomes a keyed table:

```php
Toon::encode(['servers' => [
    'alpha' => ['host' => 'a.example.com', 'port' => 8080],
    'beta' => ['host' => 'b.example.com', 'port' => 9090],
]]);
// servers[2:]{host,port}:
//   alpha: a.example.com,8080
//   beta: b.example.com,9090
```

Arrays whose objects differ use list form, and arrays of scalars stay on one line. Strings with special characters are quoted, so `Hello, World: How are you?` reads back as written. Integers, floats, booleans and `null` keep their type through a round trip, and the decoder skips `#` comment lines.

## Configuration

Publish the config file:

```bash
php artisan vendor:publish --tag=toon-config
```

| Option | Default | What it does |
|---|---|---|
| `min_rows_for_table` | `1` | Arrays with fewer rows use list form. Above 1 the output no longer conforms to the spec. |
| `indent` | `2` | Spaces per indentation level. |
| `delimiter` | `','` | `','`, `"\t"` or `'|'` between values. Tab and pipe save quoting when values hold commas. |
| `strict` | `true` | Decoding throws on length and width mismatches, malformed headers, duplicate keys and indentation errors. |
| `omit` | `[]` | Leave `'null'` values, `'empty'` strings, `'false'`, or `'all'` three out of objects. Table cells keep them. |
| `omit_keys` | `[]` | Keys to leave out at every depth, such as `created_at`. |
| `key_aliases` | `[]` | Shorter names for keys, such as `'description' => 'desc'`. |
| `date_format` | `null` | A PHP date format for dates and ISO 8601 strings, such as `'Y-m-d'`. |
| `truncate_strings` | `null` | The most characters a string keeps, followed by `...`. |
| `number_precision` | `null` | The most decimal places a float keeps. |

## Notes

- Objects decode to associative arrays. PHP casts integer-like keys, such as `"42"`, to `int`, and an empty object decodes to `[]`.
- An object whose keys count up from `0` encodes as a list, since PHP can't tell the two apart as arrays.
- Integers beyond `PHP_INT_MAX` decode as `float`, and numbers beyond the range of `float`, such as `1e400`, as `INF`.
- `DateTimeInterface` encodes as an ISO 8601 string, `BackedEnum` as its value and any other enum as its name. `Arrayable`, `Traversable` and `JsonSerializable` encode as their array form, `Stringable` as its string, and any other object as its public properties.
- Non-strict mode accepts wrong lengths, duplicate keys (the last one wins), uneven or tab indentation, blank lines inside arrays, and a nested block that is indented too deep. Everything else still throws, such as a malformed header or a row with too few cells.

## Testing

```bash
npm install
composer test
```

`npm install` fetches the official spec fixtures, which the suite runs next to its own tests.

## License

MIT
