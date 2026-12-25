<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use MischaSigtermans\Toon\Exceptions\ToonException;
use MischaSigtermans\Toon\Facades\Toon;

it('encodes simple key-value pairs', function () {
    $data = ['name' => 'John', 'age' => 30];

    $toon = Toon::encode($data);

    expect($toon)->toContain('name: John');
    expect($toon)->toContain('age: 30');
});

it('encodes nested objects', function () {
    $data = [
        'user' => [
            'name' => 'John',
            'email' => 'john@example.com',
        ],
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('user:');
    expect($toon)->toContain('name: John');
    expect($toon)->toContain('email: john@example.com');
});

it('encodes uniform arrays as tables', function () {
    $data = [
        ['id' => 1, 'name' => 'Alice'],
        ['id' => 2, 'name' => 'Bob'],
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('[2]{id,name}:');
    expect($toon)->toContain('1,Alice');
    expect($toon)->toContain('2,Bob');
});

it('encodes booleans correctly', function () {
    $data = ['active' => true, 'deleted' => false];

    $toon = Toon::encode($data);

    expect($toon)->toContain('active: true');
    expect($toon)->toContain('deleted: false');
});

it('encodes null as empty string', function () {
    $data = [
        ['id' => 1, 'name' => null],
        ['id' => 2, 'name' => 'Bob'],
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('1,');
    expect($toon)->toContain('2,Bob');
});

it('quotes strings with special characters', function () {
    $data = ['message' => 'Hello, World: Test'];

    $toon = Toon::encode($data);

    expect($toon)->toContain('message: "Hello, World: Test"');
});

it('handles deeply nested structures', function () {
    $data = [
        'level1' => [
            'level2' => [
                'level3' => 'deep value',
            ],
        ],
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('level1:');
    expect($toon)->toContain('level2:');
    expect($toon)->toContain('level3: deep value');
});

it('reduces token count compared to json', function () {
    $data = [
        ['id' => 1, 'name' => 'Alice', 'email' => 'alice@example.com', 'active' => true],
        ['id' => 2, 'name' => 'Bob', 'email' => 'bob@example.com', 'active' => false],
        ['id' => 3, 'name' => 'Charlie', 'email' => 'charlie@example.com', 'active' => true],
    ];

    $json = json_encode($data);
    $toon = Toon::encode($data);

    expect(strlen($toon))->toBeLessThan(strlen($json));
});

it('omits null values when omit contains null', function () {
    config(['toon.omit' => ['null']]);

    $data = [
        'name' => 'Alice',
        'email' => null,
        'phone' => null,
        'city' => 'Amsterdam',
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('name: Alice');
    expect($toon)->toContain('city: Amsterdam');
    expect($toon)->not->toContain('email:');
    expect($toon)->not->toContain('phone:');
});

it('includes null values when omit is empty', function () {
    config(['toon.omit' => []]);

    $data = [
        'name' => 'Alice',
        'email' => null,
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('name: Alice');
    expect($toon)->toContain('email:');
});

it('omits empty strings when omit contains empty', function () {
    config(['toon.omit' => ['empty']]);

    $data = [
        'name' => 'Alice',
        'bio' => '',
        'city' => 'Amsterdam',
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('name: Alice');
    expect($toon)->toContain('city: Amsterdam');
    expect($toon)->not->toContain('bio:');
});

it('omits false values when omit contains false', function () {
    config(['toon.omit' => ['false']]);

    $data = [
        'name' => 'Alice',
        'active' => true,
        'deleted' => false,
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('name: Alice');
    expect($toon)->toContain('active: true');
    expect($toon)->not->toContain('deleted:');
});

it('omits all value types when omit contains all', function () {
    config(['toon.omit' => ['all']]);

    $data = [
        'name' => 'Alice',
        'email' => null,
        'bio' => '',
        'deleted' => false,
        'city' => 'Amsterdam',
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('name: Alice');
    expect($toon)->toContain('city: Amsterdam');
    expect($toon)->not->toContain('email:');
    expect($toon)->not->toContain('bio:');
    expect($toon)->not->toContain('deleted:');
});

it('omits specified keys via omit_keys', function () {
    config(['toon.omit_keys' => ['created_at', 'updated_at']]);

    $data = [
        'name' => 'Alice',
        'created_at' => '2024-01-01',
        'updated_at' => '2024-01-02',
        'city' => 'Amsterdam',
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('name: Alice');
    expect($toon)->toContain('city: Amsterdam');
    expect($toon)->not->toContain('created_at:');
    expect($toon)->not->toContain('updated_at:');
});

it('omit works with nested objects', function () {
    config(['toon.omit' => ['null', 'empty']]);

    $data = [
        'user' => [
            'name' => 'Alice',
            'email' => null,
            'bio' => '',
            'city' => 'Amsterdam',
        ],
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('name: Alice');
    expect($toon)->toContain('city: Amsterdam');
    expect($toon)->not->toContain('email:');
    expect($toon)->not->toContain('bio:');
});

it('still includes omitted values in tables for column alignment', function () {
    config(['toon.omit' => ['null', 'empty', 'false']]);

    $data = [
        ['id' => 1, 'name' => 'Alice', 'active' => true],
        ['id' => 2, 'name' => null, 'active' => false],
        ['id' => 3, 'name' => '', 'active' => true],
    ];

    $toon = Toon::encode($data);

    // Per TOON spec, null values in tables encode as "null"
    // Empty strings are quoted as "" per spec
    expect($toon)->toContain('[3]{id,name,active}:');
    expect($toon)->toContain('1,Alice,true');
    expect($toon)->toContain('2,null,false');
    expect($toon)->toContain('3,"",true');
});

it('replaces keys with aliases', function () {
    config(['toon.key_aliases' => ['created_at' => 'cat', 'updated_at' => 'uat']]);

    $data = [
        'name' => 'Alice',
        'created_at' => '2024-01-01',
        'updated_at' => '2024-01-02',
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('name: Alice');
    expect($toon)->toContain('cat: 2024-01-01');
    expect($toon)->toContain('uat: 2024-01-02');
    expect($toon)->not->toContain('created_at:');
    expect($toon)->not->toContain('updated_at:');
});

it('leaves non-aliased keys unchanged', function () {
    config(['toon.key_aliases' => ['created_at' => 'cat']]);

    $data = [
        'name' => 'Alice',
        'email' => 'alice@example.com',
        'created_at' => '2024-01-01',
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('name: Alice');
    expect($toon)->toContain('email: alice@example.com');
    expect($toon)->toContain('cat: 2024-01-01');
});

it('applies key aliases in table headers', function () {
    config(['toon.key_aliases' => ['created_at' => 'cat', 'updated_at' => 'uat']]);

    $data = [
        ['id' => 1, 'name' => 'Alice', 'created_at' => '2024-01-01'],
        ['id' => 2, 'name' => 'Bob', 'created_at' => '2024-01-02'],
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('[2]{id,name,cat}:');
    expect($toon)->not->toContain('created_at');
});

it('applies key aliases in nested objects', function () {
    config(['toon.key_aliases' => ['description' => 'desc']]);

    $data = [
        'user' => [
            'name' => 'Alice',
            'description' => 'A software developer',
        ],
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('user:');
    expect($toon)->toContain('name: Alice');
    expect($toon)->toContain('desc: A software developer');
    expect($toon)->not->toContain('description:');
});

it('formats DateTime objects with date_format', function () {
    config(['toon.date_format' => 'Y-m-d']);

    $data = [
        'name' => 'Alice',
        'created_at' => new DateTime('2024-01-15 14:30:00'),
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('name: Alice');
    expect($toon)->toContain('created_at: 2024-01-15');
});

it('formats ISO date strings with date_format', function () {
    config(['toon.date_format' => 'Y-m-d']);

    $data = [
        'name' => 'Alice',
        'created_at' => '2024-01-15T14:30:00+00:00',
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('name: Alice');
    expect($toon)->toContain('created_at: 2024-01-15');
});

it('formats date strings without time', function () {
    config(['toon.date_format' => 'd/m/Y']);

    $data = [
        'date' => '2024-01-15',
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('date: 15/01/2024');
});

it('limits number precision for floats', function () {
    config(['toon.number_precision' => 2]);

    $data = [
        'pi' => 3.14159265359,
        'price' => 99.999,
    ];

    $toon = Toon::encode($data);

    expect($toon)->toBe("pi: 3.14\nprice: 100");
});

it('preserves integers when number_precision is set', function () {
    config(['toon.number_precision' => 2]);

    $data = [
        'count' => 42,
        'price' => 99.5,
    ];

    $toon = Toon::encode($data);

    expect($toon)->toBe("count: 42\nprice: 99.5");
});

it('encodes backed enums as their value', function () {
    expect(Toon::encode(['status' => ToonTestStatus::Active]))->toBe('status: active');
});

it('encodes enums without a value as their name', function () {
    expect(Toon::encode(['suit' => ToonTestSuit::Hearts]))->toBe('suit: Hearts');
});

it('encodes the public properties of plain objects', function () {
    $rows = [
        new ToonTestPoint(1, new ToonTestLabel('a')),
        new ToonTestPoint(2, new ToonTestLabel('b')),
    ];

    expect(Toon::encode(['points' => $rows]))->toBe("points[2]{x,label{text}}:\n  1,a\n  2,b");
});

it('encodes what jsonSerialize returns when that is an object', function () {
    $value = new class implements JsonSerializable
    {
        public function jsonSerialize(): object
        {
            return new ToonTestLabel('a');
        }
    };

    expect(Toon::encode(['label' => $value]))->toBe("label:\n  text: a");
});

it('encodes an object that serializes to itself by its public properties', function () {
    $value = new class implements JsonSerializable
    {
        public int $id = 1;

        public function jsonSerialize(): static
        {
            return $this;
        }
    };

    expect(Toon::encode($value))->toBe('id: 1');
});

it('refuses objects that contain themselves', function () {
    $node = new ToonTestNode;
    $node->next = $node;

    expect(fn () => Toon::encode($node))->toThrow(ToonException::class, 'contains itself');

    $node->next = null;

    expect(Toon::encode($node))->toBe('next: null');
});

it('encodes the same object twice when it does not contain itself', function () {
    $label = new ToonTestLabel('a');

    expect(Toon::encode([$label, $label]))->toBe("[2]{text}:\n  a\n  a");
});

it('quotes keys that end in a newline', function () {
    $data = ["line\n" => 1, 'rows' => [["id\n" => 1]]];

    $toon = Toon::encode($data);

    expect($toon)->toBe("\"line\\n\": 1\nrows[1]{\"id\\n\"}:\n  1");
    expect(Toon::decode($toon))->toBe($data);
});

it('keeps strings that hold JSON as strings', function (string $json) {
    expect(Toon::decode(Toon::encode($json)))->toBe($json);
})->with(['{"a":1}', '[1,2]', ' []']);

it('refuses strings that are not valid UTF-8', function () {
    expect(fn () => Toon::encode(['name' => "\xff"]))->toThrow(ToonException::class, 'UTF-8');
    expect(fn () => Toon::encode(["\xff" => 1]))->toThrow(ToonException::class, 'UTF-8');
});

it('truncates long strings', function () {
    config(['toon.truncate_strings' => 20]);

    $data = [
        'name' => 'Alice',
        'bio' => 'This is a very long biography that should be truncated.',
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('name: Alice');
    expect($toon)->toContain('bio: This is a very long ...');
    expect($toon)->not->toContain('truncated');
});

it('does not truncate short strings', function () {
    config(['toon.truncate_strings' => 50]);

    $data = [
        'name' => 'Alice',
        'city' => 'Amsterdam',
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('name: Alice');
    expect($toon)->toContain('city: Amsterdam');
    expect($toon)->not->toContain('...');
});

it('leaves dates unchanged when date_format is null', function () {
    config(['toon.date_format' => null]);

    $data = [
        'created_at' => '2024-01-15T14:30:00+00:00',
    ];

    $toon = Toon::encode($data);

    // Should keep the original ISO format (quoted because of colons)
    expect($toon)->toContain('created_at: "2024-01-15T14:30:00+00:00"');
});

it('handles Laravel Collections as values', function () {
    $data = [
        'count' => 2,
        'items' => collect([
            ['id' => 1, 'name' => 'Alice'],
            ['id' => 2, 'name' => 'Bob'],
        ]),
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('count: 2');
    expect($toon)->toContain('items[2]{id,name}:');
    expect($toon)->toContain('1,Alice');
    expect($toon)->toContain('2,Bob');
    // Should NOT contain JSON
    expect($toon)->not->toContain('[{"id"');
});

it('handles nested Collections with objects', function () {
    $data = [
        'total' => 2,
        'users' => collect([
            ['id' => 1, 'name' => 'Alice', 'meta' => ['role' => 'admin']],
            ['id' => 2, 'name' => 'Bob', 'meta' => ['role' => 'user']],
        ]),
    ];

    $toon = Toon::encode($data);

    expect($toon)->toContain('total: 2');
    expect($toon)->toContain('users[2]{id,name,meta{role}}:');
    expect($toon)->toContain('1,Alice,admin');
    expect($toon)->not->toContain('[{"id"');
});

it('encodes a nested Collection via toToon macro', function () {
    $data = collect([
        ['id' => 1, 'name' => 'Alice', 'meta' => collect(['role' => 'admin'])],
        ['id' => 2, 'name' => 'Bob', 'meta' => collect(['role' => 'user'])],
    ]);

    $toon = $data->toToon();

    expect($toon)->toContain('[2]{id,name,meta{role}}:');
    expect($toon)->toContain('1,Alice,admin');
    // Should NOT contain JSON
    expect($toon)->not->toContain('[{"id"');
});

it('encodes an Eloquent model via toToon macro', function () {
    Model::unguard();

    $user = new (new class extends Model {})([
        'name' => 'Alice',
        'city' => 'Amsterdam',
    ]);

    $toon = $user->toToon();
    expect($toon)->toContain('name: Alice');
    expect($toon)->toContain('city: Amsterdam');
    expect($toon)->not->toContain('...');
});

enum ToonTestStatus: string
{
    case Active = 'active';
}

enum ToonTestSuit
{
    case Hearts;
}

class ToonTestLabel
{
    public function __construct(public string $text) {}
}

class ToonTestPoint
{
    public function __construct(public int $x, public ToonTestLabel $label, protected string $secret = 'hidden') {}
}

class ToonTestNode
{
    public ?ToonTestNode $next = null;
}
