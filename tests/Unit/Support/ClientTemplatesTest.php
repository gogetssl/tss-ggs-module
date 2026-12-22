<?php

namespace Tests\Unit\Support;

use PHPUnit\Framework\TestCase;

/**
 * Client area templates of the server module: every printed variable is escaped, or says with "nofilter" that it is
 * ready HTML / JSON (review 2.14.0, item 20). Server\View does not escape by itself: {$text->t()} is HTML-safe already.
 */
class ClientTemplatesTest extends TestCase
{
    /** numbers, the hexadecimal token and the fixed path of the module's assets */
    const SAFE = ['serviceid', 'serviceId', 'csrfToken', 'assetsURL'];

    /** ready HTML: written by the administrator, or built by the module from escaped values and its own texts */
    const READY = [
        'content', 'success', 'flashSuccess', 'processing_guide', 'issued_message', 'caa_warning', 'agreement.text',
        'endsAtPeriodEndNote', 'csFixedLabel', 'label', 'row.label', 'lang_san', 'lang_san_wildcard', 'product_title',
        'emails', 'approvers[$domain]', 'LANG.clientareabacklink', 'countries', 'available_method_validation',
    ];

    /** @return array[] [file:line, expression, printed inside a script] */
    protected static function printed(): array
    {
        $root    = realpath(__DIR__ . '/../../../modules/servers/TSSGGSModule/templates/client');
        $printed = [];
        foreach(new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)) as $file)
        {
            if($file->getExtension() !== 'tpl')
            {
                continue;
            }
            $blank = function($match) {
                return preg_replace('/[^\n]/', ' ', $match[0]);
            };
            $source  = preg_replace_callback('/\{\*.*?\*\}/s', $blank, (string)file_get_contents($file->getPathname()));
            $scripts = [];
            preg_match_all('/<script\b.*?<\/script>/s', $source, $found, PREG_OFFSET_CAPTURE);
            foreach($found[0] as $script)
            {
                $scripts[] = [$script[1], $script[1] + strlen($script[0])];
            }
            $source = preg_replace_callback('/\{literal\}.*?\{\/literal\}/s', $blank, $source);
            preg_match_all('/\{(\$(?:[^{}\'"]|\'(?:\\\\.|[^\'\\\\])*\'|"(?:\\\\.|[^"\\\\])*")*)\}/', $source, $found, PREG_OFFSET_CAPTURE);
            foreach($found[1] as [$expression, $at])
            {
                if(preg_match('/^\$[\w.\[\]$>-]+\s*=[^=>]/', $expression))
                {
                    continue; // {$x = ...} prints nothing
                }
                $inScript = (bool)array_filter($scripts, function($script) use ($at) {
                    return $script[0] < $at && $at < $script[1];
                });
                $printed[] = [substr($file->getPathname(), strlen($root) + 1) . ':' . (substr_count($source, "\n", 0, $at) + 1), $expression, $inScript];
            }
        }

        return $printed;
    }

    public function testEveryPrintedVariableIsEscaped(): void
    {
        $printed = self::printed();
        $this->assertGreaterThan(1500, count($printed));
        $open = [];
        foreach($printed as [$where, $expression, $inScript])
        {
            preg_match('/^\$([\w.\[\]$]+)/', $expression, $name);
            $name = $name[1] ?? '';
            if(strpos($expression, '$text->t(') === 0 || in_array($name, self::SAFE, true) || strpos($expression, '|intval') !== false
                || strpos($expression, "|escape:'javascript'") !== false || strpos($expression, '|json_encode') !== false)
            {
                continue;
            }
            if(preg_match('/\snofilter$/', $expression) ? !in_array($name, self::READY, true) : ($inScript || strpos($expression, '|escape') === false))
            {
                $open[] = $where . ' {' . $expression . '}';
            }
        }
        $this->assertSame([], $open);
    }

    /** $text->t() gives HTML: encoded again (or shown as plain text by a script) the client sees "&uuml;" */
    public function testTextsAreEncodedOnce(): void
    {
        $root = realpath(__DIR__ . '/../../../modules/servers/TSSGGSModule/templates/client');
        $open = [];
        foreach(array_merge(glob($root . '/*.tpl'), glob($root . '/*/*.tpl'), glob($root . '/../../../../addons/TSSGGSModule/templates/clientarea/*.tpl')) as $file)
        {
            foreach(file($file) as $i => $line)
            {
                if(preg_match('/\$text->t\([^)]*\)\|escape(?!:\'javascript\')/', $line)
                    || preg_match('/(?:\.text|confirm|alert)\((?!\$\.alertText)[^;]*?\{\$text->t\(/', $line)
                    || preg_match('/\{\$(?:\w*[eE]rrors?|\w+Notice|\w+StatusText|statusLabel)\|escape\}/', $line) && strpos($file, 'addons') === false
                    || preg_match('/\{\$t\.[^}]*\|escape\}/', $line))
                {
                    $open[] = basename($file) . ':' . ($i + 1);
                }
            }
        }
        $this->assertSame([], $open);
    }
}
