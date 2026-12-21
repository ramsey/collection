<?php

declare(strict_types=1);

namespace Ramsey\Collection\Test\Tool;

use Ramsey\Collection\Exception\InvalidPropertyOrMethod;
use Ramsey\Collection\Test\TestCase;
use Ramsey\Collection\Tool\ValueExtractorTrait;

/**
 * Cover up all possible outcomes of the ValueExtractorTrait.
 */
class ValueExtractorTraitTest extends TestCase
{
    public function testShouldRaiseExceptionWhenPropertyOrMethodNotExist(): void
    {
        $test = new class {
            use ValueExtractorTrait;

            public function __invoke(string $propertyOrMethod): mixed
            {
                return $this->extractValue($this, $propertyOrMethod);
            }

            public function getType(): string
            {
                return 'foo';
            }
        };

        $this->expectException(InvalidPropertyOrMethod::class);
        $this->expectExceptionMessage('Method or property "undefinedMethod" not defined in');

        $test('undefinedMethod');
    }

    public function testShouldExtractValueByMethod(): void
    {
        $test = new class {
            use ValueExtractorTrait;

            public function __invoke(string $propertyOrMethod): mixed
            {
                return $this->extractValue($this, $propertyOrMethod);
            }

            public function testMethod(): string
            {
                return 'works!';
            }

            public function getType(): string
            {
                return 'bar';
            }
        };

        $this->assertSame('works!', $test('testMethod'), 'Could not extract value by method');
    }

    public function testShouldExtractValueByProperty(): void
    {
        $test = new class {
            use ValueExtractorTrait;

            public string $testProperty = 'works!';

            public function __invoke(string $propertyOrMethod): mixed
            {
                return $this->extractValue($this, $propertyOrMethod);
            }

            public function getType(): string
            {
                return 'baz';
            }
        };

        $this->assertSame('works!', $test('testProperty'), 'Could not extract value by property');
    }

    public function testShouldExtractValueByMagicMethod(): void
    {
        $test = new class {
            use ValueExtractorTrait;

            public function __invoke(string $propertyOrMethod): mixed
            {
                return $this->extractValue($this, $propertyOrMethod);
            }

            public function __get(string $name): mixed
            {
                if ($name === 'magic_property') {
                    return 'value';
                }

                return null;
            }

            public function __isset(string $name): bool
            {
                return $name === 'magic_property';
            }

            public function getType(): string
            {
                return 'qux';
            }
        };

        $this->assertSame('value', $test('magic_property'), 'Could not extract value by magic method');
    }

    public function testShouldExtractValueByMethodWhenPrivatePropertyExistsWithSameName(): void
    {
        $test = new class {
            use ValueExtractorTrait;

            public function __invoke(mixed $element, string $propertyOrMethod): mixed
            {
                return $this->extractValue($element, $propertyOrMethod);
            }

            public function getType(): string
            {
                return 'fudge';
            }
        };

        $element = new class {
            private string $testProperty = 'works!';

            public function testProperty(): string
            {
                return $this->testProperty;
            }
        };

        $this->assertSame('works!', $test($element, 'testProperty'), 'Could not extract value by method');
    }

    public function testShouldRaiseCollectionExceptionWhenPropertyIsNotPublicAndHasNoAccessor(): void
    {
        $test = new class {
            use ValueExtractorTrait;

            public function __invoke(mixed $element, string $propertyOrMethod): mixed
            {
                return $this->extractValue($element, $propertyOrMethod);
            }

            public function getType(): string
            {
                return 'fudge';
            }
        };

        $element = new class {
            protected string $testProperty = 'works!';
        };

        $this->expectException(InvalidPropertyOrMethod::class);
        $this->expectExceptionMessage('Method or property "testProperty" not defined in');

        $test($element, 'testProperty');
    }

    public function testShouldExtractNonPublicPropertyWhenElementHasMagicGetter(): void
    {
        $test = new class {
            use ValueExtractorTrait;

            public function __invoke(mixed $element, string $propertyOrMethod): mixed
            {
                return $this->extractValue($element, $propertyOrMethod);
            }

            public function getType(): string
            {
                return 'fudge';
            }
        };

        $element = new class {
            private int $id = 1;

            public function __get(string $name): mixed
            {
                return $this->$name;
            }
        };

        $this->assertSame(1, $test($element, 'id'), 'Could not extract non-public property through __get()');
    }

    public function testShouldExtractNullNonPublicPropertyWhenElementHasMagicGetterAndIsset(): void
    {
        $test = new class {
            use ValueExtractorTrait;

            public function __invoke(mixed $element, string $propertyOrMethod): mixed
            {
                return $this->extractValue($element, $propertyOrMethod);
            }

            public function getType(): string
            {
                return 'fudge';
            }
        };

        $element = new class {
            /** @phpstan-ignore-next-line */
            private ?int $id = null;

            public function __get(string $name): mixed
            {
                return $this->$name;
            }

            public function __isset(string $name): bool
            {
                return isset($this->$name);
            }
        };

        $this->assertNull($test($element, 'id'), 'Could not extract null non-public property through __get()');
    }

    public function testShouldExtractValueByPropertyWhenPrivateMethodExistsWithSameName(): void
    {
        $test = new class {
            use ValueExtractorTrait;

            public function __invoke(mixed $element, string $propertyOrMethod): mixed
            {
                return $this->extractValue($element, $propertyOrMethod);
            }

            public function getType(): string
            {
                return 'fudge';
            }
        };

        $element = new class {
            public string $testProperty = 'works!';

            /** @phpstan-ignore-next-line */
            private function testProperty(): string
            {
                return 'does not work!';
            }
        };

        $this->assertSame('works!', $test($element, 'testProperty'), 'Could not extract value by property');
    }
}
