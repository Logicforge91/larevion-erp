# Frontend coverage thresholds are enforced in vitest.config.js.
# Run locally with: npm run test:unit  (requires @vitest/coverage-v8)
# Fail if below thresholds: lines 80%, functions 80%, branches 70%

# PHP coverage thresholds are enforced by scripts/ci/coverage-gate.php:
# - lines   >= 80%
# - branches >= 70%

# CI command sequence:
#   composer test:coverage     # generates coverage/php/clover.xml
#   npm run test:unit          # generates coverage/frontend/lcov.info
#   composer coverage:gate     # enforces thresholds, exits non-zero on fail
