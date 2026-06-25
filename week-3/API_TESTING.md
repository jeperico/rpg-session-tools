# Runebind — API Testing Guide

## Start the server

```bash
php -S localhost:8000 week-3/index.php
```

## Endpoints

### Register a GM

```bash
curl -s -X POST http://localhost:8000/register \
  -H 'Content-Type: application/json' \
  -d '{"username":"gm1","password":"sword123"}'
```

Expected: `201`
```json
{"success":true,"data":{"id":1,"username":"gm1"},"error":null}
```

### Login

```bash
curl -s -X POST http://localhost:8000/login \
  -H 'Content-Type: application/json' \
  -d '{"username":"gm1","password":"sword123"}'
```

Expected: `200`
```json
{"success":true,"data":{"token":"eyJ..."},"error":null}
```

Save the token:
```bash
TOKEN=$(curl -s -X POST http://localhost:8000/login \
  -H 'Content-Type: application/json' \
  -d '{"username":"gm1","password":"sword123"}' | php -r "echo json_decode(file_get_contents('php://stdin'))->data->token;")
```

### Create Quest (GM only)

```bash
curl -s -X POST http://localhost:8000/quests \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "title": "Slay the Dragon",
    "description": "A fearsome beast awaits in the mountain",
    "reward_gold": 500,
    "danger_level": "Lethal",
    "location": "Shadow Cave"
  }'
```

Expected: `201`
```json
{"success":true,"data":{"id":1,"rune_code":"A7X9","title":"Slay the Dragon",...},"error":null}
```

### List All Quests (public)

```bash
curl -s http://localhost:8000/quests
```

Expected: `200`
```json
{"success":true,"data":[{"id":1,"rune_code":"A7X9",...}],"error":null}
```

### Resolve a Rune (public)

```bash
curl -s http://localhost:8000/quests/A7X9
```

Expected: `200` — increments `accept_count` each call
```json
{"success":true,"data":{"id":1,"rune_code":"A7X9","accept_count":1,...},"error":null}
```

### Delete Quest (GM only, own quests)

```bash
curl -s -X DELETE http://localhost:8000/quests/A7X9 \
  -H "Authorization: Bearer $TOKEN"
```

Expected: `200`
```json
{"success":true,"data":{"message":"Quest deleted"},"error":null}
```

## Error Cases

### Missing auth on protected route

```bash
curl -s -X POST http://localhost:8000/quests \
  -H 'Content-Type: application/json' \
  -d '{"title":"x","description":"x","reward_gold":1,"danger_level":"Trivial","location":"x"}'
```

Expected: `401`
```json
{"success":false,"data":null,"error":"Unauthorized"}
```

### Invalid token

```bash
curl -s -X POST http://localhost:8000/quests \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer invalidtoken' \
  -d '{"title":"x","description":"x","reward_gold":1,"danger_level":"Trivial","location":"x"}'
```

Expected: `401`

### Invalid JSON body

```bash
curl -s -X POST http://localhost:8000/quests \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d 'not json'
```

Expected: `400`
```json
{"success":false,"data":null,"error":"Invalid JSON"}
```

### Validation errors (missing/invalid fields)

```bash
curl -s -X POST http://localhost:8000/quests \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"title":"","description":"","reward_gold":-5,"danger_level":"Easy","location":""}'
```

Expected: `422`
```json
{"success":false,"data":null,"error":"title is required..."}
```

### Resolve non-existent rune

```bash
curl -s http://localhost:8000/quests/ZZZZ
```

Expected: `404`
```json
{"success":false,"data":null,"error":"Quest not found"}
```

## Cleanup

Stop the server with `Ctrl+C`. Delete the database:

```bash
rm -f week-3/runebind.db
```
