<?php
declare(strict_types=1);

namespace Attlaz\MarketPulse\Endpoint;

use Attlaz\Http\Path;


use Attlaz\Endpoint\Endpoint;
use Attlaz\MarketPulse\Model\StockStatus;
use Attlaz\MarketPulse\Model\VendorProduct;

class VendorProductEndpoint extends Endpoint
{
    /** The property of VendorProduct, and its name in the API. */
    private const UPDATABLE_FIELDS = [
        'name' => 'name',
        'price' => 'price',
        'originalPrice' => 'original_price',
        'brand' => 'brand',
        'shippingCost' => 'shipping_cost',
        'stockStatus' => 'stock_status',
        'url' => 'url',
        'gtin' => 'gtin',
        'image' => 'image',
        'sku' => 'sku',
        'manufacturerPartNumber' => 'manufacturer_part_number',
        'variantGroup' => 'variant_group',
        'variantAxes' => 'variant_axes',
        'currency' => 'currency',
        'properties' => 'properties',
    ];

    public function getProductByIdentifier(string $vendorId, string $identifier): VendorProduct|null
    {
        $uri = Path::build('/pulse/vendors/:vendorId/products', ['vendorId' => $vendorId])
            . '?identifier=' . \rawurlencode($identifier);
        $response = $this->requestCollection($uri)->getData();

        if (count($response) === 0) {
            return null;
        }
        return $this->parseVendorProduct($response[0]);
    }

    public function saveProduct(VendorProduct $product): VendorProduct
    {

        $data = [
            'name' => $product->name,
            'image' => $product->image,
            'identifier' => $product->identifier,
            'gtin' => $product->gtin,
            'brand' => $product->brand,
            'sku' => $product->sku,
            'manufacturer_part_number' => $product->manufacturerPartNumber,
            'variant_group' => $product->variantGroup,
            'variant_axes' => $product->variantAxes,
            'currency' => $product->currency,
            'url' => $product->url,
            'price' => $product->price,
            'original_price' => $product->originalPrice,
            'shipping_cost' => $product->shippingCost,
            'stock_status' => $product->stockStatus->value,
            'properties' => $product->properties,
        ];

        $response = $this->requestObject(Path::build('/pulse/vendors/:vendorId/products', ['vendorId' => $product->vendorId]), $data, 'POST');

        return $this->parseVendorProduct($response);
    }

    /** Sends every field of the product, so one that is not set clears what is stored. To change a few, use `updateProductFields`. */
    public function updateProduct(VendorProduct $product): bool
    {
        $changes = [];
        foreach (\array_keys(self::UPDATABLE_FIELDS) as $field) {
            $changes[$field] = $product->{$field};
        }

        return $this->updateProductFields($product->vendorId, $product->id, $changes);
    }

    /**
     * Changes only the given fields; the others keep their value.
     *
     * @param array<string, mixed> $changes the new value per property of VendorProduct, such as `['price' => 9.95]`; null clears a field
     */
    public function updateProductFields(string $vendorId, string $productId, array $changes): bool
    {
        $data = [];
        foreach ($changes as $field => $value) {
            if (!isset(self::UPDATABLE_FIELDS[$field])) {
                throw new \InvalidArgumentException('Unable to update vendor product: `' . $field . '` is not a field that can be updated');
            }
            $data[] = ['op' => 'add', 'path' => self::UPDATABLE_FIELDS[$field], 'value' => $value instanceof \BackedEnum ? $value->value : $value];
        }

        $response = $this->requestObject(Path::build('/pulse/vendors/:vendorId/products/:id', ['vendorId' => $vendorId, 'id' => $productId]), $data, 'PATCH', true);
        // TODO: validate response
        return true;
    }

    private function parseVendorProduct(array $record): VendorProduct
    {
        $product = new VendorProduct();
        $product->id = $record['id'];
        $product->vendorId = $record['vendor'];
        $product->name = $record['name'];
        $product->image = $record['image'];
        $product->gtin = $record['gtin'];
        $product->brand = $record['brand'];
        $product->identifier = $record['identifier'];
        $product->url = $record['url'];
        $product->sku = $record['sku'] ?? null;
        $product->manufacturerPartNumber = $record['manufacturer_part_number'] ?? null;
        $product->variantGroup = $record['variant_group'] ?? null;
        $product->variantAxes = $record['variant_axes'] ?? null;
        $product->currency = $record['currency'] ?? null;
        $product->price = (float)$record['price'];
        $product->originalPrice = $record['original_price'] === null ? null : (float)$record['original_price'];
        $product->shippingCost = $record['shipping_cost'];
        $product->stockStatus = StockStatus::fromRecord($record['stock_status'] ?? null);
        $product->properties = $record['properties'] ?? null;

        $product->createdAt = \DateTime::createFromFormat(\DateTimeInterface::RFC3339_EXTENDED, $record['created_at']);
        $product->updatedAt = \DateTime::createFromFormat(\DateTimeInterface::RFC3339_EXTENDED, $record['updated_at']);

        return $product;
    }


}
