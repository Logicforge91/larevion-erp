import { describe, expect, it } from 'vitest';
import { apiErrorMessage } from '../../resources/js/api-errors.js';

describe('API error presentation', () => {
    it('prioritizes field validation messages', () => {
        const response = new Response(null, { status: 422 });

        expect(apiErrorMessage(response, { errors: { email: ['Email is invalid.'] } }))
            .toBe('Email is invalid.');
    });

    it('does not expose arbitrary server response text for server failures', () => {
        const response = new Response(null, { status: 500 });

        expect(apiErrorMessage(response, { message: 'Database password leaked.' }))
            .toBe('Something went wrong. Please try again.');
    });

    it('includes only a UUID-shaped support reference', () => {
        const response = new Response(null, { status: 503 });
        const reference = '6c0f33d9-5b1d-4e22-8ad8-332f20a4d4db';

        expect(apiErrorMessage(response, { reference }))
            .toBe(`The service is temporarily unavailable. Please try again shortly. Reference: ${reference}`);
        expect(apiErrorMessage(response, { reference: 'not-a-reference' }))
            .not.toContain('not-a-reference');
    });
});
