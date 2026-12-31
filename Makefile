.PHONY: serve db-schema db-start db-stop lint package test migrate integration

serve:
	php -S localhost:8080 -t public public/index.php

db-schema:
	@set -a; . ./.env; mariadb -h "$$DB_HOST" -P "$$DB_PORT" -u "$$DB_USER" -p"$$DB_PASS" "$$DB_NAME" < database/schema.sql

db-start:
	brew services start mariadb

db-stop:
	brew services stop mariadb

lint:
	@for f in $$(find public src scripts -name '*.php'); do php -l $$f || exit 1; done

package:
	@sh scripts/package.sh

test:
	@php scripts/selftest.php

integration:
	@php scripts/integration-test.php

migrate:
	@php scripts/migrate.php
