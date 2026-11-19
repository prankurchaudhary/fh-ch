<?php

namespace App\Api\GraphQL\Resolver;

use Pimcore\Model\DataObject\City;
use GraphQL\Error\UserError;

final class CityResolver
{
    public function getCities(array $args): array
    {
        // Keep the first query bounded.
        $limit = max(1, min((int) ($args['limit'] ?? 20), 100));
        $offset = max(0, (int) ($args['offset'] ?? 0));

        $listing = new City\Listing();
        $listing->setOrderKey('name');
        $listing->setOrder('ASC');
        $listing->setOffset($offset);
        $listing->setLimit($limit);

        $cities = [];

        foreach ($listing as $city) {
            $cities[] = $city;
        }

        return $cities;
    }

    /**
     * Get cities with pagination.
     */
    public function getPaginatedCities(array $args): array
    {
        $limit = max(1, min((int) ($args['limit'] ?? 20), 100));

        // Support page-based and offset-based pagination.
        if (isset($args['page'])) {
            $page = max(1, (int) $args['page']);
            $offset = ($page - 1) * $limit;
        } else {
            $offset = max(0, (int) ($args['offset'] ?? 0));
            $page = (int) floor($offset / $limit) + 1;
        }

        // Count all cities.
        $countListing = new \Pimcore\Model\DataObject\City\Listing();
        $total = (int) $countListing->getTotalCount();

        // Fetch cities for the requested page.
        $listing = new \Pimcore\Model\DataObject\City\Listing();
        $listing->setOrderKey('name');
        $listing->setOrder('ASC');
        $listing->setOffset($offset);
        $listing->setLimit($limit);

        $cities = [];

        foreach ($listing as $city) {
            $cities[] = $city;
        }

        return [
            'data' => $cities,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => (int) ceil($total / $limit),
            ],
        ];
    }


    public function getCityById(int|string $id): ?City
    {
        $id = (string) $id;

        if (!ctype_digit($id) || (int) $id < 1) {
            throw new UserError(
                'City ID must be a positive integer.'
            );
        }

        $city = City::getById((int) $id);

        return $city instanceof City ? $city : null;
    }
}
