.PHONY: up

up: .env
	docker compose up -d

.env:
	@if [ "$$(uname -s)" = "Linux" ]; then \
		sed -e "s/^USER_ID=.*/USER_ID=$$(id -u)/" -e "s/^GROUP_ID=.*/GROUP_ID=$$(id -g)/" .env.example > .env.tmp && mv .env.tmp .env; \
	else \
		cp .env.example .env; \
	fi
