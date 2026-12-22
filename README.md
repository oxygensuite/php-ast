# oxygensuite/php-ast

A lightweight formula engine for PHP built on an Abstract Syntax Tree (AST). Parse, evaluate, and transform expressions with support for variables, functions, wildcards, and operator precedence.

## Requirements

- PHP 8.4+
- ext-ctype
- ext-mbstring

## Installation

```bash
composer require oxygensuite/php-ast
```

## Quick Start

```php
use OxygenSuite\PhpAst\Formulas\FormulaEvaluator;

$evaluator = new FormulaEvaluator();

$data = [
    'lines' => [
        ['quantity' => 2, 'unit_price' => 10.0, 'discount' => 0],
        ['quantity' => 3, 'unit_price' => 15.0, 'discount' => 5],
        ['quantity' => 1, 'unit_price' =>  8.0, 'discount' => 0],
    ],
];

// Variable access (dot-notation)
$evaluator->evaluate('lines.0.quantity', $data); // 2

// Arithmetic
$evaluator->evaluate('lines.0.quantity * lines.0.unit_price', $data); // 20.0

// Wildcards
$evaluator->evaluate('SUM(lines.*.quantity)', $data); // 6

// Functions
$evaluator->evaluate('MAP(lines; quantity * unit_price - discount)', $data); // [20, 40, 8]
```

## Variables

Variables use **dot-notation** for nested property access. Types are preserved (string, int, float, bool, null, array).

| Syntax             | Resolves to                     |
|--------------------|---------------------------------|
| `uid`              | `$data['uid']`                  |
| `lines.0.quantity` | `$data['lines'][0]['quantity']` |
| `a.b.c`            | `$data['a']['b']['c']`          |

Variables can be used directly in expressions:

```php
$evaluator->evaluate('lines.0.quantity * lines.0.unit_price', $data);
$evaluator->evaluate('(base_price + tax) * quantity', $data);
```

## Wildcards

The `*` wildcard extracts values across all items in an array.

```php
// Single-level: lines.*.quantity → PLUCK(lines; "quantity")
$evaluator->evaluate('lines.*.quantity', $data); // [2, 3, 1]

// Multi-level: lines.*.taxes.*.amount → extracts all tax amounts from all lines
$evaluator->evaluate('SUM(lines.*.taxes.*.amount)', $data);
```

## Operators

Listed from highest to lowest precedence:

| Precedence | Operators                         | Description                      |
|------------|-----------------------------------|----------------------------------|
| 1          | `**`                              | Exponentiation                   |
| 2          | `*` `/` `%`                       | Multiplication, division, modulo |
| 3          | `+` `-`                           | Addition, subtraction; `+` joins text |
| 4          | `==` `!=` `<` `>` `<=` `>=` `<=>` | Comparison                       |
| 5          | `&&`                              | Logical AND                      |
| 6          | `\|\|`                            | Logical OR                       |
| 7          | `??` `?:`                         | Null coalescing, elvis           |

Parentheses override precedence: `(a + b) * c`. Operators of one level are read from left to right, `**` too, and a
leading minus comes first: `2 ** 3 ** 2` is `64` and `-2 ** 2` is `4`. `true`, `false` and `null` are the values, not
names.

Variables keep their values' types, so text compares and combines as text: `customer.name == "ACME"`, `street || city`.
`==` and `!=` match two texts exactly, so `"24.00" == "24"` is false; compare with a number to compare amounts: `"24.00"
== 24` is true. `<`, `>` and the rest read texts that are numbers as numbers. `+` adds numbers, including a number
written as text when the other side is a number (`"1" + 5` is `6`), and joins text otherwise, so codes keep their digits
(`"001" + "12"` is `"00112"`). `&&`, `||` and `?:` read a value as true or false the way `IF()` does: text is false only
when it is `""`, `"0"` or `"false"`.

## Functions

All functions use **semicolons** (`;`) as argument separators.

### Aggregation

