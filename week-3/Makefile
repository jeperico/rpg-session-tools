.PHONY: serve stop register login create-quest list resolve delete clean test

PORT ?= 8000
DB = week-3/runebind.db

serve:
	php -S localhost:$(PORT) week-3/index.php

register:
	@curl -s -X POST http://localhost:$(PORT)/register \
		-H 'Content-Type: application/json' \
		-d '{"username":"gm1","password":"sword123"}' | php -r 'echo json_encode(json_decode(file_get_contents("php://stdin")), JSON_PRETTY_PRINT)."\n";'

login:
	@curl -s -X POST http://localhost:$(PORT)/login \
		-H 'Content-Type: application/json' \
		-d '{"username":"gm1","password":"sword123"}' | php -r 'echo json_encode(json_decode(file_get_contents("php://stdin")), JSON_PRETTY_PRINT)."\n";'

token:
	@curl -s -X POST http://localhost:$(PORT)/login \
		-H 'Content-Type: application/json' \
		-d '{"username":"gm1","password":"sword123"}' | php -r 'echo json_decode(file_get_contents("php://stdin"))->data->token;'

create-quest:
	@TOKEN=$$(make -s token) && curl -s -X POST http://localhost:$(PORT)/quests \
		-H 'Content-Type: application/json' \
		-H "Authorization: Bearer $$TOKEN" \
		-d '{"title":"Slay the Dragon","description":"A fearsome beast awaits","reward_gold":500,"danger_level":"Lethal","location":"Shadow Cave"}' | php -r 'echo json_encode(json_decode(file_get_contents("php://stdin")), JSON_PRETTY_PRINT)."\n";'

list:
	@curl -s http://localhost:$(PORT)/quests | php -r 'echo json_encode(json_decode(file_get_contents("php://stdin")), JSON_PRETTY_PRINT)."\n";'

resolve:
	@test -n "$(RUNE)" || (echo "Usage: make resolve RUNE=A7X9" && exit 1)
	@curl -s http://localhost:$(PORT)/quests/$(RUNE) | php -r 'echo json_encode(json_decode(file_get_contents("php://stdin")), JSON_PRETTY_PRINT)."\n";'

delete:
	@test -n "$(RUNE)" || (echo "Usage: make delete RUNE=A7X9" && exit 1)
	@TOKEN=$$(make -s token) && curl -s -X DELETE http://localhost:$(PORT)/quests/$(RUNE) \
		-H "Authorization: Bearer $$TOKEN" | php -r 'echo json_encode(json_decode(file_get_contents("php://stdin")), JSON_PRETTY_PRINT)."\n";'

clean:
	rm -f $(DB)

test: clean
	@echo "=== Starting server ==="
	@php -S localhost:$(PORT) week-3/index.php &>/dev/null & echo $$! > /tmp/runebind.pid
	@sleep 1
	@echo "=== Register ===" && make -s register
	@echo "=== Login ===" && make -s login
	@echo "=== Create Quest ===" && make -s create-quest
	@echo "=== List ===" && make -s list
	@echo "=== Done. Stopping server ==="
	@kill $$(cat /tmp/runebind.pid) && rm -f /tmp/runebind.pid $(DB)
