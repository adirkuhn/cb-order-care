<?php

namespace CbOrderCare\WordPress;

use CbOrderCare\Domain\Holiday;
use CbOrderCare\Domain\Settings;
use DateTimeImmutable;

/** WooCommerce → Calendário e pedidos. */
final class SettingsPage
{
    public const SLUG = 'cb-order-care';
    private const NONCE = 'cb_order_care_settings';
    private const NEW_ROWS = 3;

    public function __construct(private readonly Settings $settings, private readonly EmailApprovals $approvals)
    {
    }

    public function register(): void
    {
        add_action('admin_menu', function (): void {
            $title = __('Calendário e pedidos', 'cb-order-care');
            $hook = add_submenu_page('woocommerce', $title, $title, 'manage_woocommerce', self::SLUG, [$this, 'render']);
            add_action('load-' . $hook, [$this, 'handleSave']);
        }, 60);
    }

    public function handleSave(): void
    {
        if (!isset($_POST['cboc_save']) || !current_user_can('manage_woocommerce')) {
            return;
        }
        check_admin_referer(self::NONCE);

        $input = map_deep(wp_unslash((array) ($_POST['cboc'] ?? [])), 'sanitize_textarea_field');
        SettingsStore::save(Settings::fromArray($input));
        $api = array_map(static fn($v) => is_string($v) ? $v : '', wp_unslash((array) ($_POST['cboc_api'] ?? [])));
        ContactApiStore::save($api['address'] ?? '', $api['key'] ?? '', !empty($api['forget'])); // ContactApi checks both

        wp_safe_redirect(add_query_arg(['page' => self::SLUG, 'saved' => 1], admin_url('admin.php')));
        exit;
    }

