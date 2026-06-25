# Runebind — API Testing Guide

## Start the server

```bash
make serve
```

## Quick Test (full flow)

```bash
make test
```

## Individual Commands

### Register a GM

```bash
make register
```

### Login

```bash
make login
```

### Create Quest

```bash
make create-quest
```

### List All Quests

```bash
make list
```

### Resolve a Rune

```bash
make resolve RUNE=A7X9
```

### Delete a Quest

```bash
make delete RUNE=A7X9
```

### Clean Database

```bash
make clean
```

## Manual curl Commands

If you prefer raw curl:

### Register

```bash
curl -s -X POST http://localhost:8000/register \
  -H 'Content-Type: application/json' \
  -d '{"username":"gm1","password":"sword123"}'
```

### Login

```bash
curl -s -X POST http://localhost:8000/login \
  -H 'Content-Type: application/json' \
  -d '{"username":"gm1","password":"sword123"}'
```

### Create Quest (with token)

```bash
TOKEN=$(make -s token)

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

### List Quests

```bash
curl -s http://localhost:8000/quests
```

### Resolve Rune

```bash
curl -s http://localhost:8000/quests/A7X9
```

### Delete Quest

```bash
curl -s -X DELETE http://localhost:8000/quests/A7X9 \
  -H "Authorization: Bearer $TOKEN"
```

## Error Cases

### No auth on protected route

```bash
curl -s -X POST http://localhost:8000/quests \
  -H 'Content-Type: application/json' \
  -d '{"title":"x","description":"x","reward_gold":1,"danger_level":"Trivial","location":"x"}'
```
Expected: `401` — `{"success":false,"data":null,"error":"Unauthorized"}`

### Invalid token

```bash
curl -s -X POST http://localhost:8000/quests \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer invalidtoken' \
  -d '{"title":"x","description":"x","reward_gold":1,"danger_level":"Trivial","location":"x"}'
```
Expected: `401`

### Invalid JSON

```bash
curl -s -X POST http://localhost:8000/quests \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d 'not json'
```
Expected: `400` — `{"success":false,"data":null,"error":"Invalid JSON"}`

### Validation errors

```bash
curl -s -X POST http://localhost:8000/quests \
  -H 'Content-Type: application/json' \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"title":"","description":"","reward_gold":-5,"danger_level":"Easy","location":""}'
```
Expected: `422`

### Non-existent rune

```bash
curl -s http://localhost:8000/quests/ZZZZ
```
Expected: `404` — `{"success":false,"data":null,"error":"Quest not found"}`
