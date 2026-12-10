<?php

namespace TSSGGSModule\App\Pages\Admin;

use TSSGGSModule\App\Kernel\Page;
use TSSGGSModule\App\Libs\Certificates\InstantUpdates;
use TSSGGSModule\App\Libs\Settings\ApiScreen;
use TSSGGSModule\App\Libs\Settings\ApiSettingsProvider;
use TSSGGSModule\App\Libs\Settings\CronScreen;
use TSSGGSModule\App\Libs\Settings\CronSettingsProvider;
use TSSGGSModule\App\Libs\Settings\EmailScreen;
use TSSGGSModule\App\Libs\Settings\FinanceScreen;
use TSSGGSModule\App\Libs\Settings\FinanceSettingsProvider;
use TSSGGSModule\App\Libs\Settings\GeneralSettingsProvider;
use TSSGGSModule\App\Libs\Settings\ProductsSettingsProvider;
use TSSGGSModule\App\Libs\Settings\Result;
use TSSGGSModule\App\Libs\Settings\SslScreen;
use TSSGGSModule\App\Libs\Settings\SslSettingsProvider;
use TSSGGSModule\App\Libs\Support\Edition;
use TSSGGSModule\App\Libs\Support\GeneralSettings;

/**
 * Admin page "Settings": a menu of screens on the left, the chosen screen (settings-page=...) on the right - one
 * form with sections and a sticky Save bar. A screen's values and choices come from its provider (App\Libs\Settings),
 * which also saves them; its fields are in its own template (resources/templates/admin/settings/<template>.tpl).
 * A screen without a provider (Email notifications) only shows what its "extra" class gives.
 */
class Settings extends Page
{
    const LANG       = 'admin.settings.index';
    const BODY_CLASS = 'tssggs-settings';

    /** the menu: screen => icon, in this order; the first is the default */
    const MENU = [
        'apiSettings'       => 'api',
        'generalSettings'   => 'web',
        'sslSettings'       => 'shield-check-outline',
        'automatedSettings' => 'sync',
        'productsSettings'  => 'package-variant-closed',
        'financeSettings'   => 'cash-multiple',
        'emailSettings'     => 'bell-outline',
        'cronSettings'      => 'file-clock-outline',
        'logsSettings'      => 'text-box-outline',
    ];

    /**
     * the screens on the kernel: provider (values, choices, save), template, and the groups of its texts -
     * "form" for the fields and sections, "widget" for the title and subtitle of the screen; "extra": a class whose
     * data($lang) gives what the screen shows besides its fields ($extra in the template); "switch": what a Yes / No
     * posts when the store of the screen keeps another pair than on / off. A screen without a provider has no form
     * of its own and no Save bar: its template shows what "extra" gives.
     */
    const SCREENS = [
        // "test": the Save bar also has Test Connection (postTest); "always": Save is enabled without a change,
        // because saving tests the connection and the credentials may be prefilled, not stored yet
        'apiSettings'      => ['provider' => ApiSettingsProvider::class, 'template' => 'api', 'form' => 'api_settings_form', 'widget' => 'api_settings_widget', 'extra' => ApiScreen::class, 'test' => true, 'always' => true],
        'generalSettings'  => ['provider' => GeneralSettingsProvider::class, 'template' => 'general', 'form' => 'general_settings_form', 'widget' => 'general_settings_widget'],
        'sslSettings'      => ['provider' => SslSettingsProvider::class, 'template' => 'ssl', 'form' => 'ssl_settings_form', 'widget' => 'ssl_settings_widget', 'extra' => SslScreen::class, 'switch' => ['1', '0']],
        'automatedSettings' => ['provider' => SslSettingsProvider::class, 'template' => 'automated', 'form' => 'ssl_settings_form', 'widget' => 'automated_settings_widget', 'extra' => SslScreen::class, 'switch' => ['1', '0']],
        'productsSettings' => ['provider' => ProductsSettingsProvider::class, 'template' => 'products', 'form' => 'products_settings_form', 'widget' => 'products_settings_widget'],
        'financeSettings'  => ['provider' => FinanceSettingsProvider::class, 'template' => 'finance', 'form' => 'finance_settings_form', 'widget' => 'finance_settings_widget', 'extra' => FinanceScreen::class],
        'emailSettings'    => ['template' => 'email', 'widget' => 'email_settings_widget', 'extra' => EmailScreen::class],
        'cronSettings'     => ['provider' => CronSettingsProvider::class, 'template' => 'cron', 'form' => 'cron_configuration_form', 'widget' => 'cron_settings_widget', 'extra' => CronScreen::class, 'css' => 'tssggs-cronpanel'],
        'logsSettings'     => ['provider' => GeneralSettingsProvider::class, 'template' => 'logs', 'form' => 'logs_settings_form', 'widget' => 'logs_settings_widget'],
    ];

    public function index()
    {
        $screen = $this->screen();

        return $this->view('admin/settings/index', $this->screenData($screen, null) + ['menu' => $this->menu($screen)]);
    }