    public function render(): void
    {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }
        echo '<div class="wrap"><h1>' . esc_html__('Calendário e pedidos', 'cb-order-care') . '</h1><hr class="wp-header-end">';
        if (isset($_GET['saved'])) {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Configurações salvas.', 'cb-order-care') . '</p></div>';
        }
        $this->approvals->render();
        echo '<form method="post">';
        wp_nonce_field(self::NONCE);
        $this->emailSection();
        $this->whatsAppSection();
        $this->calendarSection();
        submit_button(__('Salvar', 'cb-order-care'), 'primary', 'cboc_save');
        echo '</form></div>';
    }

    private function emailSection(): void
    {
        $s = $this->settings;
        echo '<h2>' . esc_html__('E-mail de pedido recebido', 'cb-order-care') . '</h2><table class="form-table" role="presentation">';

        echo '<tr><th scope="row">' . esc_html__('Textos novos', 'cb-order-care') . '</th><td><fieldset>';
        $modes = [
            Settings::MODE_OFF => __('Desligado', 'cb-order-care'),
            Settings::MODE_TEST => __('Teste: só para os e-mails abaixo', 'cb-order-care'),
            Settings::MODE_LIVE => __('Ativo para todos os clientes', 'cb-order-care'),
        ];
        foreach ($modes as $value => $label) {
            printf('<label><input type="radio" name="cboc[mode]" value="%s"%s> %s</label><br>', esc_attr($value), checked($s->mode, $value, false), esc_html($label));
        }
        printf(
            '<p><label for="cboc-test">%s</label><br><input class="regular-text" id="cboc-test" name="cboc[test_emails]" value="%s"></p></fieldset></td></tr>',
            esc_html__('E-mails de teste, separados por vírgula', 'cb-order-care'),
            esc_attr(implode(', ', $s->testEmails))
        );

        printf(
            '<tr><th scope="row"><label for="cboc-whatsapp">%s</label></th><td><input class="regular-text" type="tel" id="cboc-whatsapp" name="cboc[whatsapp]" value="%s" placeholder="+31 6 12345678"><p class="description">%s</p></td></tr>',
            esc_html__('WhatsApp da loja', 'cb-order-care'),
            esc_attr($s->whatsApp === '' ? '' : '+' . $s->whatsApp),
            esc_html__('Com o código do país. Aparece na página "Meu pedido" quando o endereço não pode mais ser trocado. Vazio: só o e-mail aparece.', 'cb-order-care')
        );

        $ranges = [
            'ship' => __('Envio', 'cb-order-care'),
            'NL' => __('Entrega na Holanda', 'cb-order-care'),
            'BE' => __('Entrega na Bélgica', 'cb-order-care'),
            'other' => __('Entrega em outros países', 'cb-order-care'),
        ];
        foreach ($ranges as $key => $label) {
            [$min, $max] = $s->ranges[$key];
            printf(
                '<tr><th scope="row">%1$s</th><td><input type="number" min="1" max="30" class="small-text" name="cboc[ranges][%2$s][0]" value="%3$d" aria-label="%5$s"> – <input type="number" min="1" max="30" class="small-text" name="cboc[ranges][%2$s][1]" value="%4$d" aria-label="%6$s"> %7$s</td></tr>',
                esc_html($label),
                esc_attr($key),
                (int) $min,
                (int) $max,
                esc_attr($label . ', ' . __('mínimo', 'cb-order-care')),
                esc_attr($label . ', ' . __('máximo', 'cb-order-care')),
                esc_html__('dias úteis depois do pedido', 'cb-order-care')
            );
        }

        echo '</table>';
        $this->preview();
    }

    private function whatsAppSection(): void
    {
        $api = ContactApiStore::load();
        echo '<h2>' . esc_html__('Rastreio pelo WhatsApp', 'cb-order-care') . '</h2><p>' . esc_html__('Com o endereço e a chave preenchidos, o e-mail do pedido e a página "Meu pedido" mostram um botão para receber o rastreio pelo WhatsApp. Sem eles, o botão não aparece.', 'cb-order-care') . '</p>';
        printf(
            '<table class="form-table" role="presentation"><tr><th scope="row"><label for="cboc-api">%s</label></th><td><input class="regular-text" type="url" id="cboc-api" name="cboc_api[address]" value="%s" placeholder="https://api.example.com"></td></tr>',
            esc_html__('Endereço da API do CommerceOS', 'cb-order-care'),
            esc_attr($api->address)
        );
        printf(
            '<tr><th scope="row"><label for="cboc-key">%s</label></th><td><input class="regular-text" type="password" id="cboc-key" name="cboc_api[key]" value="" autocomplete="new-password"><p class="description">%s</p>',
            esc_html__('Chave de API (tipo Server)', 'cb-order-care'),
            $api->key === ''
                ? esc_html__('Nenhuma chave salva. Crie uma no CommerceOS, em Configurações.', 'cb-order-care')
                : esc_html__('Há uma chave salva. Deixe vazio para manter. Ao trocar o endereço, digite a chave de novo.', 'cb-order-care')
        );
        if ($api->key !== '') {
            echo '<label><input type="checkbox" name="cboc_api[forget]" value="1"> ' . esc_html__('Apagar a chave salva', 'cb-order-care') . '</label>';
        }
        echo '</td></tr></table>';
    }

    private function preview(): void
    {
        echo '<h3 id="cboc-preview">' . esc_html__('Visualização do e-mail', 'cb-order-care') . '</h3>';
        echo '<p>' . esc_html__('Exemplo de um pedido feito agora na Holanda, com as configurações salvas. Salve para ver suas mudanças.', 'cb-order-care') . '</p><p>';
        foreach (EmailPreview::LOCALES as $lang => [, $label]) {
            printf('<a class="button" lang="%s" target="cboc-preview-frame" href="%s">%s</a> ', esc_attr($lang), esc_url(EmailPreview::url($lang)), esc_html($label));
        }
        printf(
            '</p><iframe name="cboc-preview-frame" title="%s" src="%s" sandbox="" loading="lazy" style="width:100%%;max-width:760px;height:900px;border:1px solid #c3c4c7;background:#fff"></iframe>',
            esc_attr__('Visualização do e-mail', 'cb-order-care'),
            esc_url(EmailPreview::url('pt'))
        );
    }

    private function calendarSection(): void
    {
        $s = $this->settings;
        echo '<h2>' . esc_html__('Calendário da loja', 'cb-order-care') . '</h2>';
        echo '<p>' . esc_html__('Dias fechados não contam no prazo de envio e entrega, e não são oferecidos para a entrega de congelados. Um feriado só fecha a loja quando "Fechado" está marcado.', 'cb-order-care') . '</p>';
        printf(
            '<p><label for="cboc-closed"><strong>%s</strong></label><br><textarea id="cboc-closed" name="cboc[closed_days]" rows="5" cols="30" placeholder="05/01/2027">%s</textarea><br><span class="description">%s</span></p>',
            esc_html__('Outros dias fechados', 'cb-order-care'),
            esc_textarea(implode("\n", array_map(self::display(...), $s->closedDays))),
            esc_html__('Um por linha: dia/mês/ano.', 'cb-order-care')
        );

        echo '<h3>' . esc_html__('Feriados', 'cb-order-care') . '</h3><p>' . esc_html__('Aviso: quantos dias antes do feriado uma entrega já recebe o aviso no e-mail. 0 = sem aviso. Para criar um feriado, use dia/mês (todo ano) ou dia/mês/ano (uma vez). Para apagar um feriado seu, deixe o nome vazio.', 'cb-order-care') . '</p>';
        echo '<table class="widefat striped" style="max-width:1100px"><thead><tr>';
        foreach ([__('Ativo', 'cb-order-care'), __('Data', 'cb-order-care'), 'Português', 'Nederlands', 'English', __('Aviso (dias)', 'cb-order-care'), __('Fechado', 'cb-order-care')] as $head) {
            echo '<th scope="col">' . esc_html($head) . '</th>';
        }
        echo '</tr></thead><tbody>';
        $empty = ['key' => '', 'rule' => '', 'names' => ['pt' => '', 'nl' => '', 'en' => ''], 'notice_days' => 5, 'closed' => false, 'enabled' => true];
        foreach (array_merge($s->holidays, array_fill(0, self::NEW_ROWS, $empty)) as $i => $row) {
            $this->holidayRow($i, $row);
        }
        echo '</tbody></table>';
    }

    private function holidayRow(int $i, array $row): void
    {
        $name = "cboc[holidays][$i]";
        $title = $row['names']['pt'] !== '' ? $row['names']['pt'] : __('Novo feriado', 'cb-order-care');
        $checkbox = static fn(string $field, string $label): string => sprintf(
            '<td><input type="checkbox" name="%s[%s]" value="1"%s aria-label="%s"></td>',
            esc_attr($name),
            esc_attr($field),
            checked($row[$field], true, false),
            esc_attr("$title: $label")
        );

        echo '<tr>' . $checkbox('enabled', __('Ativo', 'cb-order-care')) . '<td>';
        printf('<input type="hidden" name="%s[key]" value="%s">', esc_attr($name), esc_attr($row['key']));
        if (Settings::isBuiltIn($row['key'])) {
            $holiday = new Holiday($row['key'], $row['names'], $row['rule'], 0, false);
            echo esc_html($holiday->nextAfter(new DateTimeImmutable('now', wp_timezone()))?->format('d/m/Y') ?? '');
        } else {
            printf('<input name="%s[rule]" value="%s" size="10" placeholder="10/03" aria-label="%s">', esc_attr($name), esc_attr(self::display($row['rule'])), esc_attr("$title: " . __('Data', 'cb-order-care')));
        }
        echo '</td>';
        foreach (['pt', 'nl', 'en'] as $lang) {
            printf('<td><input name="%s[names][%s]" value="%s" aria-label="%s"></td>', esc_attr($name), esc_attr($lang), esc_attr($row['names'][$lang]), esc_attr("$title: $lang"));
        }
        printf('<td><input type="number" min="0" max="60" class="small-text" name="%s[notice_days]" value="%d" aria-label="%s"></td>', esc_attr($name), (int) $row['notice_days'], esc_attr("$title: " . __('Aviso (dias)', 'cb-order-care')));
        echo $checkbox('closed', __('Fechado', 'cb-order-care')) . '</tr>';
    }

    /** "2027-01-05" => "05/01/2027", "03-10" => "10/03". */
    private static function display(string $rule): string
    {
        return implode('/', array_reverse(explode('-', $rule)));
    }
}
