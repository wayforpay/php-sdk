<?php

declare(strict_types=1);

namespace WayForPay\SDK\Tests;

use PHPUnit\Framework\TestCase;
use WayForPay\SDK\Collection\IndexedCollection;
use WayForPay\SDK\Collection\ProductCollection;
use WayForPay\SDK\Collection\TransactionHistoryCollection;
use WayForPay\SDK\Domain\Product;
use WayForPay\SDK\Domain\V2\TransactionHistoryV2;
use WayForPay\SDK\Response\TransactionListResponse;
use WayForPay\SDK\Response\V2\TransactionListResponseV2;

/**
 * Exercises the SDK collections through their public API and the transaction list response.
 */
final class CollectionsTest extends TestCase
{
    public function testProductsUseInsertionOrderForIndicesAndSignature(): void
    {
        $shirt = new Product('Shirt', 12.5, 2);
        $shipping = new Product('Shipping', 4, 1);
        $products = new ProductCollection(new \ArrayIterator(['initial' => $shirt]));
        self::assertSame([$shirt], iterator_to_array($products));

        self::assertSame($products, $products->add($shipping));
        self::assertCount(2, $products);
        self::assertSame($shirt, $products[0]);
        self::assertSame($shipping, $products[1]);
        self::assertSame([$shirt, $shipping], iterator_to_array($products));
        self::assertSame([$shirt, $shipping], $products->values());
        self::assertSame('Shirt;Shipping;2;1;12.5;4', $products->getConcatenatedString(';'));
    }

    public function testProductCollectionRejectsAnInvalidConstructorItem(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ProductCollection([new \stdClass()]);
    }

    public function testProductCollectionRejectsInvalidDeserializedItems(): void
    {
        $class = ProductCollection::class;
        $payload = sprintf(
            'O:%d:"%s":1:{%s%s}',
            strlen($class),
            $class,
            serialize("\0" . IndexedCollection::class . "\0items"),
            serialize([new \stdClass()])
        );

        $this->expectException(\InvalidArgumentException::class);
        unserialize($payload);
    }

    public function testProductCollectionRejectsSerializedPayloadWithoutItems(): void
    {
        $class = ProductCollection::class;
        $payload = sprintf('O:%d:"%s":0:{}', strlen($class), $class);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid serialized collection data');
        unserialize($payload);
    }

    /** @dataProvider transactionResponseClasses */
    public function testTransactionListResponsePreservesApiRecordOrder(string $responseClass): void
    {
        $record = [
            'transactionType' => 'PURCHASE',
            'createdDate' => 1700000000,
            'amount' => 100.5,
            'currency' => 'UAH',
            'transactionStatus' => 'Approved',
            'processingDate' => 1700000060,
            'reasonCode' => 1100,
            'reason' => 'Ok',
        ];
        $response = new $responseClass([
            'reason' => 'Ok',
            'reasonCode' => 1100,
            'transactionList' => [
                $record + ['orderReference' => 'reference-2'],
                $record + ['orderReference' => 'reference-1'],
            ],
        ]);
        $transactions = $response->getTransactionList();

        self::assertInstanceOf(TransactionHistoryCollection::class, $transactions);
        self::assertCount(2, $transactions);
        if ($responseClass === TransactionListResponseV2::class) {
            self::assertInstanceOf(TransactionHistoryV2::class, $transactions[0]);
        }

        self::assertSame('reference-2', $transactions[0]->getOrderReference());
        self::assertSame('reference-1', $transactions[1]->getOrderReference());
        self::assertSame([$transactions[0], $transactions[1]], iterator_to_array($transactions));
        self::assertSame([$transactions[0], $transactions[1]], $transactions->values());
    }

    /** @return iterable<array{class-string<TransactionListResponse>}> */
    public static function transactionResponseClasses(): iterable
    {
        yield [TransactionListResponse::class];
        yield [TransactionListResponseV2::class];
    }

    public function testTransactionCollectionRejectsProducts(): void
    {
        $transactions = new TransactionHistoryCollection();
        $this->expectException(\InvalidArgumentException::class);

        $transactions->add(new Product('Shirt', 12.5, 2));
    }
}
