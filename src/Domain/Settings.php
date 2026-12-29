<?php

namespace CbOrderCare\Domain;

/** The plugin's settings, cleaned: whatever was saved, the values here are valid. */
final class Settings
{
    public const MODE_OFF = 'off';
    public const MODE_TEST = 'test';
    public const MODE_LIVE = 'live';

    private const RANGES = ['ship' => [1, 2], 'NL' => [2, 4], 'BE' => [3, 5], 'other' => [4, 8]];

    /** key => [rule, notice days, closed, pt, nl, en] */
    private const HOLIDAYS = [
        'christmas' => ['12-25', 7, true, 'Natal', 'Kerst', 'Christmas'],
        'boxing-day' => ['12-26', 0, true, '2º dia de Natal', 'Tweede Kerstdag', 'Boxing Day'],
        'new-year' => ['01-01', 5, true, 'Ano Novo', 'Nieuwjaar', "New Year's Day"],
        'valentines' => ['02-14', 5, false, "Valentine's Day", 'Valentijnsdag', "Valentine's Day"],
        'easter' => ['easter+0', 7, false, 'Páscoa', 'Pasen', 'Easter'],
        'kings-day' => ['kings-day', 5, false, 'Dia do Rei', 'Koningsdag', "King's Day"],
        'mothers-day' => ['nth:2:7:5', 5, false, 'Dia das Mães', 'Moederdag', "Mother's Day"],
        'dia-dos-namorados' => ['06-12', 5, false, 'Dia dos Namorados', 'Dia dos Namorados', 'Dia dos Namorados'],
        'fathers-day-nl' => ['nth:3:7:6', 5, false, 'Dia dos Pais (Holanda)', 'Vaderdag', "Father's Day"],
        'fathers-day-br' => ['nth:2:7:8', 5, false, 'Dia dos Pais', 'Braziliaanse Vaderdag', "Brazilian Father's Day"],
        'dia-das-criancas' => ['10-12', 5, false, 'Dia das Crianças', 'Dia das Crianças', 'Dia das Crianças'],
        'sinterklaas' => ['12-05', 7, false, 'Sinterklaas', 'Sinterklaas', 'Sinterklaas'],
    ];

    /**
     * @param string[] $testEmails lower case
     * @param array<string, array{int, int}> $ranges
     * @param string[] $closedDays Y-m-d
     * @param list<array{key: string, rule: string, names: array<string, string>, notice_days: int, closed: bool, enabled: bool}> $holidays
     */
    private function __construct(
        public readonly string $mode,
        public readonly array $testEmails,
        public readonly array $ranges,
        public readonly array $closedDays,
        public readonly array $holidays,
        /** The number customers write to: digits with the country code, or empty. */
        public readonly string $whatsApp,
    ) {
    }

    public static function fromArray(array $value): self
    {
        $mode = $value['mode'] ?? self::MODE_OFF;

        return new self(
            in_array($mode, [self::MODE_OFF, self::MODE_TEST, self::MODE_LIVE], true) ? $mode : self::MODE_OFF,
            self::emails($value['test_emails'] ?? []),
            self::ranges($value['ranges'] ?? []),
            self::closedList($value['closed_days'] ?? []),
            self::holidayRows($value['holidays'] ?? null),
            self::phone($value['whatsapp'] ?? ''),
        );
    }

    public function toArray(): array
    {
        return [
            'mode' => $this->mode,
            'test_emails' => $this->testEmails,
            'ranges' => $this->ranges,
            'closed_days' => $this->closedDays,
            'holidays' => $this->holidays,
            'whatsapp' => $this->whatsApp,
        ];
    }

    public static function isBuiltIn(string $key): bool
    {
        return isset(self::HOLIDAYS[$key]);
    }

    /** Whether the order email of this customer gets the new texts. */
    public function isActiveFor(string $email): bool
    {
        return $this->mode === self::MODE_LIVE
            || ($this->mode === self::MODE_TEST && in_array(strtolower(trim($email)), $this->testEmails, true));
    }

    public function times(): DeliveryTimes
    {
        return new DeliveryTimes($this->ranges['ship'], ['NL' => $this->ranges['NL'], 'BE' => $this->ranges['BE']], $this->ranges['other']);
    }

    public function calendar(): ShopCalendar
    {
        $holidays = [];
        foreach ($this->holidays as $row) {
            if ($row['enabled']) {
                $holidays[] = new Holiday($row['key'], $row['names'], $row['rule'], $row['notice_days'], $row['closed']);
            }
        }
        return new ShopCalendar($holidays, $this->closedDays);
    }

