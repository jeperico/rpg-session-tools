.PHONY: install serve test lint register login create-event list get update status delete timeline critical-path clean

PORT ?= 8080

install:
	cd week-4 && composer install

serve:
	php -S localhost:$(PORT) week-4/public/index.php

test:
	cd week-4 && vendor/bin/phpunit

lint:
	find week-4/src week-4/tests week-4/public -name '*.php' -exec php -l {} \;

register:
	@curl -s -X POST http://localhost:$(PORT)/api/register \
		-H 'Content-Type: application/json' \
		-d '{"username":"gm1","password":"secret123"}' | php -r 'echo json_encode(json_decode(file_get_contents("php://stdin")), JSON_PRETTY_PRINT)."\n";'

login:
	@curl -s -X POST http://localhost:$(PORT)/api/login \
		-H 'Content-Type: application/json' \
		-d '{"username":"gm1","password":"secret123"}' | php -r 'echo json_encode(json_decode(file_get_contents("php://stdin")), JSON_PRETTY_PRINT)."\n";'

token:
	@curl -s -X POST http://localhost:$(PORT)/api/login \
		-H 'Content-Type: application/json' \
		-d '{"username":"gm1","password":"secret123"}' | php -r 'echo json_decode(file_get_contents("php://stdin"))->data->token;'

create-event:
	@TOKEN=$$(make -s token PORT=$(PORT)) && curl -s -X POST http://localhost:$(PORT)/api/events \
		-H 'Content-Type: application/json' \
		-H "Authorization: Bearer $$TOKEN" \
		-d '{"title":"Dragon Attack","description":"A dragon attacks the village","goal":"Survive the initial assault","conflict":"Dragon is powerful, villagers are defenseless","cliffhanger":"Dragon retreats to its lair","type":"Combat"}' | php -r 'echo json_encode(json_decode(file_get_contents("php://stdin")), JSON_PRETTY_PRINT)."\n";'

list:
	@TOKEN=$$(make -s token PORT=$(PORT)) && curl -s "http://localhost:$(PORT)/api/events?page=1&per_page=10" \
		-H "Authorization: Bearer $$TOKEN" | php -r 'echo json_encode(json_decode(file_get_contents("php://stdin")), JSON_PRETTY_PRINT)."\n";'

get:
	@test -n "$(ID)" || (echo "Usage: make get ID=1" && exit 1)
	@TOKEN=$$(make -s token PORT=$(PORT)) && curl -s http://localhost:$(PORT)/api/events/$(ID) \
		-H "Authorization: Bearer $$TOKEN" | php -r 'echo json_encode(json_decode(file_get_contents("php://stdin")), JSON_PRETTY_PRINT)."\n";'

update:
	@test -n "$(ID)" || (echo "Usage: make update ID=1" && exit 1)
	@TOKEN=$$(make -s token PORT=$(PORT)) && curl -s -X PUT http://localhost:$(PORT)/api/events/$(ID) \
		-H 'Content-Type: application/json' \
		-H "Authorization: Bearer $$TOKEN" \
		-d '{"title":"Dragon Attack (Updated)","description":"Updated description","goal":"New goal","conflict":"New conflict","cliffhanger":"New cliffhanger","type":"Combat"}' | php -r 'echo json_encode(json_decode(file_get_contents("php://stdin")), JSON_PRETTY_PRINT)."\n";'

status:
	@test -n "$(ID)" || (echo "Usage: make status ID=1 STATUS=Active" && exit 1)
	@test -n "$(STATUS)" || (echo "Usage: make status ID=1 STATUS=Active" && exit 1)
	@TOKEN=$$(make -s token PORT=$(PORT)) && curl -s -X PATCH http://localhost:$(PORT)/api/events/$(ID)/status \
		-H 'Content-Type: application/json' \
		-H "Authorization: Bearer $$TOKEN" \
		-d "{\"status\":\"$(STATUS)\"}" | php -r 'echo json_encode(json_decode(file_get_contents("php://stdin")), JSON_PRETTY_PRINT)."\n";'

delete:
	@test -n "$(ID)" || (echo "Usage: make delete ID=1" && exit 1)
	@TOKEN=$$(make -s token PORT=$(PORT)) && curl -s -X DELETE http://localhost:$(PORT)/api/events/$(ID) \
		-H "Authorization: Bearer $$TOKEN" | php -r 'echo json_encode(json_decode(file_get_contents("php://stdin")), JSON_PRETTY_PRINT)."\n";'

timeline:
	@TOKEN=$$(make -s token PORT=$(PORT)) && curl -s http://localhost:$(PORT)/api/timeline \
		-H "Authorization: Bearer $$TOKEN" | php -r 'echo json_encode(json_decode(file_get_contents("php://stdin")), JSON_PRETTY_PRINT)."\n";'

critical-path:
	@TOKEN=$$(make -s token PORT=$(PORT)) && curl -s http://localhost:$(PORT)/api/timeline/critical-path \
		-H "Authorization: Bearer $$TOKEN" | php -r 'echo json_encode(json_decode(file_get_contents("php://stdin")), JSON_PRETTY_PRINT)."\n";'

clean:
	rm -f week-4/chroniclekeep.db
