<?php

declare(strict_types=1);

namespace App;

use Symfony\Component\HttpFoundation\Response;

interface ConnectorEndpointInterface
{
    public function check(): Response;

    public function tableList(string $searchString = ''): Response;

    public function tableDescription(string $tableName): Response;

    public function getData(string $tableName, array $select, array $filter, int $limit): Response;
}
