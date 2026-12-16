<?php

namespace Pop\Utils\Test;

use Pop\Utils\Str;
use PHPUnit\Framework\TestCase;

class StrTest extends TestCase
{

    public function testCreateSlug()
    {
        $this->assertEquals('hello-world-home-page', Str::createSlug('Hello World | Home Page'));
    }

    public function testCreateLinks()
    {
        $html = <<<HTML
Testing test@test.com here is a website
https://www.google.com/
Here is another website http://test.com and an FTP site at ftp://ftp.test.com
HTML;

        $links = Str::createLinks($html, ['target' => '_blank']);
        $this->assertStringContainsString('<a target="_blank" href="mailto:test@test.com">test@test.com</a>', $links);
        $this->assertStringContainsString('<a target="_blank" href="https://www.google.com/">https://www.google.com/</a>', $links);
        $this->assertStringContainsString('<a target="_blank" href="http://test.com">http://test.com</a>', $links);
        $this->assertStringContainsString('<a target="_blank" href="ftp://ftp.test.com">ftp://ftp.test.com</a>', $links);
    }

    public function testCreateRandom()
    {
        $this->assertEquals(6, strlen(Str::createRandom(6)));
        $this->assertEquals(8, strlen(Str::createRandom(8, Str::LOWERCASE)));
        $this->assertEquals(10, strlen(Str::createRandom(10, Str::UPPERCASE)));
    }

    public function testCreateRandomAlphaNum()
    {
        $this->assertEquals(0, preg_match('/[!?#$%&@\-\_\+\*=\,\.:;\(\)\[\]\{\}]/', Str::createRandomAlphaNum(6)));
        $this->assertEquals(0, preg_match('/[!?#$%&@\-\_\+\*=\,\.:;\(\)\[\]\{\}]/', Str::createRandomAlphaNum(8, Str::LOWERCASE)));
        $this->assertEquals(0, preg_match('/[!?#$%&@\-\_\+\*=\,\.:;\(\)\[\]\{\}]/', Str::createRandomAlphaNum(10, Str::UPPERCASE)));
    }

    public function testCreateRandomAlpha()
    {
        $this->assertEquals(0, preg_match('/[0123456789!?#$%&@\-\_\+\*=\,\.:;\(\)\[\]\{\}]/', Str::createRandomAlpha(6)));
        $this->assertEquals(0, preg_match('/[0123456789!?#$%&@\-\_\+\*=\,\.:;\(\)\[\]\{\}]/', Str::createRandomAlpha(8, Str::LOWERCASE)));
        $this->assertEquals(0, preg_match('/[0123456789!?#$%&@\-\_\+\*=\,\.:;\(\)\[\]\{\}]/', Str::createRandomAlpha(10, Str::UPPERCASE)));
    }

    public function testCreateRandomNumeric()
    {
        $this->assertEquals(1, preg_match('/[0123456789]/', Str::createRandomNumeric(6)));
    }

    public function testGenerateRandomString()
    {
        $string = Str::generateRandomString(32, [str_split('ABC'), str_split('123')]);

        $this->assertEquals(32, strlen($string));
        $this->assertEquals(0, preg_match('/[^ABC123]/', $string), 'a character came from outside the provided charsets');
    }

    public function testGenerateRandomStringDrawsFromEveryCharsetAndVaries()
    {
        // Two single-character charsets, 200 draws: both characters have to appear. Catches a source
        // stuck on one charset or one index, which is how a broken random generator usually presents.
        // Collected as values, not keys: PHP coerces the numeric string '1' to int 1 when it is
        // used as an array key, which makes an assertSame() against the expected strings fail.
        $seen = [];
        for ($i = 0; $i < 200; $i++) {
            $seen[] = Str::generateRandomString(1, [['A'], ['1']]);
        }
        $seen = array_values(array_unique($seen));
        sort($seen, SORT_STRING);
        $this->assertSame(['1', 'A'], $seen);

        // 500 ten-digit draws out of a 10^10 space: a repeat would mean the source is effectively
        // constant. This is NOT a test of cryptographic strength -- that property is not observable
        // from the output at all -- it only fails loudly if the generator stops generating.
        $draws = [];
        for ($i = 0; $i < 500; $i++) {
            $draws[] = Str::createRandomNumeric(10);
        }
        $this->assertGreaterThan(495, count(array_unique($draws)));
    }

