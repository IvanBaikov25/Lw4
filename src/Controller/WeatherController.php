<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class WeatherController extends AbstractController
{
    #[Route('/api/weather', name: 'api_weather', methods: ['GET'])]
    public function getWeather(
        Request $request, 
        HttpClientInterface $httpClient
    ): JsonResponse {
        $city = $request->query->get('city');

        if (empty($city)) {
            return new JsonResponse(['message' => 'City parameter is required'], Response::HTTP_BAD_REQUEST);
        }

        $apiKey = $this->getParameter('app.weather_api_key');

        $url = sprintf(
            'https://api.openweathermap.org/data/2.5/weather?q=%s&appid=%s&units=metric',
            urlencode($city),
            $apiKey
        );

        try {
            $response = $httpClient->request('GET', $url);
            $statusCode = $response->getStatusCode();

            if ($statusCode === 404) {
                return new JsonResponse(['message' => 'City not found'], Response::HTTP_BAD_REQUEST);
            }

            if ($statusCode !== 200) {
                return new JsonResponse(['message' => 'External API error'], Response::HTTP_BAD_GATEWAY);
            }

            $data = $response->toArray();

            $result = [
                'city'       => $data['name'],
                'temperature' => round($data['main']['temp']),
                'feels_like'  => round($data['main']['feels_like']),
                'humidity'    => $data['main']['humidity'],
                'description' => $data['weather'][0]['description'],
            ];

            return new JsonResponse($result);

        } catch (\Exception $e) {
            return new JsonResponse(['message' => 'Failed to fetch weather data'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }
}