<?php
namespace App\Service;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class IntervalsClient
{
    public function __construct(
        private httpClientInterface $http, 
        private string $intervalsApiKey)
    {
    }

    public function fetchActivities(string $oldest, string $newest): array
    {
        $response = $this->http->request('GET', 'https://intervals.icu/api/v1/athlete/0/activities', [
        'query' => ['oldest' => $oldest, 'newest' => $newest],
            'auth_basic' => ['API_KEY', $this->intervalsApiKey],
        ]);

        return $response->toArray();
    }
}
?>