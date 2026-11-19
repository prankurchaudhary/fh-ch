<?php

namespace App\Api\GraphQL\Resolver;

use GraphQL\Error\UserError;
use Pimcore\Model\DataObject\City;
use Pimcore\Model\DataObject\Item;
use Pimcore\Model\DataObject\Tag;
use Pimcore\Model\DataObject\FoodCategory;

final class ItemResolver
{


        /**
         * API 3: Get items by city with pagination.
         */
        public function getItemsByCity(array $args): array
        {
            $city = $this->resolveCity(
                $args['cityId'] ?? null,
                $args['cityName'] ?? null
            );

            if ($city === null) {
                return [
                    'data' => [],
                    'pagination' => [
                        'page' => max(1, (int) ($args['page'] ?? 1)),
                        'limit' => max(
                            1,
                            min((int) ($args['limit'] ?? 20), 100)
                        ),
                        'total' => 0,
                        'pages' => 0,
                    ],
                ];
            }

            return $this->fetchItems([
                'city__id' => $city->getId(),
            ], $args);
        }


    /**
     * API 1: Get items filtered by city and category.
     */
    public function getItemsByCityAndCategory(array $args): array
    {
        $city = $this->resolveCity(
            $args['cityId'] ?? null,
            $args['cityName'] ?? null
        );

        $category = $this->resolveCategory(
            $args['categoryId'] ?? null,
            $args['categoryName'] ?? null
        );

        if ($city === null || $category === null) {
            return [];
        }

        return $this->fetchItems([
            'city__id' => $city->getId(),
            'category__id' => $category->getId(),
        ], $args);
    }

        /**
         * API 2: Get items by category across all cities.
         */
        public function getItemsByCategory(array $args): array
        {
            $category = $this->resolveCategory(
                $args['categoryId'] ?? null,
                $args['categoryName'] ?? null
            );

            if ($category === null) {
                return [];
            }
            return $this->fetchItems([
                'category__id' => $category->getId(),
            ], $args);
        }

        /**
         * Resolve a city by ID or exact name.
         */
        private function resolveCity(
            mixed $cityId,
            mixed $cityName
        ): ?City {
            if (($cityId === null) === ($cityName === null)) {
                throw new UserError(
                    'Provide exactly one of cityId or cityName.'
                );
            }

            if ($cityId !== null) {
                $id = (string) $cityId;

                if (!ctype_digit($id) || (int) $id < 1) {
                    throw new UserError(
                        'cityId must be a positive integer.'
                    );
                }

                $city = City::getById((int) $id);

                return $city instanceof City ? $city : null;
            }

            $name = trim((string) $cityName);

            if ($name === '') {
                throw new UserError('cityName cannot be empty.');
            }

            $listing = new City\Listing();
            $listing->setCondition('name = ?', [$name]);
            $listing->setLimit(2);

            $matches = iterator_to_array($listing);

            if (count($matches) > 1) {
                throw new UserError(
                    'Multiple cities have this name. Use cityId instead.'
                );
            }

            $city = $matches[0] ?? null;

            return $city instanceof City ? $city : null;
        }

        /**
         * Resolve a category by ID or exact name.
         */
        private function resolveCategory(
            mixed $categoryId,
            mixed $categoryName
        ): ?FoodCategory {
            if (($categoryId === null) === ($categoryName === null)) {
                throw new UserError(
                    'Provide exactly one of categoryId or categoryName.'
                );
            }

            if ($categoryId !== null) {
                $id = (string) $categoryId;

                if (!ctype_digit($id) || (int) $id < 1) {
                    throw new UserError(
                        'categoryId must be a positive integer.'
                    );
                }

                $category = FoodCategory::getById((int) $id);

                return $category instanceof FoodCategory ? $category : null;
            }

            $name = trim((string) $categoryName);

            if ($name === '') {
                throw new UserError('categoryName cannot be empty.');
            }

            $listing = new FoodCategory\Listing();
            $listing->setCondition('categoryName = ?', [$name]);
            $listing->setLimit(2);

            $matches = iterator_to_array($listing);

            if (count($matches) > 1) {
                throw new UserError(
                    'Multiple categories have this name. Use categoryId instead.'
                );
            }

            $category = $matches[0] ?? null;

            return $category instanceof FoodCategory ? $category : null;
        }

        /**
         * Execute a bounded item listing.
         */
        private function fetchItems(array $conditions, array $args): array
        {
            $limit = max(1, min((int) ($args['limit'] ?? 20), 100));

            // Support both page-based and existing offset-based requests.
            if (isset($args['page'])) {
                $page = max(1, (int) $args['page']);
                $offset = ($page - 1) * $limit;
            } else {
                $offset = max(0, (int) ($args['offset'] ?? 0));
                $page = (int) floor($offset / $limit) + 1;
            }

            // Build the same filters for both queries.
            $conditionParts = [];
            $conditionValues = [];

            foreach ($conditions as $field => $value) {
                $conditionParts[] = $field . ' = ?';
                $conditionValues[] = $value;
            }

            $condition = implode(' AND ', $conditionParts);

            // Count all matching items before applying pagination.
            $countListing = new \Pimcore\Model\DataObject\Item\Listing();

            if ($condition !== '') {
                $countListing->setCondition($condition, $conditionValues);
            }
            //$total = 0;

            $total = (int) $countListing->getTotalCount();

            // Fetch only the requested page.
            $listing = new \Pimcore\Model\DataObject\Item\Listing();

            if ($condition !== '') {
                $listing->setCondition($condition, $conditionValues);
            }

            $listing->setOrderKey('itemName');
            $listing->setOrder('ASC');
            $listing->setOffset($offset);
            $listing->setLimit($limit);

            $items = [];

            foreach ($listing as $item) {
                $items[] = $item;
            }

            return [
                'data' => $items,
                'pagination' => [
                    'page' => $page,
                    'limit' => $limit,
                    'total' => $total,
                    'pages' => (int) ceil($total / $limit),
                ],
            ];
        }

}