| Function        | Description                                                   | Example                   |
|-----------------|---------------------------------------------------------------|---------------------------|
| `SUM(values)`   | Sum of numeric values                                         | `SUM(lines.*.quantity)`   |
| `AVG(values)`   | Average                                                       | `AVG(lines.*.unit_price)` |
| `MIN(values)`   | Minimum value                                                 | `MIN(lines.*.unit_price)` |
| `MAX(values)`   | Maximum value                                                 | `MAX(lines.*.quantity)`   |
| `COUNT(values)` | Number of elements, 1 for a single value, 0 for a missing one | `COUNT(lines.*.quantity)` |

### Rounding

| Function                  | Description                 | Example                           |
|---------------------------|-----------------------------|-----------------------------------|
| `ROUND(value; precision)` | Round to precision decimals | `ROUND(10.567; 2)` &rarr; `10.57` |
| `CEIL(value)`             | Round up                    | `CEIL(10.1)` &rarr; `11`          |
| `FLOOR(value)`            | Round down                  | `FLOOR(10.9)` &rarr; `10`         |

`FIXED(number; decimals)` writes a number as text with exactly that many decimals (default 2, at most 10), for printing:
`FIXED(1.5; 5)` &rarr; `1.50000`. A [number resolver](#number-resolvers) gives it other separators.

`CURRENCY(number; decimals)` writes a number as text, as an amount: with at least 2 decimals and any further
ones it has, or rounded to exactly the decimals given (at most 10): `CURRENCY(4)` &rarr; `4.00`, `CURRENCY(0.12345)`
&rarr; `0.12345`, `CURRENCY(0.12345; 2)` &rarr; `0.12`. A [currency resolver](#currency-resolvers) gives it other
separators and a currency symbol.

The result of both is text, so calculate before them: `FIXED(net * 2)`, not `FIXED(net) * 2`.

### Array Manipulation

| Function                        | Description                                | Example                             |
|---------------------------------|--------------------------------------------|-------------------------------------|
| `PLUCK(array; "key")`           | Extract column from array of objects       | `PLUCK(lines; "quantity")`          |
| `FLAT(array; depth)`            | Flatten nested arrays (default depth: 1)   | `FLAT(lines.*.taxes; 2)`             |
| `MAP(array; expr)`              | Apply expression per item                  | `MAP(lines; quantity * unit_price)` |
| `FILTER(array; condition)`      | Filter items by condition                  | `FILTER(lines; unit_price > 10)`    |
| `GROUP(array; "key")`           | Group items by key                         | `GROUP(lines; "tax_category")`      |
| `SORT(array)`                   | Sort array                                 | `SORT(lines.*.quantity)`            |
| `JOIN(array; separator)`        | Join into string                           | `JOIN(lines.*.quantity; ",")`       |
| `CONCAT(value; …)`              | Join values as text, lists item by item    | `CONCAT(series; "-"; number)`       |
| `TEXTJOIN(separator; value; …)` | Join the non-blank values with a separator | `TEXTJOIN(" "; street; number)`     |
| `FIRST(array)`                  | First element                              | `FIRST(lines)`                      |
| `LAST(array)`                   | Last element                               | `LAST(lines)`                       |
| `LEN(text)`                     | Number of characters                       | `LEN(header.invoice_number)`        |

### Conditional

| Function                        | Description                       | Example                               |
|---------------------------------|-----------------------------------|---------------------------------------|
| `IF(cond; true_val; false_val)` | Conditional                       | `IF(quantity > 10; "bulk"; "single")` |
| `VALUE(array; "key")`           | Get value by key                  | `VALUE(line; "quantity")`             |
| `EMPTY(value)`                  | Missing, blank or an empty list   | `EMPTY(customer.name)`                |
| `EXISTS(value)`                 | Not empty: zero counts as a value | `EXISTS(header.series)`               |

`NOT(condition)` tells whether a condition does not hold, and `TRANSLATE(text)` gives a text's translation, from a
[translation resolver](#translation-resolvers).

`IFEMPTY(value; default; …)` gives the first value that is not empty; unlike `?:`, zero counts as a value.
`ADDRESS(address)` writes a record with `street`, `building_number`, `postal_code` and `city` on one line, without the
parts it lacks: `Ermou 1, 10551 Athens`.

`SWITCH(value; case; result; …; default)` gives the result of the first case the value is, and `IN(value; option; …)`
whether it is one of the options. Both compare as `==` does: texts match exactly, so `"1.1"` is not `"1.10"`, and a
missing value is the same as `0` and `""`. `STARTSWITH(text; prefix; …)` tells whether a text starts with one of the
prefixes:

```php
$evaluator->evaluate('SWITCH(currency; "EUR"; "€"; "USD"; "$"; currency)', ['currency' => 'EUR']); // €
$evaluator->evaluate('IN(type; "1.2"; "1.3")', ['type' => '1.3']);                                 // true
$evaluator->evaluate('STARTSWITH(type; "11.")', ['type' => '11.2']);                               // true
```

## Composing Functions

Functions can be nested and combined with arithmetic:

```php
// Sum of (quantity * unit_price) per line
$evaluator->evaluate('SUM(MAP(lines; quantity * unit_price))', $data);

// Filter then sum
$evaluator->evaluate('SUM(PLUCK(FILTER(lines; tax_category == 1); "net_amount"))', $data);

// Grouped aggregation
$evaluator->evaluate('GROUP(lines; "tax_category")', $data);
// → [1 => [...], 2 => [...], 3 => [...]]

// Arithmetic on aggregated results
$evaluator->evaluate('SUM(lines.*.net_amount) + SUM(lines.*.vat_amount)', $data);
```

## Context Providers

For injecting external values (e.g., configuration, session data) into formula evaluation:

```php
use OxygenSuite\PhpAst\ContextProvider\ContextProvider;

class MyContext implements ContextProvider
{
    public function getContextValue(string $key): mixed
    {
        return match ($key) {
            'tax_rate' => 0.24,
            'currency' => 'EUR',
            default => null,
        };
    }
}

$evaluator = new FormulaEvaluator(new MyContext());
$evaluator->evaluate('unit_price * tax_rate', $data); // uses tax_rate from context
```

Context values take priority over data array values. Inside `MAP()` and `FILTER()`, a field the item has comes first:
in `MAP(lines; amount * tax_rate)`, `amount` is each line's even when the context has an `amount` too.

### Wildcard Resolvers

A context provider that also implements `WildcardResolver` decides which items a wildcard path reads, for example the
current line of a loop over `lines`. It gets each wildcard path as the formula writes it, and whether a function reads
it as its list (`SUM(lines.*.net_amount)`, `COUNT(lines.*.taxes)`), and returns the path to read instead, or `null` to
read every item:

```php
use OxygenSuite\PhpAst\ContextProvider\ContextProvider;
use OxygenSuite\PhpAst\ContextProvider\WildcardResolver;

class CurrentLine implements ContextProvider, WildcardResolver
{
    public function __construct(private int $line) {}

    public function getContextValue(string $key): mixed
    {
        return null;
    }

    public function resolveWildcardPath(string $path, bool $asList): ?string
    {
        // The current line's values, except where a function sums or counts all lines
        return $asList ? null : preg_replace('/^lines\.\*/', "lines.{$this->line}", $path);
    }
}

$evaluator = new FormulaEvaluator(new CurrentLine(2));
$evaluator->evaluate('lines.*.net_amount / SUM(lines.*.net_amount)', $data); // line 2's share of the total
```

A function's `#[FunctionDefinition]` says which argument it reads as a list (`listArgument`), whether only when it is
the only argument (`listArgumentAlone`, as for `SUM`, which otherwise adds up its arguments), whether its result
keeps the keys of that list (`keepsKeys`, as for `FILTER` and `MAP`), and whether its result is items of that list
(`keepsItems`, as for `FILTER` and `SORT`).

### Scope Resolvers

A context provider that also implements `ScopeResolver` reads every name of a formula itself. It gets the name as the
formula writes it and the items of `MAP()` and `FILTER()` it is read in, innermost first, each with the path of its
list when that is a path (`taxes` in `MAP(FILTER(taxes; amount > 0); amount)`), and returns the name's value. It can so
decide which scope a name belongs to, an item, a loop of its own or the data, by a schema rather than by the keys an
item happens to have:

```php
use OxygenSuite\PhpAst\ContextProvider\ContextProvider;
use OxygenSuite\PhpAst\ContextProvider\ScopeResolver;

class Scoped implements ContextProvider, ScopeResolver
{
    public function __construct(private array $data) {}

    public function getContextValue(string $key): mixed
    {
        return $this->resolveName($key, []);
    }

    public function resolveName(string $path, array $items): mixed
    {
        // A line's "discount" is the line's, also on a line without one
        foreach ($items as ['item' => $item, 'path' => $list]) {
            if ($list === 'lines' && $path === 'discount') {
                return $item['discount'] ?? null;
            }
        }

        return $this->data[$path] ?? null;
    }
}
```

### Number Resolvers

A context provider that also implements `NumberResolver` writes the numbers `FIXED()` gives as text, with its own
separators for example:

```php
public function resolveNumber(int|float $value, int $decimals): string
{
    return number_format($value, $decimals, ',', '.');
}
```

### Currency Resolvers

A context provider that also implements `CurrencyResolver` writes the amounts `CURRENCY()` gives as text, with its own
separators and currency symbol for example. `$decimals` is `null` when the formula gives none: the amount then has at
least 2 decimals and keeps any further ones. A number that is text, as `"1250.50"`, comes as that text, so none of its
decimals are lost:

```php
public function resolveCurrency(int|float|string $value, ?int $decimals): string
{
    return $decimals === null
        ? $this->formatter->amount($value)
        : number_format((float) $value, $decimals, ',', '.') . ' €';
}
```

### Translation Resolvers

A context provider that also implements `TranslationResolver` translates the texts `TRANSLATE()` is given:

```php
public function resolveTranslation(string $text): string
{
    return $this->texts[$text] ?? $text;
}
```

### Text Resolvers

A context provider that also implements `TextResolver` rewrites the texts a formula writes in quotes when the formula
is evaluated, to translate them for example. It gets each text with its escapes read (`"Say \"hi\""` gives
`Say "hi"`), and what it returns is a value: quotes, `;` or a trailing `\` in it are never read as part of the formula.
A parsed formula is cached, so the texts are rewritten on every evaluation, never when the formula is parsed:

```php
use OxygenSuite\PhpAst\ContextProvider\ContextProvider;
use OxygenSuite\PhpAst\ContextProvider\TextResolver;

class English implements ContextProvider, TextResolver
{
    public function getContextValue(string $key): mixed
    {
        return null;
    }

    public function resolveText(string $text): string
    {
        return ['Σύνολο' => 'Total'][$text] ?? $text;
    }
}

$evaluator = new FormulaEvaluator(new English());
$evaluator->evaluate('CONCAT("Σύνολο: "; total)', ['total' => 12.4]); // "Σύνολο: 12.4": "Σύνολο: " has no translation
$evaluator->evaluate('CONCAT("Σύνολο"; ": "; total)', ['total' => 12.4]); // "Total: 12.4"
```

## Caching

Parsed ASTs are automatically cached per evaluator instance (default: 1000 entries). Repeated evaluation of the same formula string skips parsing entirely.

```php
$evaluator->getCacheStats(); // ['hits' => 42, 'misses' => 10, 'size' => 10, 'hitRate' => 0.807]
$evaluator->clearCache();
```

## Error Handling

| Scenario             | Behavior                  |
|----------------------|---------------------------|
| Missing variable     | Returns `null`            |
| Division by zero     | Returns `0`               |
| Unknown function     | Throws `ParseException`   |
| Invalid expression   | Throws `ParseException`   |
| Arithmetic on text   | Throws `RuntimeException` |
| Arithmetic on a list | Throws `RuntimeException` |
| Nesting depth > 512  | Throws `RuntimeException` |

## License

MIT
