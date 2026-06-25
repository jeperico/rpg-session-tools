# Chroniclekeep — API Testing Guide

## Setup

```bash
make install   # composer install
make serve     # starts server on :8080
```

## Quick Commands (via Makefile)

| Command | Action |
|---------|--------|
| `make register` | Create GM account |
| `make login` | Login and see JWT |
| `make create-event` | Create sample event |
| `make list` | List events (paginated) |
| `make get ID=1` | Get single event |
| `make update ID=1` | Update event |
| `make status ID=1 STATUS=Active` | Change event status |
| `make delete ID=1` | Delete event |
| `make timeline` | Get timeline view |
| `make critical-path` | Get critical path |
| `make test` | Run PHPUnit tests |
| `make clean` | Delete database |

## Manual curl Commands

### Register

```bash
curl -s -X POST http://localhost:8080/api/register \
  -H 'Content-Type: application/json' \
  -d '{"username":"gm1","password":"secret123"}'
```

### Login

```bash
curl -s -X POST http://localhost:8080/api/login \
  -H 'Content-Type: application/json' \
  -d '{"username":"gm1","password":"secret123"}'
```

Save the token:
```bash
TOKEN=$(curl -s -X POST http://localhost:8080/api/login \
  -H 'Content-Type: application/json' \
  -d '{"username":"gm1","password":"secret123"}' | php -r "echo json_decode(file_get_contents('php://stdin'))->data->token;")
```

### Create Event

```bash
curl -s -X POST http://localhost:8080/api/events \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "title": "Dragon Attack",
    "description": "A dragon attacks the village",
    "goal": "Survive the initial assault",
    "conflict": "Dragon is powerful, villagers are defenseless",
    "cliffhanger": "Dragon retreats to its lair",
    "type": "Combat"
  }'
```

### Create Event with Prerequisites

```bash
curl -s -X POST http://localhost:8080/api/events \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "title": "Storm the Lair",
    "description": "Enter the dragon lair for the final battle",
    "goal": "Defeat the dragon",
    "conflict": "The lair is trapped and guarded",
    "cliffhanger": "The dragon reveals its true form",
    "type": "Combat",
    "prerequisite_ids": [1]
  }'
```

### List Events (paginated)

```bash
curl -s "http://localhost:8080/api/events?page=1&per_page=5" \
  -H "Authorization: Bearer $TOKEN"
```

Response includes `meta`:
```json
{"success":true,"data":[...],"error":null,"meta":{"page":1,"per_page":5,"total":2}}
```

### Get Single Event

```bash
curl -s http://localhost:8080/api/events/1 \
  -H "Authorization: Bearer $TOKEN"
```

### Update Event

```bash
curl -s -X PUT http://localhost:8080/api/events/1 \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "title": "Dragon Attack (Updated)",
    "description": "Updated description",
    "goal": "Updated goal",
    "conflict": "Updated conflict",
    "cliffhanger": "Updated cliffhanger",
    "type": "Combat"
  }'
```

### Change Status

Valid transitions:
- `Planned → Active` (requires all prerequisites resolved)
- `Planned → Cancelled`
- `Active → Resolved`
- `Active → Retconned`
- `Active → Cancelled`

```bash
# Activate (Planned → Active)
curl -s -X PATCH http://localhost:8080/api/events/1/status \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"status": "Active"}'

# Resolve (Active → Resolved)
curl -s -X PATCH http://localhost:8080/api/events/1/status \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"status": "Resolved"}'
```

### Delete Event

```bash
curl -s -X DELETE http://localhost:8080/api/events/1 \
  -H "Authorization: Bearer $TOKEN"
```

### Timeline

```bash
curl -s http://localhost:8080/api/timeline \
  -H "Authorization: Bearer $TOKEN"
```

### Critical Path

Returns events that block other events from being activated:

```bash
curl -s http://localhost:8080/api/timeline/critical-path \
  -H "Authorization: Bearer $TOKEN"
```

## Error Cases

### Invalid state transition (Planned → Resolved)

```bash
curl -s -X PATCH http://localhost:8080/api/events/1/status \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"status": "Resolved"}'
```
Expected: `422`

### Activate with unresolved prerequisites

```bash
# Event 2 depends on event 1 (still Planned)
curl -s -X PATCH http://localhost:8080/api/events/2/status \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"status": "Active"}'
```
Expected: `422` — prerequisites not resolved

### No auth

```bash
curl -s -X POST http://localhost:8080/api/events \
  -H 'Content-Type: application/json' \
  -d '{"title":"x","description":"x","goal":"x","conflict":"x","cliffhanger":"x","type":"Combat"}'
```
Expected: `401`

### Invalid JSON

```bash
curl -s -X POST http://localhost:8080/api/events \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d 'not json'
```
Expected: `400`

### Validation error

```bash
curl -s -X POST http://localhost:8080/api/events \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"title":"","description":"","goal":"","conflict":"","cliffhanger":"","type":"Invalid"}'
```
Expected: `422`

## PHPUnit Tests

```bash
cd week-4 && vendor/bin/phpunit
```

Expected: 26 tests, 43 assertions, all passing.

## Cleanup

```bash
make clean     # removes database
```
