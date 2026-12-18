# Wszystkie bramki uruchamiasz stąd. "make" bez argumentu pokazuje listę.
COMPOSE = docker compose -f infra/docker-compose.test.yml
.DEFAULT_GOAL := help

help:
	@echo "make test        testy panelu i workera w kontenerach (bramka)"
	@echo "make test-local  te same testy bez Dockera (szybciej)"
	@echo "make test-integration  worker kontra falszywy hosting (SSH, WordPress)"
	@echo "make audit       znane podatnosci w zaleznosciach PHP i Pythona"
	@echo "make getspace    paczka do recznego wgrania na Getspace (z .env)"
	@echo "make zip         paczka panelu do wgrania na Getspace + kontrola zawartosci"

test: test-php test-worker

test-php:
	$(COMPOSE) run --rm php sh -c "composer install --no-interaction --no-progress --quiet && php artisan test"

test-worker:
	$(COMPOSE) run --rm worker python -m pytest -q

test-integration:
	mkdir -p infra/fake-hosting/runtime
	test -f infra/fake-hosting/runtime/client_key || $(COMPOSE) run --rm --no-deps --entrypoint ssh-keygen \
	  hosting -q -t ed25519 -N '' -C fake-hosting-test -f /runtime/client_key
	$(COMPOSE) up -d --wait hosting
	$(COMPOSE) run --rm worker python -m pytest -q -m integration; status=$$?; \
	  $(COMPOSE) down -v --remove-orphans; exit $$status

test-local:
	cd web && php artisan test
	cd worker && .venv/bin/python -m pytest -q

audit:
	cd web && composer audit
	$(COMPOSE) run --rm worker pip-audit -r requirements.txt

zip:
	sh infra/zbuduj-zip.sh
	sh infra/sprawdz-zip.sh dist/panel.zip

getspace:
	sh infra/zbuduj-getspace.sh

.PHONY: help test test-php test-worker test-integration test-local audit zip getspace
