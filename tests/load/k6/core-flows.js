import http from 'k6/http';
import { check, group, sleep } from 'k6';
import { parseHTML } from 'k6/html';

/**
 * Core-flow load test: login → dashboard → fees → exams.
 *
 * Usage:
 *   BASE_URL=https://staging.example.com \
 *   LOAD_EMAIL=load-test@example.com \
 *   LOAD_PASSWORD='secret' \
 *   k6 run tests/load/k6/core-flows.js
 *
 * Optional fee write (creates real payments, use a disposable tenant):
 *   FEE_INSTALLMENT_ID=123 k6 run ...
 */
export const options = {
  scenarios: {
    browse: {
      executor: 'ramping-vus',
      startVUs: 1,
      stages: [
        { duration: '1m', target: 20 },
        { duration: '3m', target: 50 },
        { duration: '1m', target: 0 },
      ],
      gracefulRampDown: '30s',
      exec: 'browse',
    },
    login: {
      executor: 'constant-arrival-rate',
      rate: 5,
      timeUnit: '1s',
      duration: '5m',
      preAllocatedVUs: 10,
      maxVUs: 50,
      exec: 'login',
    },
  },
  thresholds: {
    http_req_failed: ['rate<0.01'],
    'http_req_duration{expected_response:true}': ['p(95)<1500'],
    'http_req_duration{name:dashboard}': ['p(95)<2000'],
    'http_req_duration{name:fees}': ['p(95)<2500'],
    'http_req_duration{name:exams}': ['p(95)<2500'],
  },
};

const BASE = __ENV.BASE_URL || 'http://localhost:8000';
const EMAIL = __ENV.LOAD_EMAIL || '';
const PASSWORD = __ENV.LOAD_PASSWORD || '';
const INSTALLMENT_ID = __ENV.FEE_INSTALLMENT_ID || '';

function tokenFrom(html) {
  const value = parseHTML(html).find('input[name="_token"]').first().attr('value');
  return value || '';
}

function loginSession() {
  const page = http.get(`${BASE}/login`, { tags: { name: 'login-form' } });
  const token = tokenFrom(page.body);

  const response = http.post(
    `${BASE}/login`,
    { _token: token, email: EMAIL, password: PASSWORD },
    { tags: { name: 'login' }, redirects: 5 }
  );

  check(response, {
    'login redirected to dashboard': (r) => r.status === 200 && r.url.includes('/dashboard'),
  });

  return response;
}

export function login() {
  loginSession();
  sleep(1);
}

export function browse() {
  group('login', () => {
    loginSession();
  });

  group('dashboard', () => {
    const response = http.get(`${BASE}/dashboard`, { tags: { name: 'dashboard' } });
    check(response, { 'dashboard ok': (r) => r.status === 200 });
  });

  group('fees', () => {
    const response = http.get(`${BASE}/fees`, { tags: { name: 'fees' } });
    check(response, { 'fees ok': (r) => r.status === 200 });

    if (INSTALLMENT_ID) {
      const token = tokenFrom(response.body);
      const payment = http.post(
        `${BASE}/fees/installments/${INSTALLMENT_ID}/payments`,
        {
          _token: token,
          amount: '100',
          payment_date: new Date().toISOString().slice(0, 10),
          payment_method: 'cash',
          reference_no: `load-${__VU}-${__ITER}`,
          note: 'k6 load test',
        },
        { tags: { name: 'fee-payment' } }
      );

      check(payment, { 'fee payment accepted': (r) => r.status === 200 || r.status === 302 });
    }
  });

  group('exams', () => {
    const response = http.get(`${BASE}/exams`, { tags: { name: 'exams' } });
    check(response, { 'exams ok': (r) => r.status === 200 });
  });

  sleep(Math.random() * 2 + 1);
}
