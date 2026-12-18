# Wszystkie bramki uruchamiasz stąd. "make" bez argumentu pokazuje listę.
COMPOSE = docker compose -f infra/docker-compose.test.yml
.DEFAULT_GOAL := help

help:
	@echo "make test        testy panelu i workera w kontenerach (bramka)"
	@echo "make test-local  te same testy bez Dockera (szybciej)"
	@echo "make audit       znane podatnosci w zaleznosciach PHP i Pythona"
	@echo "make zip         paczka panelu do wgrania na Getspace + kontrola zawartosci"

test: test-php test-worker

test-php:
	$(COMPOSE) run --rm php sh -c "composer install --no-interaction --no-progress --quiet && php artisan test"

test-worker:
	$(COMPOSE) run --rm worker python -m pytest -q

test-local:
	cd web && php artisan test
	cd worker && .venv/bin/python -m pytest -q

audit:
	cd web && composer audit
	$(COMPOSE) run --rm worker pip-audit -r requirements.txt

zip:
	sh infra/zbuduj-zip.sh
	sh infra/sprawdz-zip.sh dist/panel.zip

.PHONY: help test test-php test-worker test-local audit zip
