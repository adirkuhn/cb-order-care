<?php

namespace CbOrderCare\Domain;

/** What a customer must know about receiving a parcel, in the customer's language. */
final class DeliveryRules
{
    private const TEXTS = [
        'pt' => [
            'title' => 'Importante sobre a entrega',
            'link' => 'Ver as condições de entrega',
            'texts' => [
                'Todos os pacotes são enviados com seguro e, por isso, é preciso ter alguém no endereço para receber e assinar.',
                'Se não houver ninguém, o pacote vai para um ponto de coleta perto de você. Se não for retirado no prazo, ele volta para a loja e devolvemos o valor do pedido menos o frete, que não é reembolsável.',
                'Não concorda? Você pode cancelar o pedido antes do envio e receber o valor integral de volta, com o frete: %s.',
            ],
        ],
        'nl' => [
            'title' => 'Belangrijk over de bezorging',
            'link' => 'Bekijk de bezorgvoorwaarden',
            'texts' => [
                'Alle pakketten worden verzekerd verzonden. Daarom moet er iemand op het adres aanwezig zijn om het pakket aan te nemen en ervoor te tekenen.',
                'Is er niemand aanwezig, dan gaat het pakket naar een afhaalpunt bij jou in de buurt. Wordt het daar niet op tijd opgehaald, dan komt het terug naar de winkel en betalen we het bedrag van je bestelling terug, min de verzendkosten. Die worden niet terugbetaald.',
                'Niet akkoord? Je kunt je bestelling vóór verzending annuleren en krijgt dan het volledige bedrag terug, inclusief verzendkosten: %s.',
            ],
        ],
        'en' => [
            'title' => 'Important about your delivery',
            'link' => 'See the delivery terms',
            'texts' => [
                'All parcels are sent insured, so someone must be at the address to receive the parcel and sign for it.',
                'If nobody is there, the parcel goes to a pickup point near you. If it is not collected in time, it comes back to the shop and we refund your order minus the shipping cost, which is not refundable.',
                'Do you not agree? You can cancel your order before it is shipped and get the full amount back, including shipping: %s.',
            ],
        ],
    ];

    /** @param string[] $texts */
    private function __construct(public readonly string $title, public readonly string $linkLabel, private readonly array $texts)
    {
    }

    /** An unknown language gets Portuguese. */
    public static function in(string $lang): self
    {
        $text = self::TEXTS[$lang] ?? self::TEXTS['pt'];
        return new self($text['title'], $text['link'], $text['texts']);
    }

    /** @return string[] with the address to write to for a cancellation */
    public function paragraphs(string $shopEmail): array
    {
        return array_map(static fn(string $text): string => sprintf($text, $shopEmail), $this->texts);
    }
}