    /** "2027-01-05", "05/01/2027" and, for a yearly date, "05/01" become a Holiday rule; null when it is no date. */
    public static function dateRule(string $text): ?string
    {
        $text = trim($text);
        if (preg_match('~^(\d{1,2})/(\d{1,2})(?:/(\d{4}))?$~', $text, $m)) {
            $text = (isset($m[3]) ? $m[3] . '-' : '') . sprintf('%02d-%02d', $m[2], $m[1]);
        }
        return preg_match('/^(?:\d{4}-)?\d{2}-\d{2}$/', $text) && Holiday::isRule($text) ? $text : null;
    }

    private static function phone(mixed $value): string
    {
        $digits = preg_replace('/^00/', '', (string) preg_replace('/\D/', '', is_scalar($value) ? (string) $value : ''));
        return preg_match('/^[1-9]\d{8,14}$/', $digits) ? $digits : '';
    }

    /** @return string[] */
    private static function words(mixed $value): array
    {
        $parts = is_array($value) ? array_filter($value, 'is_string') : (preg_split('/[\s,;]+/', (string) $value) ?: []);
        return array_values(array_unique(array_filter(array_map('trim', $parts), static fn($p) => $p !== '')));
    }

    /** @return string[] */
    private static function emails(mixed $value): array
    {
        return array_values(array_filter(
            array_map('strtolower', self::words($value)),
            static fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL) !== false
        ));
    }

    /** @return string[] */
    private static function closedList(mixed $value): array
    {
        $days = array_filter(
            array_map([self::class, 'dateRule'], self::words($value)),
            static fn($d) => $d !== null && strlen($d) === 10
        );
        $days = array_values(array_unique($days));
        sort($days);
        return $days;
    }

    /** @return array<string, array{int, int}> */
    private static function ranges(mixed $value): array
    {
        $ranges = [];
        foreach (self::RANGES as $key => $default) {
            $range = is_array($value) ? ($value[$key] ?? null) : null;
            if (!is_array($range) || !is_numeric($range[0] ?? null) || !is_numeric($range[1] ?? null)) {
                $ranges[$key] = $default;
                continue;
            }
            $range = array_map(static fn($n) => max(1, min(30, (int) $n)), [$range[0], $range[1]]);
            sort($range);
            $ranges[$key] = $range;
        }
        return $ranges;
    }

    private static function holidayRows(mixed $value): array
    {
        $saved = is_array($value) ? array_filter($value, 'is_array') : [];
        $byKey = [];
        foreach ($saved as $row) {
            $byKey[(string) ($row['key'] ?? '')] = $row;
        }

        $rows = [];
        foreach (self::HOLIDAYS as $key => [$rule, $notice, $closed, $pt, $nl, $en]) {
            $default = ['names' => ['pt' => $pt, 'nl' => $nl, 'en' => $en], 'notice_days' => $notice, 'closed' => $closed, 'enabled' => true];
            $row = self::holidayRow($key, $rule, $byKey[$key] ?? $default);
            $row['names'] = array_merge($default['names'], array_filter($row['names'], static fn($n) => $n !== ''));
            $rows[] = $row;
        }
        foreach ($saved as $row) {
            $key = (string) ($row['key'] ?? '');
            $rule = self::dateRule((string) ($row['rule'] ?? ''));
            $clean = $rule === null || self::isBuiltIn($key) ? null : self::holidayRow($key, $rule, $row);
            if ($clean === null || $clean['names']['pt'] === '') {
                continue;
            }
            $clean['key'] = 'own-' . substr(md5($rule . $clean['names']['pt']), 0, 8);
            $rows[$clean['key']] = $clean; // the same holiday typed twice is one
        }
        return array_values($rows);
    }

    private static function holidayRow(string $key, string $rule, array $row): array
    {
        $names = is_array($row['names'] ?? null) ? $row['names'] : [];
        return [
            'key' => $key,
            'rule' => $rule,
            'names' => array_map(static fn($lang) => trim((string) ($names[$lang] ?? '')), ['pt' => 'pt', 'nl' => 'nl', 'en' => 'en']),
            'notice_days' => max(0, min(60, (int) ($row['notice_days'] ?? 0))),
            'closed' => !empty($row['closed']),
            'enabled' => !empty($row['enabled']),
        ];
    }
}