    public function testGenerateRandomStringUsesACryptographicSource()
    {
        // The tests above pass with either source -- a CSPRNG is not observable from its output --
        // so the property is asserted structurally instead. ReflectionMethod's line range covers the
        // body only, not the docblock above it, so the explanation there (which names rand() several
        // times) is not matched and cannot make this pass vacuously.
        $method = new \ReflectionMethod(Str::class, 'generateRandomString');
        $body   = implode('', array_slice(
            file($method->getFileName()),
            $method->getStartLine() - 1,
            $method->getEndLine() - $method->getStartLine() + 1
        ));

        $this->assertStringContainsString('random_int(', $body);
        $this->assertDoesNotMatchRegularExpression(
            '/\b(?:mt_)?rand\s*\(/', $body,
            'generateRandomString() must not draw from a non-cryptographic source: it generates MFA codes and tokens'
        );
    }

    public function testCaseConvert()
    {
        $this->assertEquals('titleCase', Str::titleCaseToCamelCase('TitleCase'));
        $this->assertEquals('title-case', Str::titleCaseToKebabCase('TitleCase'));
        $this->assertEquals('title-case', Str::titleCaseToDash('TitleCase'));
        $this->assertEquals('title_case', Str::titleCaseToSnakeCase('TitleCase'));
        $this->assertEquals('title_case', Str::titleCaseToUnderscore('TitleCase'));
        $this->assertEquals('Title\Case', Str::titleCaseToNamespace('TitleCase'));
        $this->assertEquals('Title/Case', Str::titleCaseToPath('TitleCase'));
        $this->assertEquals('title/case', Str::titleCaseToPath('TitleCase', false));
        $this->assertEquals('Title/Case', Str::titleCaseToUrl('TitleCase'));
        $this->assertEquals('title/case', Str::titleCaseToUri('TitleCase', false));

        $this->assertEquals('CamelCase', Str::camelCaseToTitleCase('camelCase'));
        $this->assertEquals('camel-case', Str::camelCaseToKebabCase('camelCase'));
        $this->assertEquals('camel-case', Str::camelCaseToDash('camelCase'));
        $this->assertEquals('camel_case', Str::camelCaseToSnakeCase('camelCase'));
        $this->assertEquals('camel_case', Str::camelCaseToUnderscore('camelCase'));
        $this->assertEquals('camel\Case', Str::camelCaseToNamespace('camelCase'));
        $this->assertEquals('camel/Case', Str::camelCaseToPath('camelCase'));
        $this->assertEquals('camel/case', Str::camelCaseToPath('camelCase', false));
        $this->assertEquals('camel/Case', Str::camelCaseToUrl('camelCase'));
        $this->assertEquals('camel/case', Str::camelCaseToUri('camelCase', false));

        $this->assertEquals('DashedString', Str::dashToTitleCase('dashed-string'));
        $this->assertEquals('dashedString', Str::dashToCamelCase('dashed-string'));
        $this->assertEquals('dashed_string', Str::dashToSnakeCase('dashed-string'));
        $this->assertEquals('dashed_string', Str::dashToUnderscore('dashed-string'));
        $this->assertEquals('Dashed\String', Str::dashToNamespace('dashed-string'));
        $this->assertEquals('Dashed/String', Str::dashToPath('dashed-string'));
        $this->assertEquals('dashed/string', Str::dashToPath('dashed-string', false));
        $this->assertEquals('Dashed/String', Str::dashToUri('dashed-string'));
        $this->assertEquals('dashed/string', Str::dashToUrl('dashed-string', false));

        $this->assertEquals('KebabString', Str::kebabCaseToTitleCase('kebab-string'));
        $this->assertEquals('kebabString', Str::kebabCaseToCamelCase('kebab-string'));
        $this->assertEquals('kebab_string', Str::kebabCaseToSnakeCase('kebab-string'));
        $this->assertEquals('kebab_string', Str::kebabCaseToUnderscore('kebab-string'));
        $this->assertEquals('Kebab\String', Str::kebabCaseToNamespace('kebab-string'));
        $this->assertEquals('Kebab/String', Str::kebabCaseToPath('kebab-string'));
        $this->assertEquals('kebab/string', Str::kebabCaseToPath('kebab-string', false));
        $this->assertEquals('Kebab/String', Str::kebabCaseToUri('kebab-string'));
        $this->assertEquals('kebab/string', Str::kebabCaseToUrl('kebab-string', false));

        $this->assertEquals('UnderscoreString', Str::underscoreToTitleCase('underscore_string'));
        $this->assertEquals('underscoreString', Str::underscoreToCamelCase('underscore_string'));
        $this->assertEquals('underscore-string', Str::underscoreToKebabCase('underscore_string'));
        $this->assertEquals('underscore-string', Str::underscoreToDash('underscore_string'));
        $this->assertEquals('Underscore\String', Str::underscoreToNamespace('underscore_string'));
        $this->assertEquals('Underscore/String', Str::underscoreToPath('underscore_string'));
        $this->assertEquals('underscore/string', Str::underscoreToPath('underscore_string', false));
        $this->assertEquals('Underscore/String', Str::underscoreToUrl('underscore_string'));
        $this->assertEquals('underscore/string', Str::underscoreToUri('underscore_string', false));

        $this->assertEquals('SnakeCaseString', Str::snakeCaseToTitleCase('snake_case_string'));
        $this->assertEquals('snakeCaseString', Str::snakeCaseToCamelCase('snake_case_string'));
        $this->assertEquals('snake-case-string', Str::snakeCaseToKebabCase('snake_case_string'));
        $this->assertEquals('snake-case-string', Str::snakeCaseToDash('snake_case_string'));
        $this->assertEquals('Snake\Case\String', Str::snakeCaseToNamespace('snake_case_string'));
        $this->assertEquals('Snake/Case/String', Str::snakeCaseToPath('snake_case_string'));
        $this->assertEquals('snake/case/string', Str::snakeCaseToPath('snake_case_string', false));
        $this->assertEquals('Snake/Case/String', Str::snakeCaseToUri('snake_case_string'));
        $this->assertEquals('snake/case/string', Str::snakeCaseToUrl('snake_case_string', false));

        $this->assertEquals('NamespaceString', Str::namespaceToTitleCase('Namespace\String'));
        $this->assertEquals('namespaceString', Str::namespaceToCamelCase('Namespace\String'));
        $this->assertEquals('namespace-string', Str::namespaceToKebabCase('Namespace\String'));
        $this->assertEquals('Namespace-String', Str::namespaceToDash('Namespace\String', true));
        $this->assertEquals('namespace_string', Str::namespaceToSnakeCase('Namespace\String'));
        $this->assertEquals('namespace_string', Str::namespaceToUnderscore('Namespace\String'));
        $this->assertEquals('Namespace/String', Str::namespaceToPath('Namespace\String'));
        $this->assertEquals('namespace/string', Str::namespaceToPath('Namespace\String', false));
        $this->assertEquals('Namespace/String', Str::namespaceToUrl('Namespace\String'));
        $this->assertEquals('namespace/string', Str::namespaceToUri('Namespace\String', false));

        $this->assertEquals('PathString', Str::pathToTitleCase('Path/String'));
        $this->assertEquals('pathString', Str::pathToCamelCase('/Path/String'));
        $this->assertEquals('path-string', Str::pathToKebabCase('Path/String'));
        $this->assertEquals('Path-String', Str::pathToDash('Path/String', true));
        $this->assertEquals('path_string', Str::pathToSnakeCase('Path/String'));
        $this->assertEquals('path_string', Str::pathToUnderscore('Path/String'));
        $this->assertEquals('Path\String', Str::pathToNamespace('Path/String'));

        $this->assertEquals('UrlString', Str::uriToTitleCase('/url/string'));
        $this->assertEquals('urlString', Str::urlToCamelCase('url/string'));
        $this->assertEquals('url-string', Str::uriToKebabCase('url/string'));
        $this->assertEquals('Url-String', Str::urlToDash('url/string', true));
        $this->assertEquals('url_string', Str::uriToSnakeCase('url/string'));
        $this->assertEquals('url_string', Str::urlToUnderscore('url/string'));
        $this->assertEquals('Url\String', Str::uriToNamespace('url/string'));
    }

