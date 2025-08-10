<?php
declare(strict_types = 1);

namespace App\Controller\Api;

use OpenApi\Attributes as OA;

#[OA\Info(version: '1.5', description: 'Добавлен раздел эндпоинтов для страниц', title: 'Demo API')]
#[OA\Server(url: 'https://apistage.supersports.do', description: 'Stage server')]
#[OA\Server(url: 'https://api.supersports.do', description: 'Prod server')]
#[OA\Server(url: 'http://api.supersports.local:8081', description: 'Local server')]
class Swagger
{
}
