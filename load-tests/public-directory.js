import http from 'k6/http';
import { check, sleep } from 'k6';

const base = (__ENV.BASE_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');
const routes = [
  '/',
  '/search?q=restaurant',
  __ENV.CATEGORY_URL || '/category/restaurants',
  __ENV.CITY_URL || '/maharashtra/mumbai',
  __ENV.BUSINESS_URL || '/business/example-business',
];

export const options = {
  scenarios: {
    public_reads: {
      executor: 'ramping-arrival-rate',
      startRate: 10,
      timeUnit: '1s',
      preAllocatedVUs: 25,
      maxVUs: 100,
      stages: [
        { target: 10, duration: '2m' },
        { target: 25, duration: '5m' },
        { target: 50, duration: '5m' },
        { target: 0, duration: '2m' },
      ],
    },
  },
  thresholds: {
    http_req_failed: ['rate<0.01'],
    http_req_duration: ['p(95)<1000', 'p(99)<2000'],
  },
};

export default function () {
  const path = routes[Math.floor(Math.random() * routes.length)];
  const response = http.get(`${base}${path}`, { tags: { endpoint: path.split('?')[0] } });
  check(response, { 'public page returned 2xx/3xx': (r) => r.status >= 200 && r.status < 400 });
  sleep(Math.random() * 2 + 1);
}