    /** POST the screen's fields: saves them and shows the screen again with the result */
    public function postSave()
    {
        $screen = $this->screen();
        $class  = self::SCREENS[$screen]['provider'] ?? null;
        if($class === null)
        {
            return $this->redirect('index', ['settings-page' => $screen]);
        }
        $provider = new $class($this->request->posted(), $this->lang);
        try
        {
            $result = $provider->update();
            $okKey  = 'forms.' . self::SCREENS[$screen]['form'] . '.update_success';
            $result = $result instanceof Result ? $result : (new Result())->setSuccess($this->lang->has(static::LANG . '.' . $okKey) ? $this->t($okKey) : $this->lang->get('admin.kernel.saved'));
        }
        catch(\Throwable $e)
        {
            $result = (new Result())->setError(htmlspecialchars($e->getMessage()));
        }

        if(!$this->request->isHtmx())
        {
            $this->flash($result->message(), $result->isError() ? 'bad' : 'ok');

            return $this->redirect('index', ['settings-page' => $screen]);
        }

        return $this->fragment('admin/settings/screen', $this->screenData($screen, $result));
    }

    /**
     * POST the screen's fields to Test Connection (Settings > API): tests what the form holds and gives only the
     * result, so the form stays as typed. Nothing is saved.
     */
    public function postTest()
    {
        $screen = $this->screen();
        if(empty(self::SCREENS[$screen]['test']))
        {
            return $this->redirect('index', ['settings-page' => $screen]);
        }
        $class = self::SCREENS[$screen]['provider'];
        try
        {
            $result = (new $class($this->request->posted(), $this->lang))->test();
        }
        catch(\Throwable $e)
        {
            $result = (new Result())->setError(htmlspecialchars($e->getMessage()));
        }
        if(!$this->request->isHtmx())
        {
            $this->flash($result->message(), $result->isError() ? 'bad' : 'ok');

            return $this->redirect('index', ['settings-page' => $screen]);
        }

        return $this->fragment('admin/settings/test_result', ['flash' => ['text' => $result->message(), 'tone' => $result->isError() ? 'bad' : 'ok']]);
    }

    /** POST turn=on|off (Settings > CRON): instant updates from GoGetSSL (App\Libs\Certificates\InstantUpdates) */
    public function postInstant()
    {
        $screen = 'cronSettings';
        try
        {
            if($this->request->oneOf('turn', ['on', 'off'], 'off') === 'on')
            {
                InstantUpdates::turnOn();
                $result = (new Result())->setSuccess($this->t('forms.cron_configuration_form.instantTurnedOn'));
            }
            else
            {
                InstantUpdates::turnOff();
                $result = (new Result())->setSuccess($this->t('forms.cron_configuration_form.instantTurnedOff'));
            }
        }
        catch(\Throwable $e)
        {
            $result = (new Result())->setError(htmlspecialchars($e->getMessage()));
        }

        if(!$this->request->isHtmx())
        {
            $this->flash($result->message(), $result->isError() ? 'bad' : 'ok');

            return $this->redirect('index', ['settings-page' => $screen]);
        }

        return $this->fragment('admin/settings/screen', $this->screenData($screen, $result));
    }

    protected function screen(): string
    {
        return $this->request->oneOf('settings-page', array_keys(self::SCREENS), (string)array_key_first(self::SCREENS));
    }

    /** @return array[] the menu on the left */
    protected function menu(string $current): array
    {
        $menu = [];
        foreach(self::MENU as $name => $icon)
        {
            $menu[] = ['title' => $this->t('widgets.sidebar.' . $name), 'icon' => $icon, 'active' => $name === $current,
                       'url'   => self::pageUrl('settings', 'index', ['settings-page' => $name])];
        }

        return $menu;
    }

    /** Everything the screen's templates need; $result: what a save just said (null when the screen is only shown) */
    protected function screenData(string $screen, ?Result $result): array
    {
        $config   = self::SCREENS[$screen];
        $class    = $config['provider'] ?? null;
        $provider = $class ? new $class([], $this->lang) : null;
        if($provider)
        {
            $provider->read();
        }
        $flash    = $result ? ['text' => $result->message(), 'tone' => $result->isError() ? 'bad' : 'ok'] : $this->takeFlash();

        return [
            'screen'   => $screen,
            'template' => $config['template'],
            // groups of the texts: {t key="{$f}.clientSummary"}
            'f'        => 'forms.' . ($config['form'] ?? ''),
            'w'        => 'widgets.' . $config['widget'],
            'icon'     => self::MENU[$screen],
            'data'     => $provider ? $provider->values() : [],
            // a screen without a provider: no form, no Save bar
            'plain'    => $provider === null,
            // after a failed save the screen shows what was typed
            'typed'    => $result && $result->isError() ? $this->request->posted() : [],
            'options'  => $provider ? $provider->options() : [],
            'extra'    => isset($config['extra']) ? $config['extra']::data($this->lang) : [],
            'css'      => $config['css'] ?? '',
            'switchOn'  => $config['switch'][0] ?? 'on',
            'switchOff' => $config['switch'][1] ?? 'off',
            'flash'    => $flash,
            'saved'    => $result !== null && !$result->isError(),
            'saveUrl'  => self::pageUrl('settings', 'save', ['settings-page' => $screen]),
            'testUrl'  => empty($config['test']) ? '' : self::pageUrl('settings', 'test', ['settings-page' => $screen]),
            'always'   => !empty($config['always']),
            'vendors'  => Edition::vendors(),
            'wiki'     => Edition::wiki(),
            'hasOpenCorporatesToken' => (string)GeneralSettings::get('openCorporatesToken') !== '',
        ];
    }
}
