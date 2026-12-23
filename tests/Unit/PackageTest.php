<?php

namespace QrzLite\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The manifest, the language files, the changelog and the update server file agree.
 */
final class PackageTest extends TestCase
{
    private const LANGUAGES = ['en-GB', 'uk-UA'];

    private static function manifest(): \SimpleXMLElement
    {
        $xml = simplexml_load_file(SRC_PATH . '/qrzlitegallery.xml');
        self::assertNotFalse($xml);

        return $xml;
    }

    /**
     * @return array<string, string>
     */
    private static function strings(string $language, string $file): array
    {
        $strings = parse_ini_file(SRC_PATH . '/language/' . $language . '/' . $file, false, INI_SCANNER_RAW);
        self::assertIsArray($strings, $language . '/' . $file);

        return array_map('strval', $strings);
    }

    public function testManifest(): void
    {
        $xml = self::manifest();

        $this->assertSame('plugin', (string) $xml['type']);
        $this->assertSame('content', (string) $xml['group']);
        $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', (string) $xml->version);
        $this->assertSame('QrzLite\Plugin\Content\Gallery', (string) $xml->namespace);
        $this->assertSame('qrzlitegallery', (string) $xml->files->folder[0]['plugin']);

        foreach ($xml->files->folder as $folder) {
            $this->assertDirectoryExists(SRC_PATH . '/' . $folder);
        }
    }

    public function testEveryLanguageHasEveryString(): void
    {
        $xml  = (string) file_get_contents(SRC_PATH . '/qrzlitegallery.xml');
        $code = file_get_contents(SRC_PATH . '/src/Extension/Gallery.php') . file_get_contents(SRC_PATH . '/src/Gallery/Renderer.php');
        preg_match_all('/PLG_CONTENT_QRZLITEGALLERY_[A-Z_]+/', $xml . $code, $found);
        $english = self::strings('en-GB', 'plg_content_qrzlitegallery.ini');

        foreach (array_unique($found[0]) as $key) {
            $this->assertArrayHasKey($key, $english);
        }

        $this->assertSame([], array_diff(array_keys($english), $found[0], ['PLG_CONTENT_QRZLITEGALLERY']), 'Strings that nothing uses');

        foreach (self::LANGUAGES as $language) {
            foreach (['plg_content_qrzlitegallery.ini', 'plg_content_qrzlitegallery.sys.ini'] as $file) {
                $this->assertSame(array_keys(self::strings('en-GB', $file)), array_keys(self::strings($language, $file)), "$language/$file");
            }

            $this->assertSame(
                self::strings($language, 'plg_content_qrzlitegallery.sys.ini'),
                array_intersect_key(self::strings($language, 'plg_content_qrzlitegallery.ini'), self::strings($language, 'plg_content_qrzlitegallery.sys.ini')),
                "$language: the .sys.ini strings are the same in the .ini"
            );
        }
    }

    public function testTheAssetsHaveThisVersion(): void
    {
        $json = json_decode((string) file_get_contents(SRC_PATH . '/media/joomla.asset.json'), true, 16, JSON_THROW_ON_ERROR);
        $this->assertSame((string) self::manifest()->version, $json['version']);

        foreach ($json['assets'] as $asset) {
            $this->assertSame($json['version'], $asset['version'], 'Browsers keep the old file otherwise');
            $folder = $asset['type'] === 'style' ? 'css' : 'js';
            $this->assertFileExists(SRC_PATH . '/media/' . $folder . '/' . basename($asset['uri']));
        }
    }

    public function testTheChangelogHasThisVersion(): void
    {
        $changelog = (string) file_get_contents(\dirname(SRC_PATH) . '/CHANGELOG.md');

        $this->assertStringContainsString("\n## " . self::manifest()->version . ' - ', $changelog);
    }

    public function testTheUpdateServerFile(): void
    {
        $file = \dirname(SRC_PATH) . '/updates.xml';

        if (!is_file($file)) {
            $this->markTestSkipped('No updates.xml before the first release');
        }

        $xml = simplexml_load_file($file);
        $this->assertNotFalse($xml);
        $update = $xml->update;

        $this->assertSame('qrzlitegallery', (string) $update->element);
        $this->assertSame('plugin', (string) $update->type);
        $this->assertSame('content', (string) $update->folder);
        $this->assertSame(
            'https://raw.githubusercontent.com/YuriyWozniak/qrzlite-gallery/main/updates.xml',
            (string) self::manifest()->updateservers->server
        );
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', (string) $update->sha256);
        $this->assertStringEndsWith('/v' . $update->version . '/plg_content_qrzlitegallery-' . $update->version . '.zip', (string) $update->downloads->downloadurl);
        $this->assertTrue(version_compare((string) $update->version, (string) self::manifest()->version, '<='));
    }
}
