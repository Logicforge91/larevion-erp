import { defineConfig } from 'vitest/config';

export default defineConfig({
    test: {
        environment: 'node',
        include: ['tests/js/**/*.test.js'],
        coverage: {
            include: ['resources/js/**/*.js'],
            exclude: ['resources/js/**/*.test.js'],
            reporter: ['text', 'html', 'lcov'],
            reportsDirectory: './coverage/frontend',
        },
    },
});
