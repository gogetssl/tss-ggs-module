<?php

namespace Tests\Unit\Certificates;

use PHPUnit\Framework\TestCase;
use TSSGGSModule\App\Libs\Settings\GeneralSettingsProvider;
use TSSGGSModule\App\Libs\Support\GeneralSettings;

/** Setting "Clients cancel certificates at once" */
class ClientCancellationTest extends TestCase
{
    public function testClientsCancelAtOnceUnlessSwitchedOff(): void
    {
        $this->assertTrue(GeneralSettings::DEFAULTS['clientCancelsAtOnce']);
        $this->assertContains('clientCancelsAtOnce', GeneralSettingsProvider::SWITCHES);
    }

    /** the hidden button is not enough: every client action that cancels at the vendor checks the setting first */
    public function testEveryClientCancelChecksTheSetting(): void
    {
        $found = 0;
        foreach(glob(__DIR__ . '/../../../modules/servers/TSSGGSModule/app/Client/Parts/*.php') as $file)
        {
            foreach(preg_split('/\n    (?:public|protected|private) (?:static )?function /', (string)file_get_contents($file)) as $method)
            {
                if(preg_match('/->cancelItem\(|->cancelOrder\(|CertificateService::cancel\(/', $method, $m, PREG_OFFSET_CAPTURE))
                {
                    $check = strpos($method, 'ClientCancellation::requireAtOnce()');
                    $this->assertNotFalse($check, basename($file) . ': ' . strtok($method, '('));
                    $this->assertLessThan($m[0][1], $check);
                    $found++;
                }
            }
        }
        $this->assertSame(3, $found);
    }

    /** a page without the variable would keep the button that cancels at once */
    public function testEveryPageWithACancelButtonKnowsTheSetting(): void
    {
        $modules = __DIR__ . '/../../../modules/servers/TSSGGSModule/';
        $methods = [];
        foreach(glob($modules . 'app/Client/Parts/*.php') as $file)
        {
            $methods = array_merge($methods, preg_split('/\n    (?:public|protected|private) (?:static )?function /', (string)file_get_contents($file)));
        }
        $pages = 0;
        foreach(glob($modules . 'templates/client/pages/*.tpl') as $template)
        {
            $source = (string)file_get_contents($template);
            if(!preg_match('/<button[^>]*(?:#myModalCancel|cancelSubscription|ais-cancel-subscription)/', $source))
            {
                continue;
            }
            $pages++;
            $name = basename($template, '.tpl');
            $this->assertStringContainsString('{if !$cancelButton.byRequest}', $source, $name);
            $builders = array_filter($methods, function($method) use ($name) {
                return (bool)preg_match("/'tpl'\s*=> '" . $name . "'/", $method);
            });
            $this->assertNotEmpty($builders, $name);
            foreach($builders as $method)
            {
                $this->assertStringContainsString("\$vars['cancelButton']", $method, $name . ' is built by ' . strtok($method, '('));
            }
        }
        $this->assertSame(4, $pages);
    }
}
