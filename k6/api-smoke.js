import http from 'k6/http';
import { check, fail } from 'k6';

const baseUrl = (__ENV.BASE_URL || 'http://127.0.0.1:8000').replace(/\/$/, '');
const bearerToken = __ENV.BEARER_TOKEN || '';

export const options = {
    vus: Number(__ENV.VUS || 2),
    duration: __ENV.DURATION || '10s',
    thresholds: {
        http_req_failed: ['rate<0.01'],
        http_req_duration: ['p(95)<750'],
        checks: ['rate>0.99'],
    },
};

export default function () {
    const health = http.get(`${baseUrl}/up`);
    check(health, { 'health is 200': (response) => response.status === 200 }) || fail('health endpoint failed');

    const plans = http.get(`${baseUrl}/api/v1/subscription-plans`, {
        headers: { Accept: 'application/json' },
    });
    check(plans, {
        'public plans are available': (response) => response.status === 200,
        'public plans are JSON': (response) => response.headers['Content-Type']?.includes('json'),
    });

    const currentUser = http.get(`${baseUrl}/api/v1/auth/me`, {
        headers: {
            Accept: 'application/json',
            ...(bearerToken ? { Authorization: `Bearer ${bearerToken}` } : {}),
        },
    });
    check(currentUser, {
        'guest is rejected or supplied token is accepted': (response) => bearerToken
            ? response.status === 200
            : response.status === 401,
    });
}
