<?php

namespace App\Api\GraphQL\Schema;

use App\Api\GraphQL\Resolver\CityResolver;
use Pimcore\Model\DataObject\Continent;
use Pimcore\Model\DataObject\WebsiteUser;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use GraphQL\Type\Definition\ObjectType;
use GraphQL\Type\Definition\Type;
use GraphQL\Type\Schema;
use App\Api\GraphQL\Resolver\ItemResolver;
use Pimcore\Model\DataObject\Restaurant;
use Pimcore\Model\DataObject\FoodCategory;
use Pimcore\Model\DataObject\Tag;
use Pimcore\Model\DataObject\Item;



final class ChowzterSchema
{
    public function __construct(
        private readonly CityResolver $cityResolver,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly ItemResolver $itemResolver,
    ) {
    }

    public function build(): Schema
    {
        $paginationType = new ObjectType([
            'name' => 'Pagination',
            'fields' => [
                'page' => Type::nonNull(Type::int()),
                'limit' => Type::nonNull(Type::int()),
                'total' => Type::nonNull(Type::int()),
                'pages' => Type::nonNull(Type::int()),
            ],
        ]);
        
        // 1. Define the Continent GraphQL type.
        $continentType = new ObjectType([
            'name' => 'Continent',
            'fields' => [
                'name' => [
                    'type' => Type::string(),
                    'resolve' => fn ($continent) =>
                        $continent instanceof Continent
                            ? $continent->getName()
                            : null,
                ],
                'slug' => [
                    'type' => Type::string(),
                    'resolve' => fn ($continent) =>
                        $continent instanceof Continent
                            ? $continent->getSlug()
                            : null,
                ],
            ],
        ]);

        // 2. Define the Expert GraphQL type.
        $expertType = new ObjectType([
            'name' => 'Expert',
            'fields' => [
                'name' => [
                    'type' => Type::string(),
                    'resolve' => fn ($expert) =>
                        $expert instanceof WebsiteUser
                            ? $expert->getFirstname()
                            : null,
                ],
                'profileUrl' => [
                    'type' => Type::string(),
                    'resolve' => fn ($expert) =>
                        $expert instanceof WebsiteUser
                            ? $this->urlGenerator->generate(
                                'expert_detail',
                                ['handle' => $expert->getHandle()]
                            )
                            : null,
                ],
            ],
        ]);

        $restaurantType = new ObjectType([
            'name' => 'RestaurantSummary',
            'fields' => [
                'id' => [
                    'type' => Type::nonNull(Type::int()),
                    'resolve' => fn ($restaurant) => $restaurant->getId(),
                ],
                'name' => [
                    'type' => Type::string(),
                    'resolve' => fn ($restaurant) => $restaurant->getName(),
                ],
                'slug' => [
                    'type' => Type::string(),
                    'resolve' => fn ($restaurant) => $restaurant->getSlug(),
                ],
            ],
        ]);

        $categoryType = new ObjectType([
            'name' => 'ItemCategory',
            'fields' => [
                'id' => [
                    'type' => Type::nonNull(Type::int()),
                    'resolve' => fn ($category) => $category->getId(),
                ],
                'name' => [
                    'type' => Type::string(),
                    'resolve' => fn ($category) => $category->getCategoryName(),
                ],
            ],
        ]);

        $tagType = new ObjectType([
            'name' => 'ItemTag',
            'fields' => [
                'id' => [
                    'type' => Type::nonNull(Type::int()),
                    'resolve' => fn ($tag) => $tag->getId(),
                ],
                'name' => [
                    'type' => Type::string(),
                    'resolve' => fn ($tag) => $tag->getTagName(),
                ],
            ],
        ]);

        $itemType = new ObjectType([
            'name' => 'Item',
            'fields' => [
                'id' => [
                    'type' => Type::nonNull(Type::int()),
                    'resolve' => fn ($item) => $item->getId(),
                ],
                'itemName' => [
                    'type' => Type::string(),
                    'resolve' => fn ($item) => $item->getItemName(),
                ],
                'slug' => [
                    'type' => Type::string(),
                    'resolve' => fn ($item) => $item->getSlug(),
                ],
                'restaurant' => [
                    'type' => $restaurantType,
                    'resolve' => fn ($item) => $item->getRestaurant(),
                ],
                'category' => [
                    'type' => $categoryType,
                    'resolve' => fn ($item) => $item->getCategory(),
                ],
                'tags' => [
                    'type' => Type::listOf($tagType),
                    'resolve' => fn ($item) => $item->getTags() ?? [],
                ],
                'expert' => [
                    'type' => $expertType,
                    'resolve' => fn ($item) => $item->getExpert(),
                ],
            ],
        ]);


        // 3. Define the City GraphQL type.
        $cityType = new ObjectType([
            'name' => 'City',
            'fields' => [
                'id' => [
                    'type' => Type::nonNull(Type::int()),
                    'resolve' => fn ($city) => $city->getId(),
                ],
                'name' => [
                    'type' => Type::string(),
                    'resolve' => fn ($city) => $city->getName(),
                ],
                'slug' => [
                    'type' => Type::string(),
                    'resolve' => fn ($city) => $city->getSlug(),
                ],
                'country' => [
                    'type' => Type::string(),
                    'resolve' => fn ($city) => $city->getCountry(),
                ],
                'active' => [
                    'type' => Type::boolean(),
                    'resolve' => fn ($city) => $city->getActive(),
                ],
                'continent' => [
                    'type' => $continentType,
                    'resolve' => fn ($city) => $city->getContinent(),
                ],
                'expert' => [
                    'type' => $expertType,
                    'resolve' => fn ($city) => $city->getExpert(),
                ],
                'cityPhoto' => [
                    'type' => Type::string(),
                    'resolve' => fn ($city) =>
                        $city->getCityPhoto()?->getFullPath(),
                ],
                'url' => [
                    'type' => Type::string(),
                    'resolve' => function ($city) {
                        $continent = $city->getContinent();

                        if ($continent === null || !$city->getSlug()) {
                            return null;
                        }

                        $continentSlug = $continent->getSlug();
                        $citySlug = $city->getSlug();

                        if (!$continentSlug) {
                            return null;
                        }

                        return sprintf('/city/%s/%s', $continentSlug, $citySlug);
                    },
                ],
            ],
        ]);

        $paginatedCityType = new ObjectType([
            'name' => 'PaginatedCities',
            'fields' => [
                'data' => Type::nonNull(
                    Type::listOf(Type::nonNull($cityType))
                ),
                'pagination' => Type::nonNull($paginationType),
            ],
        ]);

        

        $paginatedItemType = new ObjectType([
            'name' => 'PaginatedItems',
            'fields' => [
                'data' => Type::nonNull(
                    Type::listOf(Type::nonNull($itemType))
                ),
                'pagination' => Type::nonNull($paginationType),
            ],
        ]);

        // 4. Define the root Query.
        $queryType = new ObjectType([
            'name' => 'Query',
            'fields' => [
                'cities' => [
                    'type' => Type::nonNull($paginatedCityType),
                    'args' => [
                        'page' => [
                            'type' => Type::int(),
                        ],
                        'limit' => [
                            'type' => Type::int(),
                            'defaultValue' => 20,
                        ],
                        'offset' => [
                            'type' => Type::int(),
                            'defaultValue' => 0,
                        ],
                    ],
                    'resolve' => fn ($root, array $args) =>
                        $this->cityResolver->getPaginatedCities($args),
                ],
                'city' => [
                    'type' => $cityType,
                    'args' => [
                        'id' => [
                            'type' => Type::nonNull(Type::id()),
                        ],
                    ],
                    'resolve' => fn ($root, array $args) =>
                        $this->cityResolver->getCityById($args['id']),
                ],

                'itemsByCity' => [
                    'type' => Type::nonNull($paginatedItemType),
                    'args' => [
                        'cityId' => [
                            'type' => Type::id(),
                        ],
                        'cityName' => [
                            'type' => Type::string(),
                        ],
                        'page' => [
                            'type' => Type::int(),
                        ],
                        'limit' => [
                            'type' => Type::int(),
                            'defaultValue' => 20,
                        ],
                        'offset' => [
                            'type' => Type::int(),
                            'defaultValue' => 0,
                        ],
                    ],
                    'resolve' => fn ($root, array $args) =>
                        $this->itemResolver->getItemsByCity($args),
                ],

            'itemsByCityAndCategory' => [
                'type' => Type::nonNull($paginatedItemType),
                
                'args' => [
                    'cityId' => ['type' => Type::id()],
                    'cityName' => ['type' => Type::string()],
                    'categoryId' => ['type' => Type::id()],
                    'categoryName' => ['type' => Type::string()],
                    'limit' => [
                        'type' => Type::int(),
                        'defaultValue' => 20,
                    ],
                    'offset' => [
                        'type' => Type::int(),
                        'defaultValue' => 0,
                    ],
                    'page' => [
                        'type' => Type::int(),
                    ],
                ],
                'resolve' => fn ($root, array $args) =>
                    $this->itemResolver->getItemsByCityAndCategory($args),
            ],

            'itemsByCategory' => [
                'type' => Type::nonNull($paginatedItemType),
                'args' => [
                    'categoryId' => ['type' => Type::id()],
                    'categoryName' => ['type' => Type::string()],
                    'limit' => [
                        'type' => Type::int(),
                        'defaultValue' => 20,
                    ],
                    'offset' => [
                        'type' => Type::int(),
                        'defaultValue' => 0,
                    ],
                    'page' => [
                        'type' => Type::int(),
                    ],
                ],
                'resolve' => fn ($root, array $args) =>
                    $this->itemResolver->getItemsByCategory($args),
            ],


            ],
        ]);

        return new Schema([
            'query' => $queryType,
        ]);
    }
}
