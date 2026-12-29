<?php

declare(strict_types=1);

namespace WayForPay\SDK\Tests;

use PHPUnit\Framework\TestCase;
use WayForPay\SDK\Collection\ProductCollection;
use WayForPay\SDK\Credential\AccountSecretCredential;
use WayForPay\SDK\Domain\MerchantTypes;
use WayForPay\SDK\Domain\Product;
use WayForPay\SDK\Handler\ServiceUrlHandler;
use WayForPay\SDK\Wizard\PurchaseWizard;

/**
 * Verifies purchase form generation and signed service URL responses without network access.
 */
final class WayForPayCompatibilityTest extends TestCase
{
    private const ACCOUNT = 'test_merchant';
    private const SECRET = 'synthetic-signing-key';
    private const REFERENCE = '42001_42_test';
    private const ORDER_DATE = 1700000000;

    public function testRendersSignedPurchaseWithProductsAndCallbackUrl(): void
    {
        $credential = new AccountSecretCredential(self::ACCOUNT, self::SECRET);
        $products = new ProductCollection([
            new Product('Футболка & XL', 40.25, 2),
            new Product('Доставка', 20, 1),
        ]);
        $products = unserialize(
            serialize($products),
            ['allowed_classes' => [ProductCollection::class, Product::class]]
        );
        self::assertInstanceOf(ProductCollection::class, $products);

        $returnUrl = 'https://store.example.test/pay/end';
        $serviceUrl = 'https://store.example.test/api-callback/wayforpay';
        $wizard = PurchaseWizard::get($credential);
        $wizard->setApiVersion(2);
        $form = $wizard
            ->setMerchantDomainName('store.example.test')
            ->setMerchantTransactionSecureType(MerchantTypes::TRANSACTION_SECURE_AUTO)
            ->setOrderReference(self::REFERENCE)
            ->setOrderDate(new \DateTime('@' . self::ORDER_DATE))
            ->setAmount(100.5)
            ->setCurrency('UAH')
            ->setAlternativeAmount(2.5)
            ->setAlternativeCurrency('USD')
            ->setProducts($products)
            ->setReturnUrl($returnUrl)
            ->setServiceUrl($serviceUrl)
            ->getForm();

        $signedFields = [
            self::ACCOUNT, 'store.example.test', self::REFERENCE, self::ORDER_DATE, '100.5', 'UAH',
            'Футболка & XL', 'Доставка', '2', '1', '40.25', '20',
        ];
        $expectedSignature = hash_hmac('md5', implode(';', $signedFields), self::SECRET);
        $data = $form->getData();

        self::assertSame($expectedSignature, $data['merchantSignature']);
        self::assertSame(self::REFERENCE, $data['orderReference']);
        self::assertSame(self::ORDER_DATE, $data['orderDate']);
        self::assertSame(100.5, $data['amount']);
        self::assertSame('UAH', $data['currency']);
        self::assertSame(2.5, $data['alternativeAmount']);
        self::assertSame('USD', $data['alternativeCurrency']);
        self::assertSame(2, $data['apiVersion']);
        self::assertSame(['Футболка & XL', 'Доставка'], $data['productName']);
        self::assertSame([40.25, 20.0], $data['productPrice']);
        self::assertSame([2, 1], $data['productCount']);
        self::assertSame($returnUrl, $data['returnUrl']);
        self::assertSame($serviceUrl, $data['serviceUrl']);

        $html = $form->getAsString();

        self::assertStringContainsString('action="https://secure.wayforpay.com/pay"', $html);
        self::assertStringContainsString('name="productName[]" value="Футболка &amp; XL"', $html);
        self::assertStringContainsString('name="productCount[]" value="2"', $html);
        self::assertStringContainsString('name="serviceUrl" value="' . $serviceUrl . '"', $html);
    }

    public function testAcceptsSignedServiceResponse(): void
    {
        $credential = new AccountSecretCredential(self::ACCOUNT, self::SECRET);
        $handler = new ServiceUrlHandler($credential);
        $signedFields = [
            self::ACCOUNT, self::REFERENCE, '100.5', 'UAH', 'APPROVAL', '411111******1111', 'Approved', 1100,
        ];
        $serviceResponse = $handler->parseRequestFromArray([
            'merchantAccount' => self::ACCOUNT,
            'orderReference' => self::REFERENCE,
            'amount' => 100.5,
            'currency' => 'UAH',
            'authCode' => 'APPROVAL',
            'cardPan' => '411111******1111',
            'transactionStatus' => 'Approved',
            'reasonCode' => 1100,
            'reason' => 'Ok',
            'createdDate' => self::ORDER_DATE,
            'processingDate' => self::ORDER_DATE + 60,
            'merchantSignature' => hash_hmac('md5', implode(';', $signedFields), self::SECRET),
        ]);

        $transaction = $serviceResponse->getTransaction();
        $response = json_decode($handler->getSuccessResponse($transaction), true);
        self::assertSame(JSON_ERROR_NONE, json_last_error());

        self::assertSame(self::REFERENCE, $transaction->getOrderReference());
        self::assertSame(100.5, $transaction->getAmount());
        self::assertSame('Approved', $transaction->getStatus());
        self::assertSame(self::REFERENCE, $response['orderReference']);
        self::assertSame('accept', $response['status']);
        $acceptFields = [self::REFERENCE, 'accept', $response['time']];
        self::assertSame(hash_hmac('md5', implode(';', $acceptFields), self::SECRET), $response['signature']);
    }
}
