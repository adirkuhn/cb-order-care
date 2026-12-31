<?php

namespace CbOrderCare\Domain;

use DateTimeImmutable;

/** What the order received email adds, in the customer's language. */
final class OrderMessage
{
    private const TEXTS = [
        'pt' => [
            'thanks' => 'Muito obrigado pelo seu pedido! Ficamos felizes em levar um pouco do Brasil até você.',
            'ship' => 'Seu pacote será enviado em %s dias úteis, a menos que nossa equipe entre em contato com você sobre algum problema.',
            'label' => 'Entrega prevista',
            'deliver' => 'Entrega prevista: entre %1$s e %2$s.',
            'holiday' => 'Quer receber antes do feriado (%s)? As transportadoras ficam muito ocupadas nesta época, por isso não podemos garantir que o pacote chegue a tempo.',
        ],
        'nl' => [
            'thanks' => 'Hartelijk dank voor je bestelling! We brengen graag een stukje Brazilië bij je thuis.',
            'ship' => 'Je pakket wordt binnen %s werkdagen verzonden, tenzij ons team contact met je opneemt over een probleem.',
            'label' => 'Verwachte levering',
            'deliver' => 'Verwachte levering: tussen %1$s en %2$s.',
            'holiday' => 'Wil je je pakket vóór %s ontvangen? Vervoerders hebben het in deze periode erg druk, dus we kunnen niet garanderen dat het op tijd aankomt.',
        ],
        'en' => [
            'thanks' => 'Thank you so much for your order! We are happy to bring a bit of Brazil to your home.',
            'ship' => 'Your package will be shipped within %s business days, unless our team contacts you about a problem.',
            'label' => 'Expected delivery',
            'deliver' => 'Expected delivery: between %1$s and %2$s.',
            'holiday' => 'Hoping to receive it before %s? Carriers are very busy at this time of year, so we cannot guarantee that it will arrive in time.',
        ],
    ];
    private const WEEKDAYS = [
        'pt' => ['segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado', 'domingo'],
        'nl' => ['maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag', 'zondag'],
        'en' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
    ];
    private const MONTHS = [
        'pt' => ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'],
        'nl' => ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'],
        'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
    ];

    /**
     * @param string[] $intro
     * @param string $notice holiday notice, '' for none
     */
    private function __construct(
        public readonly array $intro,
        public readonly ?ExpectedDelivery $delivery = null,
        public readonly string $notice = '',
        public readonly ?DeliveryRules $rules = null,
    ) {
    }

    /** @param bool $parcel false for pickup and booked deliveries, which have no shipping estimate */
    public static function for(DateTimeImmutable $ordered, string $lang, string $country, bool $parcel, DeliveryTimes $times, ShopCalendar $calendar): self
    {
        $lang = isset(self::TEXTS[$lang]) ? $lang : 'pt';
        $text = self::TEXTS[$lang];
        if (!$parcel) {
            return new self([$text['thanks']]);
        }

        [$min, $max] = $times->ship;
        $estimate = $times->estimate($ordered, $country, $calendar);
        $from = self::date($estimate->deliverFrom, $lang);
        $to = self::date($estimate->deliverTo, $lang);
        $holiday = $calendar->holidayNear($ordered, $estimate->deliverTo);

        return new self(
            [$text['thanks'], sprintf($text['ship'], $min === $max ? (string) $max : "$min-$max")],
            new ExpectedDelivery($text['label'], $from, $to, sprintf($text['deliver'], $from, $to)),
            $holiday === null ? '' : sprintf($text['holiday'], $holiday->name($lang)),
            DeliveryRules::in($lang),
        );
    }

    /** @return string[] everything but the delivery rules as plain text, one paragraph each */
    public function paragraphs(): array
    {
        $delivery = $this->delivery === null ? [] : [$this->delivery->sentence];
        return array_merge($this->intro, $delivery, $this->notice === '' ? [] : [$this->notice]);
    }

    private static function date(DateTimeImmutable $day, string $lang): string
    {
        $weekday = self::WEEKDAYS[$lang][(int) $day->format('N') - 1];
        $month = self::MONTHS[$lang][(int) $day->format('n') - 1];
        return $lang === 'pt' ? "$weekday, {$day->format('j')} de $month" : "$weekday {$day->format('j')} $month";
    }
}
