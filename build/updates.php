<?php

/**
 * Writes updates.xml, the Joomla update server file, for a published release.
 *
 *   php build/updates.php <release zip>
 *
 * Run it on the zip attached to the GitHub release (gh release download v<version>), then commit updates.xml:
 * Joomla sites read it from the main branch, so they see the new version only once its zip can be downloaded.
 */

$root     = \dirname(__DIR__);
$manifest = simplexml_load_file($root . '/src/qrzlitegallery.xml');
$zip      = $argv[1] ?? '';

if ($manifest === false || $zip === '' || !is_file($zip)) {
    fwrite(STDERR, "Usage: php build/updates.php <release zip>\n");
    exit(2);
}

$version = (string) $manifest->version;
$name    = 'plg_content_qrzlitegallery-' . $version . '.zip';

if (basename($zip) !== $name) {
    fwrite(STDERR, "The zip of version $version is $name, not " . basename($zip) . "\n");
    exit(1);
}

$repo   = 'https://github.com/YuriyWozniak/qrzlite-gallery';
$sha256 = hash_file('sha256', $zip);
$xml    = <<<XML
    <?xml version="1.0" encoding="UTF-8"?>
    <!-- Written by build/updates.php for each release. -->
    <updates>
        <update>
            <name>Content - QrzLite Gallery</name>
            <description>Photo galleries from folders, with a lightbox.</description>
            <element>qrzlitegallery</element>
            <type>plugin</type>
            <folder>content</folder>
            <client>site</client>
            <version>$version</version>
            <infourl title="QrzLite Gallery $version">$repo/releases/tag/v$version</infourl>
            <downloads>
                <downloadurl type="full" format="zip">$repo/releases/download/v$version/$name</downloadurl>
            </downloads>
            <sha256>$sha256</sha256>
            <tags>
                <tag>stable</tag>
            </tags>
            <maintainer>Yuriy Wozniak</maintainer>
            <maintainerurl>$repo</maintainerurl>
            <targetplatform name="joomla" version="(5|6)\..*"/>
            <php_minimum>8.1</php_minimum>
        </update>
    </updates>

    XML;

file_put_contents($root . '/updates.xml', $xml);
echo "updates.xml: version $version, sha256 $sha256\n";
