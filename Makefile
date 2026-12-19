# Wszystkie bramki uruchamiasz stąd. "make" bez argumentu pokazuje listę.
COMPOSE = docker compose -f infra/docker-compose.test.yml
.DEFAULT_GOAL := help

help:
	@echo "make test        testy panelu i workera w kontenerach (bramka)"
	@echo "make test-local  te same testy bez Dockera (szybciej)"
	@echo "make test-integration  worker kontra falszywy hosting (SSH, WordPress)"
	@echo "make test-e2e    panel -> worker -> SSH -> panel, wszystko w kontenerach"
	@echo "make audit       znane podatnosci w zaleznosciach PHP i Pythona"
	@echo "make getspace    aktualizacja panelu na Getspace (bez .env)"
	@echo "make getspace-install  pierwsza instalacja na Getspace (z nowym .env)"
	@echo "make zip         paczka panelu do wgrania na Getspace + kontrola zawartosci"

test: test-php test-worker

test-php:
	$(COMPOSE) run --build --rm php sh -c "composer install --no-interaction --no-progress --quiet && php artisan test"; \
	  status=$$?; $(COMPOSE) down -v --remove-orphans >/dev/null 2>&1; exit $$status

test-worker:
	$(COMPOSE) run --build --rm worker python -m pytest -q

test-integration:
	mkdir -p infra/fake-hosting/runtime
	test -f infra/fake-hosting/runtime/client_key || $(COMPOSE) run --rm --no-deps --entrypoint ssh-keygen \
	  hosting -q -t ed25519 -N '' -C fake-hosting-test -f /runtime/client_key
	$(COMPOSE) up -d --wait hosting
	$(COMPOSE) run --rm worker python -m pytest -q -m integration; status=$$?; \
	  $(COMPOSE) down -v --remove-orphans; exit $$status

test-e2e:
	mkdir -p infra/fake-hosting/runtime
	test -f infra/fake-hosting/runtime/client_key || $(COMPOSE) run --rm --no-deps --entrypoint ssh-keygen \
	  hosting -q -t ed25519 -N '' -C fake-hosting-test -f /runtime/client_key
	sh infra/test-e2e.sh "$(COMPOSE)"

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
	sh infra/zbuduj-getspace.sh update

getspace-install:
	sh infra/zbuduj-getspace.sh install

.PHONY: help test test-php test-worker test-integration test-e2e test-local audit zip getspace getspace-install