    public function testDetectSeparator()
    {
        $this->assertEquals('', Str::detectSeparator('NoSeparator'));
    }

    public function testStripSpecialCharacters()
    {
        $string = 'Hello World!?#@$ What_is-up?!';
        $this->assertEquals('Hello World What_is-up', Str::stripSpecialCharacters($string));
        $this->assertEquals('Hello World Whatisup', Str::stripSpecialCharacters($string, true));
        $this->assertEquals('HelloWorldWhatisup', Str::stripSpecialCharacters($string, true, false));
        $this->assertEquals('HelloWorldWhat_is-up', Str::stripSpecialCharacters($string, false, false));
    }

    public function testMatchesLiteral()
    {
        $this->assertTrue(Str::matches('hello', 'hello'));
        $this->assertFalse(Str::matches('hello', 'goodbye'));
    }

    public function testMatchesFuzzy()
    {
        $this->assertTrue(Str::matches('hello', 'hellp', false, 75));
        $this->assertFalse(Str::matches('hello', 'goodbye', false, 75));
    }

    public function testMatchesAnyOfMultipleSources()
    {
        $this->assertTrue(Str::matches('hello', ['goodbye', 'hello', 'farewell']));
        $this->assertFalse(Str::matches('hello', ['goodbye', 'farewell']));
    }

