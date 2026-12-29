<?php
/*
 * This file is part of the WayForPay project.
 *
 * @link https://github.com/wayforpay/php-sdk
 *
 * @author Vladislav Lyshenko <vladdnepr1989@gmail.com>
 * @copyright Copyright 2019 WayForPay
 * @license   https://opensource.org/licenses/MIT
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace WayForPay\SDK\Collection;

use WayForPay\SDK\Contract\SignatureAbleInterface;
use WayForPay\SDK\Domain\Product;

/**
 * Keeps purchase products in the order used to build payment fields and their signature.
 *
 * @extends IndexedCollection<Product>
 */
class ProductCollection extends IndexedCollection implements SignatureAbleInterface
{
    /**
     * @param string $delimiter
     * @return string
     */
    public function getConcatenatedString($delimiter)
    {
        return implode($delimiter, $this->getNames()) . $delimiter .
            implode($delimiter, $this->getCounts()) . $delimiter .
            implode($delimiter, $this->getPrices());
    }

    /**
     * @return string[]
     */
    public function getNames()
    {
        return array_map(static function (Product $product) {
            return $product->getName();
        }, $this->values());
    }

    /**
     * @return int[]
     */
    public function getCounts()
    {
        return array_map(static function (Product $product) {
            return $product->getCount();
        }, $this->values());
    }

    /**
     * @return float[]
     */
    public function getPrices()
    {
        return array_map(static function (Product $product) {
            return $product->getPrice();
        }, $this->values());
    }

    protected function assertItem($item): void
    {
        if (!$item instanceof Product) {
            $type = (is_object($item) ? get_class($item) : gettype($item));

            throw new \InvalidArgumentException('Expect Product, got ' . $type);
        }
    }
}