    public function testMatchesStrictRequiresAll()
    {
        $this->assertTrue(Str::matches('hello', ['hello', 'hellp'], true, 75));
        $this->assertFalse(Str::matches('hello', ['hello', 'goodbye'], true, 75));
    }

    public function testMatchesEmptySources()
    {
        $this->assertFalse(Str::matches('hello', []));
        $this->assertFalse(Str::matches('hello', [], true));
    }

    public function testMatchesSubstring()
    {
        $this->assertTrue(Str::matches('John Doe', 'foo bar John Doe baz pow'));
        $this->assertFalse(Str::matches('John Doe', 'foo bar John Q. Doe, Esq pow', false, 75));
        $this->assertTrue(Str::matches('John Doe', 'foo bar John Q. Doe, Esq pow', false, 40));
    }

    public function testMatchesWordsVestingClause()
    {
        $vestingClause = 'John Q. Doe, III, Esq, married to Jane R. Doe, formerly divorced and then remarried';

        $this->assertTrue(Str::matchesWords('John Doe', $vestingClause));
        $this->assertFalse(Str::matchesWords('Robert Smith', $vestingClause));
    }

    public function testMatchesWordsPartialNameFails()
    {
        $vestingClause = 'John Q. Doe, III, Esq, married to Jane R. Doe, formerly divorced and then remarried';

        $this->assertFalse(Str::matchesWords('John Smith', $vestingClause));
    }

    public function testMatchesWordsPunctuationAndCase()
    {
        $this->assertTrue(Str::matchesWords('john doe', 'Foo Bar, JOHN Q. DOE III'));
    }

    public function testMatchesWordsTypoTolerance()
    {
        $vestingClause = 'John Q. Doe, III, Esq, married to Jane R. Doe, formerly divorced and then remarried';

        $this->assertTrue(Str::matchesWords('Jon Doe', $vestingClause, false, 75));
    }

    public function testMatchesWordsMultipleSources()
    {
        $vestingClause = 'John Q. Doe, III, Esq, married to Jane R. Doe, formerly divorced and then remarried';
        $sources       = ['foo bar baz', $vestingClause];

        $this->assertTrue(Str::matchesWords('John Doe', $sources));
        $this->assertFalse(Str::matchesWords('John Doe', $sources, true));
    }

    public function testMatchesWordsEmptySources()
    {
        $this->assertFalse(Str::matchesWords('John Doe', []));
    }

}
